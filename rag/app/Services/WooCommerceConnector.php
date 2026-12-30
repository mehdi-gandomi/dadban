<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use RuntimeException;

/** Read-only WooCommerce connector. Credentials come from env, never from chat or code. */
class WooCommerceConnector
{
    public function __construct(private string $baseUrl, private ?array $credentials = null) {}

    private function get(string $path, array $query = [])
    {
        if (! str_starts_with($this->baseUrl, 'https://')) {
            throw new RuntimeException('WooCommerce URL must be HTTPS');
        }
        $key = $this->credentials === null ? config('legal.woocommerce.key') : ($this->credentials['key'] ?? null);
        $secret = $this->credentials === null ? config('legal.woocommerce.secret') : ($this->credentials['secret'] ?? null);
        if (! $key || ! $secret) {
            throw new RuntimeException('WooCommerce credentials are not configured');
        }

        return Http::withBasicAuth($key, $secret)->timeout(12)->connectTimeout(5)
            ->withoutRedirecting()->acceptJson()->get(rtrim($this->baseUrl, '/').'/wp-json/wc/v3'.$path, $query)->throw()->json();
    }

    /** Do not expose payment, address or contact details in the chat widget. */
    public function customerOrders(int $customerId, ?int $orderId = null): array
    {
        if ($customerId < 1) {
            throw new RuntimeException('Registered customers only');
        }
        $query = ['customer' => $customerId, 'per_page' => 5, 'orderby' => 'date', 'order' => 'desc'];
        if ($orderId !== null) {
            $query['include'] = [$orderId];
        }
        $rows = $this->get('/orders', $query);

        return collect($rows)->filter(fn ($row) => is_array($row)
            && (string) ($row['customer_id'] ?? '') === (string) $customerId
            && (int) ($row['id'] ?? 0) > 0
            && (! $orderId || $orderId === (int) $row['id']))
            ->take(5)->map(fn ($row) => [
                'id' => (int) $row['id'],
                'status' => (string) ($row['status'] ?? 'unknown'),
            ])->values()->all();
    }

    public function orderStatus(int $orderId): array
    {
        $order = $this->get('/orders/'.$orderId);

        return [
            'id' => $order['id'] ?? $orderId,
            'status' => $order['status'] ?? 'unknown',
            'total' => $order['total'] ?? null,
            'currency' => $order['currency'] ?? null,
        ];
    }

    /** Read-only product list for catalog sync. Prices are returned as integer Toman when WooCommerce currency is IRR/IRT. */
    public function products(int $perPage = 100): array
    {
        $rows = $this->get('/products', ['per_page' => min(100, $perPage), 'status' => 'publish']);

        return collect($rows)->filter(fn ($row) => is_array($row) && (int) ($row['id'] ?? 0) > 0)
            ->map(fn ($row) => [
                'id' => (int) $row['id'],
                'sku' => (string) ($row['sku'] ?? ''),
                'name' => (string) ($row['name'] ?? ''),
                'price_toman' => isset($row['price']) && $row['price'] !== '' ? (int) round((float) $row['price']) : null,
                'stock' => ($row['stock_status'] ?? '') === 'outofstock' ? 0 : (isset($row['stock_quantity']) ? (int) $row['stock_quantity'] : null),
                'url' => $row['permalink'] ?? null,
            ])->values()->all();
    }

    public function stock(int $productId): array
    {
        $product = $this->get('/products/'.$productId);

        return [
            'id' => $product['id'] ?? $productId,
            'name' => $product['name'] ?? null,
            'stock_status' => $product['stock_status'] ?? 'unknown',
            'stock_quantity' => $product['stock_quantity'] ?? null,
        ];
    }
}
