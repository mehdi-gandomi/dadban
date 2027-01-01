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

test('widget voice lives inside the composer with a live waveform and no separate bar', function () {
    $widget = file_get_contents(resource_path('views/widget.blade.php'));
    $this->get('/widget/1')->assertOk()
        ->assertSee('id="mic"', false)
        ->assertSee('id="voiceInline"', false)
        ->assertSee('id="voiceWave"', false)
        ->assertSee('id="voiceConfirm"', false)
        ->assertDontSee('id="voicePreview"', false)
        ->assertDontSee('ارسال ویس')
        ->assertSee('ضبط پیام صوتی');
    expect($widget)->toContain('createAnalyser')
        ->and($widget)->toContain('getByteFrequencyData')
        ->and($widget)->toContain("voiceUi('transcribing')")
        // Stop lands the transcript in the editable box; send transcribes and sends.
        ->and($widget)->toContain('field.value=(field.value.trim()')
        ->and($widget)->not->toContain('voiceSend');
});

test('widget shows a typing indicator with robot avatar and animated dots', function () {
    $widget = file_get_contents(resource_path('views/widget.blade.php'));
    expect($widget)->toContain('function showTyping()')
        ->and($widget)->toContain('typingHead()')
        ->and($widget)->toContain('ui.widget.s43')
        ->and($widget)->toContain('dotBounce')
        ->and($widget)->toContain('prefers-reduced-motion');
    expect(__('ui.widget.s43'))->toBe('در حال نوشتن');
});

test('widget voice defaults to local tinyasr and returns the transcript without storing or sending a message', function () {
    Queue::fake();
    Http::fake(['127.0.0.1:9093/*' => Http::response(['text' => 'وضعیت پرونده هزار و دویست و سی و چهار چیست؟'])]);
    $wav = widgetVoiceWavBytes();

    $this->withToken(str_repeat('a', 64))
        ->post('/api/widget/1/voice', ['audio' => widgetVoiceUpload($wav)])
        ->assertOk()
        ->assertJsonPath('transcript', 'وضعیت پرونده هزار و دویست و سی و چهار چیست؟')
        ->assertJsonPath('provider', 'tinyasr')
        ->assertJsonMissingPath('id')
        ->assertJsonMissingPath('pending');

    // Nothing is stored or answered until the visitor edits and presses send.
    expect(LegalMessage::count())->toBe(0)
        ->and(Consultation::count())->toBe(0);
    Queue::assertNothingPushed();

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
        ->post('/api/widget/1/voice', ['audio' => widgetVoiceUpload(widgetVoiceWavBytes())])
        ->assertOk()
        ->assertJsonPath('transcript', 'مهلت پرداخت چند روز است؟')
        ->assertJsonPath('provider', 'vajlabs')
        ->assertDontSee('test-vajlabs-key-not-real');

    expect(LegalMessage::count())->toBe(0)
        ->and(Consultation::count())->toBe(0);
    Queue::assertNothingPushed();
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
        ->post('/api/widget/1/voice', ['audio' => widgetVoiceUpload(widgetVoiceWavBytes())])
        ->assertStatus(503)->assertJsonPath('message', __('ui.speech_to_text.s6'));

    expect(LegalMessage::count())->toBe(0)
        ->and(Consultation::count())->toBe(0);
});

test('widget voice empty transcript is rejected without creating a message', function () {
    Http::fake(['127.0.0.1:9093/*' => Http::response(['text' => '  '])]);

    $this->withToken(str_repeat('d', 64))
        ->post('/api/widget/1/voice', ['audio' => widgetVoiceUpload(widgetVoiceWavBytes())])
        ->assertStatus(422)->assertJsonPath('message', __('ui.speech_to_text.s2'));

    expect(LegalMessage::count())->toBe(0)
        ->and(Consultation::count())->toBe(0);
});

test('widget voice rejects a non-wav file without calling the provider', function () {
    Http::preventStrayRequests();

    $this->withToken(str_repeat('e', 64))
        ->post('/api/widget/1/voice', ['audio' => widgetVoiceUpload('this is not audio')])
        ->assertStatus(422)->assertJsonPath('message', __('ui.speech_to_text.s3'));

    expect(LegalMessage::count())->toBe(0)
        ->and(Consultation::count())->toBe(0);
});

test('widget voice requires the visitor token', function () {
    Http::preventStrayRequests();

    $this->post('/api/widget/1/voice', ['audio' => widgetVoiceUpload(widgetVoiceWavBytes())])
        ->assertUnauthorized();

    expect(LegalMessage::count())->toBe(0);
});


test('widget voice tinyasr unreachable returns the precise persian cause', function () {
    config(['legal.stt.provider' => 'tinyasr', 'legal.stt.tinyasr_url' => 'http://tinyasr:9093/transcribe']);
    Http::fake(['tinyasr:9093/*' => Http::failedConnection('cURL error 7: Failed to connect')]);

    $this->withToken(str_repeat('1', 64))
        ->post('/api/widget/1/voice', ['audio' => widgetVoiceUpload(widgetVoiceWavBytes())])
        ->assertStatus(503)
        ->assertJsonPath('message', __('ui.speech_to_text.s10'));

    expect(LegalMessage::count())->toBe(0);
});

test('widget voice tinyasr http error returns the precise persian cause', function () {
    config(['legal.stt.provider' => 'tinyasr', 'legal.stt.tinyasr_url' => 'http://tinyasr:9093/transcribe']);
    Http::fake(['tinyasr:9093/*' => Http::response(['error' => 'model not ready'], 500)]);

    $this->withToken(str_repeat('2', 64))
        ->post('/api/widget/1/voice', ['audio' => widgetVoiceUpload(widgetVoiceWavBytes())])
        ->assertStatus(503)
        ->assertJsonPath('message', __('ui.speech_to_text.s12', ['status' => 500]));

    expect(LegalMessage::count())->toBe(0);
});

test('widget voice error keeps the recording and retry resends the same file', function () {
    $widget = file_get_contents(resource_path('views/widget.blade.php'));
    // Retry in the error state resends the kept recording; it never discards it.
    expect($widget)->toContain('id="voiceRetry"')
        ->and($widget)->toContain('id="voiceRerecord"')
        ->and($widget)->toContain("voiceRetry.onclick=()=>{if(voiceBlob)transcribeVoice(sendAfterVoice)}")
        ->and($widget)->not->toContain("voiceRetry.onclick=()=>{resetVoice()")
        // The encoded WAV is cached, so the retry sends the identical file.
        ->and($widget)->toContain('if(!voiceWav)voiceWav=await encodeWav16k(voiceBlob)')
        // Re-recording is a separate explicit action.
        ->and($widget)->toContain("voiceRerecord.onclick=()=>{resetVoice();startRecording()}")
        ->and($widget)->toContain("voiceRetry.hidden=mode!=='error'")
        ->and($widget)->toContain("voiceRerecord.hidden=!(mode==='ready'||mode==='error')");
    expect(__('ui.widget.voice_retry_send'))->toBe('تلاش مجدد ارسال همین ویس')
        ->and(__('ui.widget.voice_rerecord'))->toBe('ضبط دوباره');
    app()->setLocale('en');
    expect(__('ui.widget.voice_retry_send'))->toBe('Retry sending this recording')
        ->and(__('ui.widget.voice_rerecord'))->toBe('Record again');
});

test('widget voice stop transcribes to editable text and send transcribes and sends', function () {
    $widget = file_get_contents(resource_path('views/widget.blade.php'));
    expect($widget)->toContain("voiceStop.onclick=()=>{if(recorder?.state==='recording'){stopMode='transcribe';recorder.stop()}}")
        ->and($widget)->toContain("stopMode='send';recorder.stop()")
        ->and($widget)->toContain("transcribeVoice(stopMode==='send')")
        ->and($widget)->toContain('if(sendAfter){submit(false);return}')
        ->and($widget)->not->toContain("stopMode='ready'");
    expect(__('ui.widget.voice_stop_transcribe'))->toBe('توقف و تبدیل به متن')
        ->and(__('ui.widget.voice_send_transcribe'))->toBe('تبدیل و ارسال پیام');
    app()->setLocale('en');
    expect(__('ui.widget.voice_stop_transcribe'))->toBe('Stop and transcribe')
        ->and(__('ui.widget.voice_send_transcribe'))->toBe('Transcribe and send');
});
