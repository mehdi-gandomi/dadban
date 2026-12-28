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

test('playground keeps chat history, suggested questions and clear', function () {
    $this->actingAs(User::factory()->create(['legal_admin' => true]));
    $page = new Playground;
    $page->mount();
    expect($page->getSuggestedQuestions())->toHaveCount(3)
        ->and($page->getCurrentBot())->not->toBeNull();
    $page->askSuggested(__('ui.muchat.pg_suggest_1'));
    expect($page->history)->toHaveCount(2)
        ->and($page->history[0]['role'])->toBe('user')
        ->and($page->history[1]['role'])->toBe('bot')
        ->and($page->question)->toBe('');
    $page->clearChat();
    expect($page->history)->toBe([])
        ->and($page->answer)->toBe('');
    $this->get('/admin/playground')->assertOk()
        ->assertSee(__('ui.muchat.pg_empty_title'))
        ->assertSee(__('ui.muchat.pg_suggest_2'))
        ->assertSee(__('ui.muchat.pg_settings'));
});
