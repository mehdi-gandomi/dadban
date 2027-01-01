<?php

use App\Models\LegalSetting;
use App\Services\SpeechToText;
use App\Services\VoiceAdminService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

function voiceWav(int $seconds = 1, int $rate = 16000): string
{
    $pcm = str_repeat("\x00\x00", $rate * $seconds);
    $header = 'RIFF'.pack('V', 36 + strlen($pcm)).'WAVEfmt '
        .pack('VvvVVvv', 16, 1, 1, $rate, $rate * 2, 2, 16)
        .'data'.pack('V', strlen($pcm));

    return $header.$pcm;
}

test('voice provider list shows status and prices without exposing keys', function () {
    config(['legal.stt.vajlabs_key' => 'secret-vajlabs-key']);
    $providers = collect(app(VoiceAdminService::class)->providers())->keyBy('key');

    expect($providers)->toHaveKeys(['tinyasr', 'vajlabs-sync', 'vajlabs-async'])
        ->and($providers['tinyasr']['price_per_minute'])->toBe(0)
        ->and($providers['vajlabs-sync']['price_per_minute'])->toBe(200)
        ->and($providers['vajlabs-async']['price_per_minute'])->toBe(833)
        ->and($providers['vajlabs-sync']['configured'])->toBeTrue()
        ->and(json_encode($providers))->not->toContain('secret-vajlabs-key');
});

test('vajlabs without key reports not configured and does not call out', function () {
    config(['legal.stt.vajlabs_key' => '']);
    Http::preventStrayRequests();

    $result = app(VoiceAdminService::class)->testConnection('vajlabs-sync');

    expect($result['ok'])->toBeFalse()
        ->and($result['message'])->toContain('تنظیم نشده');
});

test('tinyasr connection test succeeds against mocked health endpoint', function () {
    config(['legal.stt.tinyasr_url' => 'http://127.0.0.1:9093/transcribe']);
    Http::fake(['127.0.0.1:9093/health' => Http::response(['ok' => true], 200)]);

    expect(app(VoiceAdminService::class)->testConnection('tinyasr')['ok'])->toBeTrue();
});

test('panel selection wins over env fallback and drives transcription', function () {
    config(['legal.stt.provider' => 'tinyasr', 'legal.stt.vajlabs_key' => 'k']);
    $service = app(VoiceAdminService::class);

    expect($service->activeProvider())->toBe('tinyasr')
        ->and($service->setActiveProvider('vajlabs-sync'))->toBeTrue()
        ->and($service->activeProvider())->toBe('vajlabs-sync')
        ->and($service->setActiveProvider('unknown'))->toBeFalse();

    Http::fake(['api.vajlabs.ir/*' => Http::response(['text' => 'سلام دنیا'], 200)]);
    $result = app(SpeechToText::class)->transcribe(voiceWav(60), LegalSetting::find(1));

    expect($result)->toMatchArray(['text' => 'سلام دنیا', 'provider' => 'vajlabs'])
        ->and(DB::table('usage_events')->where('channel', 'voice')->count())->toBe(1)
        ->and((float) DB::table('usage_events')->where('channel', 'voice')->value('cost'))->toBe(200.0);
});

test('voice usage is grouped by provider', function () {
    config(['legal.stt.vajlabs_key' => 'k']);
    app(VoiceAdminService::class)->setActiveProvider('vajlabs-sync');
    Http::fake(['api.vajlabs.ir/*' => Http::response(['text' => 'تست'], 200)]);
    app(SpeechToText::class)->transcribe(voiceWav(30), LegalSetting::find(1));

    $rows = app(VoiceAdminService::class)->usageByProvider();

    expect($rows)->toHaveCount(1)
        ->and($rows[0]['provider'])->toBe('vajlabs')
        ->and((int) $rows[0]['calls'])->toBe(1);
});

test('tinyasr model status and panel download retry', function () {
    $dir = sys_get_temp_dir().'/tinyasr-model-'.uniqid();
    config(['legal.stt.tinyasr_dir' => $dir, 'legal.stt.tinyasr_model' => 'en-fa',
        'legal.stt.tinyasr_url' => 'http://tinyasr:9093/transcribe']);
    Http::fake([
        'tinyasr:9093/health' => Http::response(['ok' => true]),
        '*' => Http::response('model-bytes'),
    ]);
    $service = app(VoiceAdminService::class);
    expect($service->tinyAsrModelStatus()['downloaded'])->toBeFalse()
        ->and($service->tinyAsrModelStatus()['missing'])->toHaveCount(3);

    $result = $service->downloadTinyAsrModel();
    expect($result['ok'])->toBeTrue()
        ->and($service->tinyAsrModelStatus()['downloaded'])->toBeTrue()
        ->and($service->tinyAsrModelStatus()['ready'])->toBeTrue()
        ->and($service->tinyAsrModelStatus()['size'])->toBeGreaterThan(0)
        ->and($service->tinyAsrModelStatus()['updated_at'])->not->toBeNull();
});
