<?php

use App\Filament\Pages\ErrorLogManagement;
use App\Models\ErrorLog;
use App\Models\LegalSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

test('error detail opens in a modal with metadata and closes', function () {
    $bot = LegalSetting::create(['name' => 'دادبان']);
    $log = ErrorLog::create([
        'area' => 'embedding', 'level' => 'error', 'bot_id' => $bot->id,
        'message' => 'خطا در بردارسازی منبع',
        'detail' => 'ConnectionException: cURL error 28 Operation timed out for https://api.avalai.ir/v1/embeddings',
    ]);

    Livewire::test(ErrorLogManagement::class)
        ->assertDontSee('dadban-modal-backdrop', false)
        ->call('openDetail', $log->id)
        ->assertSet('selectedLogId', $log->id)
        ->assertSee('dadban-modal-backdrop', false)
        ->assertSee('cURL error 28')
        ->assertSee('خطا در بردارسازی منبع')
        ->assertSee('دادبان')
        ->assertSee(__('ui.error_log_management.copy'))
        ->call('closeDetail')
        ->assertSet('selectedLogId', null)
        ->assertDontSee('dadban-modal-backdrop', false);
});
