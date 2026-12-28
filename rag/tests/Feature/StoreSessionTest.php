<?php

use App\Models\LegalSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

beforeEach(function () {
    Http::preventStrayRequests();
    $this->issuer = str_repeat('a', 48);
    $this->config = ['organization_id' => LegalSetting::findOrFail(1)->organization_id, 'url' => 'https://example.test', 'issuer_key' => $this->issuer, 'key' => 'fake', 'secret' => 'fake'];
    config(['legal.stores.1' => $this->config]);
});

test('only the store backend can issue tickets, with a short expiry and no guest access', function () {
    $this->postJson('/api/stores/1/ticket', ['customer_id' => 42])->assertUnauthorized();
    $this->withToken($this->issuer)->postJson('/api/stores/1/ticket', ['customer_id' => 0])->assertUnprocessable();
    $ticket = $this->postJson('/api/stores/1/ticket', ['customer_id' => 42])->assertOk()->json('ticket');
    $this->travel(61)->seconds();
    $this->postJson('/api/stores/1/login', compact('ticket'))->assertUnauthorized();
    Http::assertNothingSent();
});

test('a store ticket is single use and private results are bound to the store customer and bot', function () {
    $other = LegalSetting::create(['name' => 'Other', 'enabled' => true, 'organization_id' => $this->config['organization_id']]);
    config(['legal.stores.'.$other->id => $this->config]);
    $ticket = $this->withToken($this->issuer)->postJson('/api/stores/1/ticket', ['customer_id' => 42])->json('ticket');
    $this->postJson('/api/stores/'.$other->id.'/login', compact('ticket'))->assertUnauthorized();
    $session = $this->postJson('/api/stores/1/login', compact('ticket'))->assertOk()->json('session');
    $this->postJson('/api/stores/1/login', compact('ticket'))->assertUnauthorized();
    $this->withToken($session)->postJson('/api/stores/'.$other->id.'/orders')->assertUnauthorized();
    Http::fake(['example.test/*' => Http::response([
        ['id' => 8, 'customer_id' => 42, 'status' => 'completed', 'billing' => 'private'],
        ['id' => 9, 'customer_id' => 43, 'status' => 'pending'],
        ['id' => 12, 'customer_id' => 0, 'status' => 'pending'],
    ])]);
    $this->postJson('/api/stores/1/orders', ['customer_id' => 43])->assertExactJson(['orders' => [['id' => 8, 'status' => 'completed']]]);
    $this->postJson('/api/stores/1/orders', ['order_id' => 9])->assertExactJson(['orders' => []]);
    $this->postJson('/api/stores/1/logout')->assertOk();
    $this->postJson('/api/stores/1/orders')->assertUnauthorized();
    $this->assertDatabaseCount('legal_messages', 0);
});

test('customer sessions expire and fail closed after a store changes organization', function () {
    $ticket = $this->withToken($this->issuer)->postJson('/api/stores/1/ticket', ['customer_id' => 5])->json('ticket');
    $session = $this->postJson('/api/stores/1/login', compact('ticket'))->json('session');
    $this->travel(16)->minutes();
    $this->withToken($session)->postJson('/api/stores/1/orders')->assertUnauthorized();
    config(['legal.stores.1.organization_id' => 999]);
    $this->withToken($this->issuer)->postJson('/api/stores/1/ticket', ['customer_id' => 42])->assertNotFound();
});

test('order controls are limited to the configured bot and never include backend credentials', function () {
    $this->get('/widget/1')->assertOk()->assertSee('سفارش‌های من')->assertDontSee($this->issuer);
    config(['legal.stores' => []]);
    $this->get('/widget/1')->assertOk()->assertDontSee('سفارش‌های من');
});
