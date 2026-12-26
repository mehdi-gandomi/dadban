<?php
use App\Models\LegalSetting;
use App\Models\User;
use App\Services\ModelGateway;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
uses(RefreshDatabase::class);

test('custom instruction is sent in system prompt with default guardrail', function () {
    config(['legal.providers.avalai.key' => 'test']);
    Http::fake(['api.avalai.ir/*' => Http::response(['choices' => [['message' => ['content' => 'پاسخ']]]])]);
    $bot = LegalSetting::find(1);
    $bot->update(['provider' => 'avalai', 'model' => 'test-model', 'stream' => false,
        'instructions' => 'با لحن صمیمی و کوتاه پاسخ بده.']);
    $answer = app(ModelGateway::class)->chat($bot, 'سلام', [], 'user-1', fn () => null);
    expect($answer)->toBe('پاسخ');
    Http::assertSent(function ($request) {
        $system = $request['messages'][0]['content'] ?? '';

        return str_contains($system, 'با لحن صمیمی و کوتاه پاسخ بده.')
            && str_contains($system, __('ui.model_gateway.s1'));
    });
    $form = file_get_contents(app_path('Filament/Resources/LegalSettings/LegalSettingResource.php'));
    expect($form)->toContain("Textarea::make('instructions')")
        ->toContain('legal_settings_legal_setting_resource.s33')
        ->toContain('legal_settings_legal_setting_resource.s34');
    expect(__('ui.legal_settings_legal_setting_resource.s12'))->toBe('دستور سفارشی');
});

test('old blade workspace redirects to filament and no button links to it', function () {
    $this->actingAs(User::factory()->create(['legal_admin' => true]));
    $this->get('/admin/workspace?bot=1&tab=inbox')->assertRedirect('/admin/inbox-management?bot=1');
    $this->get('/admin/workspace?bot=1&tab=embed')->assertRedirect('/admin/embed-management?bot=1');
    $this->get('/admin/workspace?bot=1&tab=sources')->assertRedirect('/admin/knowledge-management?bot=1');
    $this->get('/admin/workspace?bot=1')->assertRedirect('/admin/legal-settings/1/edit');
    expect(file_exists(resource_path('views/desk.blade.php')))->toBeFalse();
    foreach (['Filament/Resources/LegalSettings/Pages/EditLegalSetting.php',
        'Filament/Resources/LegalSettings/LegalSettingResource.php'] as $file) {
        expect(file_get_contents(app_path($file)))->not->toContain('admin/workspace');
    }
    $this->get('/admin/inbox-management?bot=1')->assertOk();
    $this->get('/admin/embed-management?bot=1')->assertOk()->assertSee('/embed/1/widget.js', false);
});
