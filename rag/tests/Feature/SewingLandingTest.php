<?php

use App\Models\LegalSetting;
use App\Models\Organization;
use App\Services\SewingBotTemplate;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('sewing landing renders rtl with a clear notice before the seeder runs', function () {
    $this->get('/sewing')->assertOk()
        ->assertSee('dir="rtl"', false)
        ->assertSee(__('sewing.title'))
        ->assertSee(__('sewing.bot_missing_title'))
        ->assertDontSee('/embed/', false);
});

test('sewing landing loads the sewing bot widget script after seeding', function () {
    $bot = app(SewingBotTemplate::class)->create(Organization::firstOrFail());
    $this->get('/sewing')->assertOk()
        ->assertSee('/embed/'.$bot->id.'/widget.js', false)
        ->assertSee('data-ask', false)
        ->assertDontSee(__('sewing.bot_missing_title'));
    // Main dadban landing is untouched.
    $this->get('/')->assertOk()->assertSee('/embed/'.LegalSetting::current()->id.'/widget.js', false);
});

test('sewing landing lang keys match in fa and en', function () {
    $fa = require lang_path('fa/sewing.php');
    $en = require lang_path('en/sewing.php');
    expect(array_keys($fa))->toBe(array_keys($en));
});
