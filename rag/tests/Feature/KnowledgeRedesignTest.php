<?php

use App\Filament\Pages\KnowledgeManagement;
use App\Models\LegalSetting;
use App\Models\LegalSource;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;

uses(RefreshDatabase::class);

test('knowledge page shows source type cards and stats', function () {
    $user = User::factory()->create(['legal_admin' => true]);
    $user->ensureOrganization();
    $this->actingAs($user)->get('/admin/knowledge-management')
        ->assertOk()
        ->assertSee(__('knowledge.hero_title'))
        ->assertSee(__('ui.muchat.src_file'))
        ->assertSee(__('ui.muchat.src_website'))
        ->assertSee(__('ui.muchat.src_text'))
        ->assertSee(__('ui.muchat.src_qa'))
        ->assertSee(__('ui.muchat.src_wordpress'))
        ->assertSee(__('ui.muchat.src_api'))
        ->assertSee(__('knowledge.stat_ready'));
});

test('knowledge lang keys match between fa and en', function () {
    $fa = require lang_path('fa/knowledge.php');
    $en = require lang_path('en/knowledge.php');
    expect(array_keys($en))->toBe(array_keys($fa));
});

test('bot edit sources add button goes to the knowledge cards, no plain create form', function () {
    $relation = file_get_contents(app_path('Filament/Resources/LegalSettings/RelationManagers/SourcesRelationManager.php'));
    expect($relation)
        ->toContain('/admin/knowledge-management')
        ->not->toContain('CreateAction');
});

test('toggle labels are rtl with the switch pushed to the far end', function () {
    // Filament 5 markup: wrapper .fi-fo-toggle-wrp > .fi-fo-field-label-col
    // + .fi-fo-field-content-col > button.fi-toggle.fi-fo-toggle.
    // The old .fi-fo-field-wrp-label selector does not exist in v5.
    $provider = file_get_contents(app_path('Providers/Filament/AdminPanelProvider.php'));
    expect($provider)
        ->toContain('.fi-fo-toggle-wrp{display:flex;align-items:center;gap:.85rem;direction:rtl')
        ->toContain('.fi-fo-toggle-wrp .fi-fo-field-label-col{flex:1 1 auto;min-width:0}')
        ->toContain('.fi-fo-toggle-wrp .fi-fo-field-content-col{flex:0 0 auto')
        ->toContain('.fi-toggle.fi-toggle-on>:first-child{transform:translateX(1.25rem)}')
        ->toContain('.fi-toggle.fi-toggle-off>:first-child{transform:translateX(0)}')
        ->not->toContain('fi-fo-field-wrp-label');
});

test('upload limits in docker cover the promised 10MB files', function () {
    $dockerfile = file_get_contents(base_path('Dockerfile'));
    $entrypoint = file_get_contents(base_path('docker/entrypoint.sh'));
    expect($dockerfile)->toContain('upload_max_filesize=210M')->toContain('post_max_size=460M')
        ->and($entrypoint)->toContain('upload_max_filesize=210M')->toContain('post_max_size=460M');
});

test('upload errors name the file in Persian, never files.0', function () {
    expect(__('validation.attributes')['files.*'])->toBe('فایل')
        ->and(__('validation.custom')['files.*']['max'])->toContain('۱۰ مگابایت')
        ->and(__('validation.custom')['files.*']['mimes'])->toContain('PDF');
});

test('a near-10MB Persian-named PDF uploads through the knowledge page', function () {
    Queue::fake();
    $bot = LegalSetting::create(['name' => 'ربات تست', 'embedding_model' => 'bge-m3']);
    $stream = 'BT /F1 24 Tf 72 720 Td (Dadban law text) Tj ET';
    $pdf = "%PDF-1.4\n1 0 obj<</Type/Catalog/Pages 2 0 R>>endobj\n"
        ."2 0 obj<</Type/Pages/Kids[3 0 R]/Count 1>>endobj\n"
        ."3 0 obj<</Type/Page/Parent 2 0 R/MediaBox[0 0 612 792]/Contents 4 0 R/Resources<</Font<</F1 5 0 R>>>>>>endobj\n"
        .'4 0 obj<</Length '.strlen($stream).">>stream\n".$stream."\nendstream endobj\n"
        ."5 0 obj<</Type/Font/Subtype/Type1/BaseFont/Helvetica>>endobj\n";
    // Pad with a PDF comment to ~9MB, near the stated 10MB limit.
    $pdf .= '%'.str_repeat('a', 9 * 1024 * 1024)."\n%%EOF";
    $file = UploadedFile::fake()->createWithContent('نسخه چاپی قانون آیین دادرسی کیفری.pdf', $pdf);

    Livewire::actingAs(User::factory()->create(['legal_admin' => true]))
        ->test(KnowledgeManagement::class)
        ->set('botId', $bot->id)
        ->set('files', [$file])
        ->call('uploadFiles')
        ->assertHasNoErrors();

    $source = LegalSource::where('bot_id', $bot->id)->sole();
    expect($source->title)->toBe('نسخه چاپی قانون آیین دادرسی کیفری')
        ->and($source->source_type)->toBe('pdf')
        ->and($source->body)->toContain('Dadban law text');
});

test('upload submit does not use the reserved Livewire upload name and sources are multi-column', function () {
    // Livewire reserves $wire.upload for its JS file-upload API; a component
    // method named upload() makes wire:submit="upload" crash in the browser
    // (UploadManager: Cannot read properties of undefined, reading 'name').
    $blade = file_get_contents(resource_path('views/filament/pages/knowledge-management.blade.php'));
    $component = file_get_contents(app_path('Filament/Pages/KnowledgeManagement.php'));
    $provider = file_get_contents(app_path('Providers/Filament/AdminPanelProvider.php'));
    expect($blade)->toContain('wire:submit="uploadFiles"')
        ->toContain('wire:model="files"')
        ->toContain('class="km-sources"')
        ->not->toContain('wire:submit="upload"')
        ->and($component)->toContain('function uploadFiles()')
        ->not->toContain('function upload()')
        ->and($provider)->toContain('.km-sources{display:grid;grid-template-columns:repeat(auto-fill,minmax(320px,1fr))');
});
