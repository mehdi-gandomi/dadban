<?php
use App\Services\ActionService;
use App\Services\CustomerAuth;
use App\Services\HandoffRules;
use App\Services\WooCommerceConnector;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
uses(RefreshDatabase::class);

test('woocommerce order status and stock are read only over https', function () {
    config(['legal.woocommerce' => ['key' => 'ck_test', 'secret' => 'cs_test']]);
    Http::fake([
        '*/orders/42' => Http::response(['id' => 42, 'status' => 'processing', 'total' => '100', 'currency' => 'IRR']),
        '*/products/7' => Http::response(['id' => 7, 'name' => 'کالا', 'stock_status' => 'instock', 'stock_quantity' => 3]),
    ]);
    $woo = new WooCommerceConnector('https://shop.example.org');
    expect($woo->orderStatus(42)['status'])->toBe('processing')
        ->and($woo->stock(7)['stock_quantity'])->toBe(3);
    expect(fn () => (new WooCommerceConnector('http://shop.example.org'))->orderStatus(1))
        ->toThrow(RuntimeException::class);
});

test('otp verification gates personal data', function () {
    $auth = app(CustomerAuth::class);
    $code = $auth->issue('09120000000');
    expect($auth->verify('09120000000', '000000'))->toBeFalse()
        ->and($auth->verify('09120000000', $code))->toBeTrue()
        ->and($auth->isVerified('09120000000'))->toBeTrue();
});

test('write action needs confirmation and is idempotent', function () {
    $actions = app(ActionService::class);
    $orgId = \App\Models\LegalSetting::find(1)->organization_id;
    $actions->propose($orgId, 'return_request', ['order' => 42], 'key-1');
    $calls = 0;
    $run = function () use (&$calls) { $calls++; return ['ticket' => 'R-1']; };
    $first = $actions->confirm('key-1', $run);
    $second = $actions->confirm('key-1', $run);
    expect($first['status'])->toBe('done')->and($second['status'])->toBe('done')->and($calls)->toBe(1);
});

test('handoff rules', function () {
    $rules = app(HandoffRules::class);
    expect($rules->reason('اپراتور میخوام', 0.9, true))->toBe('درخواست مشتری')
        ->and($rules->reason('سؤال عادی', 0.1, true))->toBe('اطمینان پایین')
        ->and($rules->reason('سؤال عادی', 0.9, true))->toBeNull();
});
