<?php

use App\Jobs\AnswerChat;
use App\Models\Consultation;
use App\Models\LegalMessage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;

uses(RefreshDatabase::class);

/** Synthetic PCM16 mono 16kHz WAV bytes (silence); no real audio. */
function widgetVoiceWavBytes(int $frames = 1600): string
{
    $pcm = str_repeat("\0\0", $frames);

    return 'RIFF'.pack('V', 36 + strlen($pcm)).'WAVEfmt '
        .pack('VvvVVvv', 16, 1, 1, 16000, 32000, 2, 16)
        .'data'.pack('V', strlen($pcm)).$pcm;
}

function widgetVoiceUpload(string $contents, string $name = 'voice.wav'): UploadedFile
{
    $path = tempnam(sys_get_temp_dir(), 'widget-voice-');
    file_put_contents($path, $contents);

    return new UploadedFile($path, $name, 'audio/wav', null, true);
}

test('widget shows a voice recording button', function () {
    $this->get('/widget/1')->assertOk()
        ->assertSee('id="mic"', false)
        ->assertSee('id="voicePreview"', false)
        ->assertSee('ضبط پیام صوتی');
});

test('widget voice defaults to local tinyasr and stores the transcript as the user message', function () {
    Queue::fake();
    Http::fake(['127.0.0.1:9093/*' => Http::response(['text' => 'وضعیت پرونده هزار و دویست و سی و چهار چیست؟'])]);
    $wav = widgetVoiceWavBytes();

    $response = $this->withToken(str_repeat('a', 64))
        ->post('/api/widget/1/voice', ['audio' => widgetVoiceUpload($wav), 'external' => '1'])
        ->assertOk()
        ->assertJsonPath('transcript', 'وضعیت پرونده هزار و دویست و سی و چهار چیست؟')
        ->assertJsonPath('provider', 'tinyasr');

    expect($response->json('id'))->not->toBeEmpty()
        ->and($response->json('pending'))->not->toBeNull()
        ->and(LegalMessage::where('role', 'user')->value('body'))->toBe('وضعیت پرونده هزار و دویست و سی و چهار چیست؟')
        ->and(Consultation::count())->toBe(1);
    Queue::assertPushed(AnswerChat::class);

    // TinyASR receives raw PCM (no WAV header) with the sample rate.
    Http::assertSent(function ($request) use ($wav) {
        return $request->url() === 'http://127.0.0.1:9093/transcribe'
            && str_contains($request->header('Content-Type')[0] ?? '', 'audio/L16;rate=16000')
            && $request->body() === substr($wav, 44);
    });
});

test('widget voice can select vajlabs shur sync with the server-side key only', function () {
    Queue::fake();
    config(['legal.stt.provider' => 'vajlabs', 'legal.stt.vajlabs_key' => 'test-vajlabs-key-not-real']);
    Http::fake(['api.vajlabs.ir/*' => Http::response(['text' => 'مهلت پرداخت چند روز است؟'])]);

    $this->withToken(str_repeat('b', 64))
        ->post('/api/widget/1/voice', ['audio' => widgetVoiceUpload(widgetVoiceWavBytes()), 'external' => '0'])
        ->assertOk()
        ->assertJsonPath('transcript', 'مهلت پرداخت چند روز است؟')
        ->assertJsonPath('provider', 'vajlabs')
        ->assertDontSee('test-vajlabs-key-not-real');

    expect(LegalMessage::where('role', 'user')->value('body'))->toBe('مهلت پرداخت چند روز است؟');
    Queue::assertPushed(AnswerChat::class);
    Http::assertSent(function ($request) {
        return $request->url() === 'https://api.vajlabs.ir/v1/transcriptions/sync'
            && ($request->header('Authorization')[0] ?? '') === 'Bearer test-vajlabs-key-not-real'
            && str_contains($request->body(), 'name="model"')
            && str_contains($request->body(), 'shur-sync-stt')
            && str_contains($request->body(), 'name="file"');
    });
});

test('widget voice with vajlabs selected but no key fails without creating a message', function () {
    config(['legal.stt.provider' => 'vajlabs', 'legal.stt.vajlabs_key' => null]);
    Http::preventStrayRequests();

    $this->withToken(str_repeat('c', 64))
        ->post('/api/widget/1/voice', ['audio' => widgetVoiceUpload(widgetVoiceWavBytes()), 'external' => '1'])
        ->assertStatus(503)->assertJsonPath('message', __('ui.speech_to_text.s4'));

    expect(LegalMessage::count())->toBe(0)
        ->and(Consultation::count())->toBe(0);
});

test('widget voice empty transcript is rejected without creating a message', function () {
    Http::fake(['127.0.0.1:9093/*' => Http::response(['text' => '  '])]);

    $this->withToken(str_repeat('d', 64))
        ->post('/api/widget/1/voice', ['audio' => widgetVoiceUpload(widgetVoiceWavBytes()), 'external' => '1'])
        ->assertStatus(422)->assertJsonPath('message', __('ui.speech_to_text.s2'));

    expect(LegalMessage::count())->toBe(0)
        ->and(Consultation::count())->toBe(0);
});

test('widget voice rejects a non-wav file without calling the provider', function () {
    Http::preventStrayRequests();

    $this->withToken(str_repeat('e', 64))
        ->post('/api/widget/1/voice', ['audio' => widgetVoiceUpload('this is not audio'), 'external' => '1'])
        ->assertStatus(422)->assertJsonPath('message', __('ui.speech_to_text.s3'));

    expect(LegalMessage::count())->toBe(0)
        ->and(Consultation::count())->toBe(0);
});

test('widget voice requires the visitor token', function () {
    Http::preventStrayRequests();

    $this->post('/api/widget/1/voice', ['audio' => widgetVoiceUpload(widgetVoiceWavBytes()), 'external' => '1'])
        ->assertUnauthorized();

    expect(LegalMessage::count())->toBe(0);
});
