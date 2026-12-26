<?php

use App\Filament\Pages\EmbedManagement;
use App\Models\LegalSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('widget manager saves appearance and gives install code tabs', function () {
    $this->actingAs(User::factory()->create(['legal_admin' => true]));
    $bot = LegalSetting::find(1);
    $page = new EmbedManagement;
    $page->mount();
    $page->botId = $bot->id;
    $page->widgetName = 'ربات جدید';
    $page->widgetColor = '#145DEE';
    $page->widgetWelcome = 'سلام و خوش آمدید';
    $page->saveWidget();
    expect($bot->fresh()->name)->toBe('ربات جدید');
    $page->codeTab = 'react';
    expect($page->installCode())->toContain('useEffect');
    $page->codeTab = 'next';
    expect($page->installCode())->toContain('Script');
    $this->get('/admin/embed-management?bot='.$bot->id)->assertOk()
        ->assertSee(__('ui.muchat.widget_preview'))->assertSee(__('ui.muchat.code_next'));
});
