<?php

use App\Filament\Pages\BrandSettings;
use App\Models\AppSetting;
use App\Models\User;
use App\Services\Brand;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('default brand is danagoo with logo palette tokens', function () {
    expect(Brand::name('fa'))->toBe('داناگو')
        ->and(Brand::name('en'))->toBe('Danagoo')
        ->and(Brand::logo())->toBe('/brand/danagoo-icon.svg')
        ->and(Brand::token('primary'))->toBe('#2563EB')
        ->and(Brand::token('secondary'))->toBe('#14B8A6')
        ->and(Brand::token('accent'))->toBe('#7C3AED')
        ->and(Brand::token('ink'))->toBe('#0F172A')
        ->and(Brand::cssVariables())->toContain('--brand-primary: #2563EB')
        ->and(file_exists(public_path('brand/danagoo-icon.svg')))->toBeTrue();
});

test('panel brand settings change name logo and tokens without code edits', function () {
    $this->actingAs(User::factory()->create(['legal_admin' => true]));
    $page = new BrandSettings;
    $page->mount();
    $page->nameFa = 'برند تازه';
    $page->nameEn = 'New Brand';
    $page->logo = '/brand/custom.svg';
    $page->primary = '#111111';
    $page->save();
    expect(Brand::name('fa'))->toBe('برند تازه')
        ->and(Brand::name('en'))->toBe('New Brand')
        ->and(Brand::logo())->toBe('/brand/custom.svg')
        ->and(Brand::token('primary'))->toBe('#111111')
        ->and(Brand::cssVariables())->toContain('--brand-primary: #111111');
    AppSetting::where('key', 'like', 'brand_%')->delete();
    expect(Brand::name('fa'))->toBe('داناگو');
});

test('landing and login render with brand name and logo', function () {
    $this->followingRedirects()->get('/')->assertOk()->assertSee('داناگو')->assertSee('/brand/danagoo-icon.svg');
    $this->followingRedirects()->get('/login')->assertOk()->assertSee('داناگو')->assertSee('/brand/danagoo-icon.svg');
});
