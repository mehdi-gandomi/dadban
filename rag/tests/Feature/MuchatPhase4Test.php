<?php

use App\Filament\Pages\Playground;
use App\Models\LegalSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('playground tests draft without saving then saves final', function () {
    $this->actingAs(User::factory()->create(['legal_admin' => true]));
    $bot = LegalSetting::find(1);
    $bot->update(['instructions' => 'دستور قبلی']);
    $page = new Playground;
    $page->mount();
    $page->draftInstructions = 'دستور پیش‌نویس جدید';
    $page->question = 'سلام';
    $page->ask();
    expect($page->answer)->not->toBe('')
        ->and($bot->fresh()->instructions)->toBe('دستور قبلی');
    $page->saveFinal();
    expect($bot->fresh()->instructions)->toBe('دستور پیش‌نویس جدید');
    $this->get('/admin/playground')->assertOk()->assertSee(__('ui.muchat.pg_temperature'));
});
