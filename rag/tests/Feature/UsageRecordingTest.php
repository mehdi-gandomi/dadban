<?php

use App\Models\LegalSetting;
use App\Models\UsageEvent;
use App\Services\LlmAdminService;
use App\Services\ModelGateway;
use App\Services\VectorSearch;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

beforeEach(function () {
    config(['legal.providers.avalai.url' => 'https://api.avalai.ir/v1', 'legal.providers.avalai.key' => 'aa-test']);
});

test('normal chat usage tokens are recorded', function () {
    Http::fake(['api.avalai.ir/*' => Http::response([
        'choices' => [['message' => ['content' => 'پاسخ']]],
        'usage' => ['prompt_tokens' => 120, 'completion_tokens' => 30, 'total_tokens' => 150],
    ])]);
    $bot = LegalSetting::find(1);
    $bot->update(['provider' => 'avalai', 'model' => 'gpt-4o-mini', 'stream' => false]);
    app(ModelGateway::class)->chat($bot, 'سؤال؟', [], 'visitor', fn ($d) => null);

    $event = UsageEvent::latest('id')->first();
    expect($event->input_tokens)->toBe(120)->and($event->output_tokens)->toBe(30)
        ->and($event->channel)->toBe('web');
});

test('stream chat requests include_usage and records final usage chunk', function () {
    $sse = "data: {\"choices\":[{\"delta\":{\"content\":\"سلام\"},\"finish_reason\":null}]}\n\n"
        ."data: {\"choices\":[],\"usage\":{\"prompt_tokens\":200,\"completion_tokens\":50,\"total_tokens\":250}}\n\n"
        ."data: [DONE]\n\n";
    Http::fake(['api.avalai.ir/*' => Http::response($sse, 200, ['Content-Type' => 'text/event-stream'])]);
    $bot = LegalSetting::find(1);
    $bot->update(['provider' => 'avalai', 'model' => 'gpt-4o-mini', 'stream' => true]);
    $answer = app(ModelGateway::class)->chat($bot, 'سؤال؟', [], 'visitor', fn ($d) => null);

    expect($answer)->toBe('سلام');
    Http::assertSent(fn ($request) => ($request['stream_options']['include_usage'] ?? false) === true);
    $event = UsageEvent::latest('id')->first();
    expect($event->input_tokens)->toBe(200)->and($event->output_tokens)->toBe(50);
});

test('embedding usage tokens are recorded', function () {
    Http::fake(['api.avalai.ir/*' => Http::response([
        'data' => [['index' => 0, 'embedding' => [0.1, 0.2, 0.3]]],
        'usage' => ['prompt_tokens' => 42, 'total_tokens' => 42],
    ])]);
    $bot = LegalSetting::find(1);
    $bot->update(['embedding_provider' => 'avalai', 'embedding_model' => 'text-embedding-3-small']);
    app(VectorSearch::class)->embed($bot, ['متن نمونه']);

    $event = UsageEvent::where('channel', 'embedding')->latest('id')->first();
    expect($event->embedding_tokens)->toBe(42);
});

test('avalai credit reads user api with personal key and never exposes it', function () {
    Http::fake(['api.avalai.ir/user/v1/credit' => Http::response(['credit' => 123456])]);
    $result = app(LlmAdminService::class)->avalaiCredit();

    expect($result['ok'])->toBeTrue()->and($result['credit'])->toBe('123,456')
        ->and(json_encode($result))->not->toContain('aa-test');
});

test('avalai credit with project key explains personal key requirement', function () {
    config(['legal.providers.avalai.key' => 'sk-project']);
    $result = app(LlmAdminService::class)->avalaiCredit();

    expect($result['ok'])->toBeFalse()->and($result['message'])->toContain('aa-');
});

test('zero cost is shown as price not set not misleading zero', function () {
    $usage = file_get_contents(resource_path('views/filament/pages/usage-report.blade.php'));
    $llm = file_get_contents(resource_path('views/filament/pages/llm-management.blade.php'));

    expect($usage)->toContain("__('ui.usage_report.s3')")
        ->and($llm)->toContain("__('ui.usage_report.s3')")
        ->and(__('ui.usage_report.s3'))->toBe('قیمت تنظیم نشده');
});

test('edit bot page has persian title and grouped icon color actions', function () {
    $page = file_get_contents(app_path('Filament/Resources/LegalSettings/Pages/EditLegalSetting.php'));

    expect($page)->toContain('edit_title')->toContain('ActionGroup::make')
        ->toContain('OutlinedBookOpen')->toContain("->color('info')")
        ->toContain('OutlinedInbox')->toContain("->color('success')")
        ->toContain('OutlinedCodeBracket')->toContain("->color('warning')")
        ->not->toContain("Action::make('settings')");
});

test('overlapping pages are hidden from navigation but reachable by links', function () {
    foreach (['BotWizard', 'UsageReport', 'LlmManagement', 'EmbedManagement'] as $page) {
        $code = file_get_contents(app_path("Filament/Pages/{$page}.php"));
        expect($code)->toContain('$shouldRegisterNavigation = false', $page);
    }
    expect(file_get_contents(app_path('Filament/Resources/AiServices/Pages/ManageAiServices.php')))->toContain('/admin/llm-management')
        ->and(file_get_contents(app_path('Filament/Pages/ReportsManagement.php')))->toContain('/admin/usage-report')
        ->and(file_get_contents(app_path('Filament/Pages/ChannelsManagement.php')))->toContain('/admin/embed-management')
        ->and(file_get_contents(resource_path('views/filament/pages/bot-home.blade.php')))->toContain('/admin/bot-wizard');
});
