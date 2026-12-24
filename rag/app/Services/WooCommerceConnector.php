<?php
namespace App\Services;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/** Read-only WooCommerce connector. Credentials come from env, never from chat or code. */
class WooCommerceConnector
{
    public function __construct(private string $baseUrl) {}

    private function get(string $path, array $query = [])
    {
        if (! str_starts_with($this->baseUrl, 'https://')) {
            throw new RuntimeException('WooCommerce URL must be HTTPS');
        }
        $key = config('legal.woocommerce.key');
        $secret = config('legal.woocommerce.secret');
        if (! $key || ! $secret) {
            throw new RuntimeException('WooCommerce credentials are not configured');
        }

        return Http::withBasicAuth($key, $secret)->timeout(12)->connectTimeout(5)
            ->acceptJson()->get(rtrim($this->baseUrl, '/').'/wp-json/wc/v3'.$path, $query)->throw()->json();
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
