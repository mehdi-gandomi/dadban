<?php

use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('landing and widget stay Persian RTL even when the app locale is not fa', function () {
    app()->setLocale('en');

    $this->get('/')->assertOk()
        ->assertSee('<html dir="rtl" lang="fa">', false)
        ->assertSee('class="dh-stage" dir="rtl"', false)
        ->assertSee('id="features"', false)
        ->assertSee('id="how"', false)
        ->assertSee('id="sample"', false)
        ->assertSee('id="channels"', false)
        ->assertSee('id="uses"', false)
        ->assertSee('id="security"', false)
        ->assertSee('id="faq"', false)
        ->assertSee('<footer>', false)
        ->assertSee(__('ui.landing.feat_title'))
        ->assertSee(__('ui.landing.footer_legal'))
        ->assertSee('https://github.com/mehdi-gandomi/dadban', false);

    $this->get('/widget/1')->assertOk()
        ->assertSee('<html lang="fa" dir="rtl">', false)
        ->assertSeeInOrder(['class="bot-avatar"', 'دادبان'], false);
});

test('floating robot launcher sits on the right and chat bubbles use logical RTL alignment', function () {
    $this->get('/embed/1/widget.js')->assertOk()
        ->assertSee('direction:rtl;position:fixed;bottom:20px;right:20px;left:auto', false)
        ->assertSee('right:12px;left:auto', false)
        ->assertDontSee('left:20px', false)
        ->assertDontSee('left:12px', false);

    $widget = file_get_contents(resource_path('views/widget.blade.php'));
    expect($widget)->toContain('article{align-self:flex-start')
        ->toContain('.user{align-self:flex-end')
        ->not->toContain('margin-right:auto')
        ->not->toContain('margin-left');

    $landing = file_get_contents(resource_path('views/landing.blade.php'));
    expect($landing)->toContain('body{direction:rtl;text-align:start')
        ->toContain('border-inline-start:1px solid')
        ->toContain('margin-inline-start:auto')
        ->not->toContain('margin-left')
        ->not->toContain('margin-right')
        ->not->toContain('border-right');
});
