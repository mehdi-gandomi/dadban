<?php

use App\Models\CatalogProduct;
use App\Models\LegalSetting;
use App\Models\Organization;
use App\Models\UnansweredQuestion;
use App\Models\UsageEvent;
use App\Services\CatalogSales;
use App\Services\CatalogTemplate;
use App\Services\LegalAnswer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

function catalogBot(array $attrs = []): LegalSetting
{
    return LegalSetting::create(array_merge([
        'name' => 'فروشگاه تست', 'provider' => 'avalai', 'model' => '', 'access_catalog' => true,
    ], $attrs));
}

test('catalog csv import updates same sku and reports bad rows', function () {
    $bot = catalogBot();
    $sales = app(CatalogSales::class);
    $result = $sales->importCsv($bot, "sku,name,price_toman,stock\nA1,تی‌شرت,450000,3\n,بدون کد,1,1\n");
    expect($result['imported'])->toBe(1)->and($result['errors'])->toHaveCount(1);
    $sales->importCsv($bot, "sku,name,price_toman,stock\nA1,تی‌شرت,500000,0\n");
    expect(CatalogProduct::where('bot_id', $bot->id)->count())->toBe(1)
        ->and(CatalogProduct::first()->price_toman)->toBe(500000)
        ->and(CatalogProduct::first()->stock)->toBe(0);
});

test('price answer comes only from catalog and unknown product is recorded unanswered', function () {
    $bot = catalogBot();
    app(CatalogSales::class)->importCsv($bot, "sku,name,price_toman,stock\nA1,تی‌شرت سفید,450000,3\n");
    $answer = app(LegalAnswer::class)->answer('قیمت تی‌شرت سفید چنده؟', false, $bot);
    expect($answer['body'])->toContain('450,000')->toContain('موجود')
        ->and($answer['refs'][0]['title'])->toContain('تی‌شرت سفید');

    $missing = app(LegalAnswer::class)->answer('قیمت کفش کوهنوردی چنده؟', false, $bot);
    expect($missing['body'])->toContain('پیدا نشد')
        ->and(UnansweredQuestion::where('bot_id', $bot->id)->count())->toBe(1);
});

test('bot without catalog toggle keeps previous behaviour', function () {
    $bot = catalogBot(['access_catalog' => false]);
    app(CatalogSales::class)->importCsv($bot, "sku,name,price_toman,stock\nA1,تی‌شرت,450000,3\n");
    $answer = app(LegalAnswer::class)->answer('قیمت تی‌شرت چنده؟', false, $bot);
    expect($answer['body'])->not->toContain('450,000');
});

test('order status by code from local source', function () {
    $bot = catalogBot();
    DB::table('catalog_order_statuses')->insert([
        'bot_id' => $bot->id, 'code' => 'ORD-100', 'status' => 'ارسال شد',
        'created_at' => now(), 'updated_at' => now(),
    ]);
    $answer = app(LegalAnswer::class)->answer('وضعیت سفارش ORD-100 چیه؟', false, $bot);
    expect($answer['body'])->toContain('ارسال شد');
});

test('woocommerce sync is read only and imports products', function () {
    Http::fake(['shop.example/*' => Http::response([
        ['id' => 7, 'sku' => 'W1', 'name' => 'محصول ووکامرس', 'price' => '120000', 'stock_status' => 'instock', 'stock_quantity' => 4, 'permalink' => 'https://shop.example/p/7'],
    ])]);
    $bot = catalogBot([
        'catalog_woo_url' => 'https://shop.example',
        'catalog_woo_key' => encrypt('ck_test'),
        'catalog_woo_secret' => encrypt('cs_test'),
    ]);
    $result = app(CatalogSales::class)->syncWooCommerce($bot);
    expect($result['ok'])->toBeTrue()->and($result['imported'])->toBe(1)
        ->and(CatalogProduct::first()->source)->toBe('woocommerce')
        ->and(CatalogProduct::first()->price_toman)->toBe(120000);
    Http::assertSent(fn ($request) => $request->method() === 'GET');
});

test('llm monthly cap is detected from real usage events', function () {
    $org = Organization::create(['name' => 'تست', 'slug' => 'test-org']);
    $bot = catalogBot(['llm_monthly_cap' => 10, 'organization_id' => $org->id]);
    UsageEvent::create([
        'organization_id' => $bot->organization_id, 'bot_id' => $bot->id,
        'channel' => 'widget', 'provider' => 'avalai', 'model' => 'm', 'cost' => 12,
    ]);
    expect(app(CatalogSales::class)->capExceeded($bot))->toBeTrue()
        ->and(app(CatalogSales::class)->botMonthCost($bot))->toBe(12.0);
});

test('ready templates import sample catalog from shipped files', function () {
    $bot = catalogBot(['access_catalog' => false]);
    $result = app(CatalogTemplate::class)->apply($bot, 'clothing');
    expect($result['ok'])->toBeTrue()->and($result['imported'])->toBe(3)
        ->and($bot->fresh()->access_catalog)->toBeTrue();
});

test('catalog lang files have the same keys', function () {
    $fa = array_keys(require lang_path('fa/catalog.php'));
    $en = array_keys(require lang_path('en/catalog.php'));
    sort($fa);
    sort($en);
    expect($en)->toBe($fa);
});
