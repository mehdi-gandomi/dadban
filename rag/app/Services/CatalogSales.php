<?php

namespace App\Services;

use App\Models\CatalogProduct;
use App\Models\LegalSetting;
use App\Models\UnansweredQuestion;
use App\Models\UsageEvent;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * فروش‌یار دادبان: source-grounded catalog answers.
 * Price and stock are only ever read from catalog_products (CSV import or
 * WooCommerce sync); they are never invented by a model.
 */
class CatalogSales
{
    public function enabled(LegalSetting $bot): bool
    {
        return Schema::hasTable('catalog_products') && (bool) ($bot->access_catalog ?? false);
    }

    /** Import CSV text: header sku,name,price_toman,stock,url,variants (fa headers accepted). */
    public function importCsv(LegalSetting $bot, string $csv): array
    {
        $csv = preg_replace('/^\xEF\xBB\xBF/', '', $csv);
        $lines = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $csv) ?: [])));
        if (! $lines) {
            return ['ok' => false, 'imported' => 0, 'errors' => [__('catalog.import_empty')]];
        }
        $delimiter = str_contains($lines[0], ';') ? ';' : (str_contains($lines[0], "\t") ? "\t" : ',');
        $header = array_map(fn ($h) => PersianText::normalize(trim($h)), str_getcsv($lines[0], $delimiter));
        $aliases = [
            'sku' => ['sku', 'کد', 'کد کالا', 'کد محصول'],
            'name' => ['name', 'نام', 'نام کالا', 'محصول', 'title'],
            'price_toman' => ['price_toman', 'price', 'قیمت', 'قیمت تومان'],
            'stock' => ['stock', 'موجودی', 'تعداد'],
            'url' => ['url', 'لینک'],
            'variants' => ['variants', 'تنوع', 'سایز رنگ'],
        ];
        $map = [];
        foreach ($aliases as $field => $names) {
            foreach ($header as $i => $h) {
                if (in_array($h, array_map(fn ($n) => PersianText::normalize($n), $names), true)) {
                    $map[$field] = $i;
                    break;
                }
            }
        }
        if (! isset($map['sku'], $map['name'])) {
            return ['ok' => false, 'imported' => 0, 'errors' => [__('catalog.import_header')]];
        }
        $imported = 0;
        $errors = [];
        foreach (array_slice($lines, 1) as $n => $line) {
            $row = str_getcsv($line, $delimiter);
            $get = fn ($f) => isset($map[$f]) ? trim((string) ($row[$map[$f]] ?? '')) : '';
            $sku = $get('sku');
            $name = $get('name');
            if ($sku === '' || $name === '') {
                $errors[] = __('catalog.import_row', ['row' => $n + 2]);

                continue;
            }
            $price = $get('price_toman') === '' ? null : (int) preg_replace('/[^0-9]/', '', PersianText::normalize($get('price_toman')));
            $stock = $get('stock') === '' ? null : (int) preg_replace('/[^0-9-]/', '', PersianText::normalize($get('stock')));
            CatalogProduct::updateOrCreate(
                ['bot_id' => $bot->id, 'sku' => $sku],
                ['name' => $name, 'price_toman' => $price, 'stock' => $stock,
                    'url' => $get('url') ?: null,
                    'variants' => $get('variants') ? array_map('trim', explode('|', $get('variants'))) : null,
                    'source' => 'csv']
            );
            $imported++;
        }

        return ['ok' => $imported > 0, 'imported' => $imported, 'errors' => $errors];
    }

    /** Read-only WooCommerce sync into catalog_products. */
    public function syncWooCommerce(LegalSetting $bot): array
    {
        if (! $bot->catalog_woo_url) {
            return ['ok' => false, 'imported' => 0, 'errors' => [__('catalog.woo_missing')]];
        }
        try {
            $connector = new WooCommerceConnector($bot->catalog_woo_url, [
                'key' => $bot->catalog_woo_key ? decrypt($bot->catalog_woo_key) : null,
                'secret' => $bot->catalog_woo_secret ? decrypt($bot->catalog_woo_secret) : null,
            ]);
            $products = $connector->products();
        } catch (Throwable $e) {
            app(ErrorRecorder::class)->record('woocommerce', $e, $bot->id);

            return ['ok' => false, 'imported' => 0, 'errors' => [__('catalog.woo_failed')]];
        }
        $imported = 0;
        foreach ($products as $p) {
            CatalogProduct::updateOrCreate(
                ['bot_id' => $bot->id, 'sku' => (string) ($p['sku'] ?: 'woo-'.$p['id'])],
                ['name' => $p['name'], 'price_toman' => $p['price_toman'], 'stock' => $p['stock'],
                    'url' => $p['url'], 'source' => 'woocommerce', 'external_id' => (string) $p['id']]
            );
            $imported++;
        }

        return ['ok' => true, 'imported' => $imported, 'errors' => []];
    }

    public function isCatalogQuestion(string $q): bool
    {
        $t = PersianText::normalize($q);
        foreach (['قیمت', 'چنده', 'چند است', 'موجود', 'موجودی', 'انبار', 'سفارش من', 'وضعیت سفارش', 'پیگیری سفارش', 'کد سفارش'] as $w) {
            if (str_contains($t, $w)) {
                return true;
            }
        }

        return false;
    }

    /** @return array{body: string, refs: array}|null null = not a catalog question, old path continues */
    public function answer(LegalSetting $bot, string $q): ?array
    {
        if (! $this->enabled($bot) || ! $this->isCatalogQuestion($q)) {
            return null;
        }
        $t = PersianText::normalize($q);
        if (str_contains($t, 'سفارش') && preg_match('/([A-Za-z0-9][A-Za-z0-9\-]{2,})/', PersianText::normalize($q), $m)) {
            return $this->orderAnswer($bot, $m[1], $q);
        }
        $matches = $this->search($bot, $q);
        if (! $matches) {
            $this->recordUnanswered($bot, $q);

            return ['body' => __('catalog.not_found'), 'refs' => []];
        }
        if (count($matches) > 1 && ! $this->exactSku($bot, $q)) {
            $names = collect($matches)->take(5)->map(fn ($p) => '• '.$p->name.' ('.$p->sku.')')->implode("\n");

            return ['body' => __('catalog.ambiguous')."\n".$names, 'refs' => $this->refs($matches)];
        }
        $p = $matches[0];
        $lines = [$p->name.' ('.$p->sku.')'];
        $lines[] = $p->price_toman !== null
            ? __('catalog.price', ['price' => number_format($p->price_toman)])
            : __('catalog.price_unknown');
        $lines[] = $p->stock === null
            ? __('catalog.stock_unknown')
            : ($p->stock > 0 ? __('catalog.in_stock', ['count' => $p->stock]) : __('catalog.out_of_stock'));
        if ($p->variants) {
            $lines[] = __('catalog.variants', ['list' => implode('، ', $p->variants)]);
        }
        if ($p->url) {
            $lines[] = $p->url;
        }
        $lines[] = __('catalog.updated', ['time' => $p->updated_at?->format('Y-m-d H:i')]);

        return ['body' => implode("\n", $lines), 'refs' => $this->refs([$p])];
    }

    public function orderAnswer(LegalSetting $bot, string $code, string $q): array
    {
        $row = Schema::hasTable('catalog_order_statuses')
            ? DB::table('catalog_order_statuses')->where('bot_id', $bot->id)->whereRaw('LOWER(code) = ?', [mb_strtolower($code)])->first()
            : null;
        if (! $row && $bot->catalog_woo_url && ctype_digit($code)) {
            try {
                $connector = new WooCommerceConnector($bot->catalog_woo_url, [
                    'key' => $bot->catalog_woo_key ? decrypt($bot->catalog_woo_key) : null,
                    'secret' => $bot->catalog_woo_secret ? decrypt($bot->catalog_woo_secret) : null,
                ]);
                $status = $connector->orderStatus((int) $code);
                $row = (object) ['code' => $code, 'status' => (string) $status['status']];
            } catch (Throwable $e) {
                app(ErrorRecorder::class)->record('woocommerce', $e, $bot->id);
            }
        }
        if (! $row) {
            $this->recordUnanswered($bot, $q);

            return ['body' => __('catalog.order_not_found', ['code' => $code]), 'refs' => []];
        }

        return ['body' => __('catalog.order_status', ['code' => $code, 'status' => $row->status]), 'refs' => []];
    }

    /** @return CatalogProduct[] */
    public function search(LegalSetting $bot, string $q): array
    {
        $exact = $this->exactSku($bot, $q);
        if ($exact) {
            return [$exact];
        }
        $tokens = array_diff(PersianText::tokens($q), ['قیمت', 'چنده', 'موجود', 'موجودی', 'هست', 'دارید', 'میخوام', 'لطفا']);
        if (! $tokens) {
            return [];
        }
        $scored = [];
        foreach (CatalogProduct::where('bot_id', $bot->id)->get() as $p) {
            $hay = PersianText::normalize($p->name.' '.$p->sku.' '.implode(' ', $p->variants ?? []));
            $score = 0;
            foreach ($tokens as $token) {
                if (str_contains($hay, $token)) {
                    $score++;
                }
            }
            if ($score > 0) {
                $scored[] = [$score, $p];
            }
        }
        usort($scored, fn ($a, $b) => $b[0] <=> $a[0]);
        $top = $scored[0][0] ?? 0;

        return array_map(fn ($s) => $s[1], array_values(array_filter($scored, fn ($s) => $s[0] === $top)));
    }

    private function exactSku(LegalSetting $bot, string $q): ?CatalogProduct
    {
        foreach (preg_split('/\s+/', PersianText::normalize($q)) ?: [] as $word) {
            $p = CatalogProduct::where('bot_id', $bot->id)->whereRaw('LOWER(sku) = ?', [mb_strtolower($word)])->first();
            if ($p) {
                return $p;
            }
        }

        return null;
    }

    private function refs(array $products): array
    {
        return array_map(fn ($p) => [
            'title' => $p->name.' ('.$p->sku.')',
            'text' => trim(($p->price_toman !== null ? number_format($p->price_toman).' '.__('catalog.toman') : '').' '.($p->stock !== null ? __('catalog.stock_label').': '.$p->stock : '')),
            'url' => $p->url,
        ], $products);
    }

    public function recordUnanswered(LegalSetting $bot, string $q): void
    {
        if (! Schema::hasTable('unanswered_questions')) {
            return;
        }
        $normalized = PersianText::normalize($q);
        $row = UnansweredQuestion::firstOrNew(['bot_id' => $bot->id, 'normalized' => $normalized]);
        $row->question = $q;
        $row->hits = ($row->exists ? $row->hits : 0) + 1;
        $row->last_asked_at = now();
        $row->save();
    }

    public function botMonthCost(LegalSetting $bot): float
    {
        return (float) UsageEvent::where('bot_id', $bot->id)
            ->where('created_at', '>=', now()->startOfMonth())->sum('cost');
    }

    public function capExceeded(LegalSetting $bot): bool
    {
        return $bot->llm_monthly_cap !== null && (float) $bot->llm_monthly_cap > 0
            && $this->botMonthCost($bot) >= (float) $bot->llm_monthly_cap;
    }
}
