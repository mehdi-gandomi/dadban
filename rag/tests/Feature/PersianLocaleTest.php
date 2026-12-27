<?php

function flattenPersianLangKeys(array $items, string $prefix = ''): array
{
    $keys = [];
    foreach ($items as $key => $value) {
        $full = $prefix === '' ? (string) $key : $prefix.'.'.$key;
        if (is_array($value)) {
            $keys = array_merge($keys, flattenPersianLangKeys($value, $full));
        } else {
            $keys[] = $full;
        }
    }
    sort($keys);

    return $keys;
}

use App\Filament\Resources\LegalSettings\RelationManagers\SourcesRelationManager;

test('persian locale modal heading and buttons are persian', function () {
    app()->setLocale('fa');

    expect(__('filament-actions::edit.single.modal.heading', ['label' => __('ui.nav.source_model')]))
        ->toBe('ویرایش منبع دانش')
        ->and(__('filament-actions::edit.single.modal.actions.save.label'))->toBe('ذخیره')
        ->and(__('filament-actions::modal.actions.cancel.label'))->toBe('لغو')
        ->and(__('validation.required', ['attribute' => 'عنوان']))->toBe('وارد کردن عنوان لازم است.')
        ->and(__('auth.failed'))->not->toContain('credentials');

    $method = new ReflectionMethod(SourcesRelationManager::class, 'getModelLabel');
    $method->setAccessible(true);
    expect($method->invoke(null))->toBe('منبع دانش');
});

test('docker pins persian locale so old env cannot make panel english', function () {
    $compose = file_get_contents(base_path('../docker-compose.yml'));

    expect($compose)->toContain('APP_LOCALE: ${APP_LOCALE:-fa}')
        ->toContain('APP_FALLBACK_LOCALE: fa');
});

test('fa and en laravel lang files have exactly the same keys', function () {
    foreach (['validation', 'auth', 'pagination', 'passwords'] as $file) {
        $fa = flattenPersianLangKeys(require lang_path("fa/{$file}.php"));
        $en = flattenPersianLangKeys(require lang_path("en/{$file}.php"));
        expect($en)->toBe($fa, $file);
    }
});

test('no hardcoded english ui labels remain in filament resources', function () {
    $resource = file_get_contents(app_path('Filament/Resources/AiServices/AiServiceResource.php'));
    $usage = file_get_contents(resource_path('views/filament/pages/usage-report.blade.php'));

    expect($resource)->not->toContain("label('Base URL')")
        ->and($usage)->not->toContain('<th>embedding</th>');
});

test('llm and voice test buttons sit in each provider row with icons', function () {
    $llmPage = file_get_contents(app_path('Filament/Pages/LlmManagement.php'));
    $llmView = file_get_contents(resource_path('views/filament/pages/llm-management.blade.php'));
    $voicePage = file_get_contents(app_path('Filament/Pages/VoiceManagement.php'));
    $voiceView = file_get_contents(resource_path('views/filament/pages/voice-management.blade.php'));
    $mcpView = file_get_contents(resource_path('views/filament/pages/mcp-management.blade.php'));

    expect($llmPage)->not->toContain("Action::make('test_'")
        ->toContain('function testProvider')
        ->and($llmView)->toContain('wire:click="testProvider(')
        ->toContain('heroicon-o-bolt')
        ->toContain('testResults')
        ->and($voicePage)->not->toContain("Action::make('test_'")
        ->not->toContain("Action::make('activate_'")
        ->toContain('function testProvider')
        ->toContain('function activateProvider')
        ->and($voiceView)->toContain('wire:click="testProvider(')
        ->toContain('wire:click="activateProvider(')
        ->and($mcpView)->toContain('heroicon-o-bolt');
});
