<?php

namespace App\Services;

use App\Models\AppSetting;
use App\Models\LegalSetting;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Server-side Persian speech-to-text for widget voice messages.
 *
 * TinyASR (local, no key) is the default provider and stays the default;
 * VajLabs is a selectable second option (STT_PROVIDER=vajlabs) whose key is
 * read only from the server-side VAJLABS_API_KEY env/config and is never
 * logged or returned. The audio itself is never persisted: only the
 * transcript becomes a chat message.
 */
class SpeechToText
{
    /**
     * Transcribe a PCM16 WAV recording.
     *
     * Optimization is conservative and deterministic (see
     * VoiceTranscriptOptimizer): this bot's glossary and the recent
     * conversation are handed only to providers with a documented context
     * parameter (VajLabs async), and every provider's output passes the
     * same meaning-preserving correction. The raw transcript stays in the
     * result for before/after comparison.
     *
     * @return array{text: string, raw_text: string, provider: string, corrected: bool}
     *
     * @throws SpeechToTextException Persian message + HTTP status on any failure
     */
    public function transcribe(string $wavBytes, ?LegalSetting $bot = null, ?string $owner = null, ?string $chatId = null): array
    {
        $wav = $this->parseWav($wavBytes);
        // Panel choice (app_settings) wins; STT_PROVIDER in .env is fallback.
        $selected = app(VoiceAdminService::class)->activeProvider();
        $provider = str_starts_with($selected, 'vajlabs') ? 'vajlabs' : 'tinyasr';

        $optimizer = app(VoiceTranscriptOptimizer::class);
        $glossaryEntries = $bot !== null ? $optimizer->glossaryEntriesForBot($bot) : [];
        $glossary = $bot !== null ? $optimizer->glossaryForBot($bot) : [];
        $context = $bot !== null
            ? $optimizer->providerContext(
                $glossary,
                $optimizer->recentContext($bot, $owner, $chatId),
                (string) config('legal.stt.vajlabs_context', ''),
            )
            : '';

        $rawText = match ($provider) {
            'tinyasr' => $this->transcribeWithTinyAsr($wav),
            'vajlabs' => $this->transcribeWithVajLabs($wavBytes, $context),
            default => throw new SpeechToTextException(__('ui.speech_to_text.s1'), 503),
        };

        $rawText = trim($rawText);
        $text = $optimizer->correct($rawText, $glossaryEntries);
        if ($text !== '' && $bot !== null) {
            $seconds = strlen($wav['pcm']) / 2 / max(1, $wav['rate']);
            $price = VoiceAdminService::providersList()[$selected]['price_per_minute'] ?? 0;
            try {
                app(UsageRecorder::class)->record(
                    $bot, 'voice', $provider,
                    $selected === 'vajlabs-async' ? 'mahur-async-stt' : ($selected === 'vajlabs-sync' ? 'shur-sync-stt' : 'tinyasr'),
                    0, 0, 0, round($seconds / 60 * $price, 2),
                    ['seconds' => round($seconds, 2), 'currency' => 'IRT'],
                );
            } catch (\Throwable) {
                // Usage recording must never break transcription.
            }
        }
        if ($text === '') {
            throw new SpeechToTextException(__('ui.speech_to_text.s2'), 422);
        }

        return [
            'text' => $text,
            'raw_text' => $rawText,
            'provider' => $provider,
            'corrected' => $text !== $rawText,
        ];
    }

    /**
     * Parse a PCM16 WAV into mono PCM bytes plus sample rate.
     *
     * @return array{pcm: string, rate: int}
     */
    private function parseWav(string $bytes): array
    {
        $invalid = fn (): SpeechToTextException => new SpeechToTextException(__('ui.speech_to_text.s3'), 422);

        if (strlen($bytes) < 44 || substr($bytes, 0, 4) !== 'RIFF' || substr($bytes, 8, 4) !== 'WAVE') {
            throw $invalid();
        }

        $format = null;
        $data = null;
        $offset = 12;
        $length = strlen($bytes);
        while ($offset + 8 <= $length) {
            $chunkId = substr($bytes, $offset, 4);
            $chunkSize = unpack('V', substr($bytes, $offset + 4, 4))[1];
            $chunkStart = $offset + 8;
            if ($chunkStart + $chunkSize > $length) {
                throw $invalid();
            }
            if ($chunkId === 'fmt ') {
                if ($chunkSize < 16) {
                    throw $invalid();
                }
                $format = unpack('vaudioFormat/vchannels/VsampleRate/VbyteRate/vblockAlign/vbitsPerSample', substr($bytes, $chunkStart, 16));
            } elseif ($chunkId === 'data') {
                $data = substr($bytes, $chunkStart, $chunkSize);
            }
            // Chunks are word-aligned: odd sizes carry one pad byte.
            $offset = $chunkStart + $chunkSize + ($chunkSize % 2);
        }

        if ($format === null || $data === null || $data === ''
            || (int) $format['audioFormat'] !== 1
            || (int) $format['bitsPerSample'] !== 16
            || (int) $format['channels'] < 1
            || (int) $format['sampleRate'] < 4000
            || (int) $format['sampleRate'] > 96000) {
            throw $invalid();
        }

        $channels = (int) $format['channels'];
        $pcm = $channels === 1 ? $data : $this->downmixToMono($data, $channels);
        if (strlen($pcm) % 2 === 1) {
            $pcm = substr($pcm, 0, -1);
        }
        if ($pcm === '') {
            throw $invalid();
        }

        return ['pcm' => $pcm, 'rate' => (int) $format['sampleRate']];
    }

    private function downmixToMono(string $data, int $channels): string
    {
        $samples = unpack('v*', substr($data, 0, strlen($data) - (strlen($data) % (2 * $channels))));
        if ($samples === false) {
            return '';
        }
        $mono = '';
        $values = array_values($samples);
        for ($i = 0; $i < count($values); $i += $channels) {
            $sum = 0;
            for ($c = 0; $c < $channels; $c++) {
                $value = (int) $values[$i + $c];
                $sum += $value >= 32768 ? $value - 65536 : $value;
            }
            $average = (int) round($sum / $channels);
            $mono .= pack('v', $average < 0 ? $average + 65536 : $average);
        }

        return $mono;
    }

    /**
     * @param  array{pcm: string, rate: int}  $wav
     */
    private function transcribeWithTinyAsr(array $wav): string
    {
        $url = (string) config('legal.stt.tinyasr_url', 'http://127.0.0.1:9093/transcribe');
        try {
            $response = Http::timeout(45)->connectTimeout(2)->acceptJson()
                ->withBody($wav['pcm'], 'audio/L16;rate='.$wav['rate'])
                ->post($url);
        } catch (ConnectionException $exception) {
            Log::warning('TinyASR transcription unreachable', [
                'url' => $url,
                'error' => $exception->getMessage(),
            ]);
            $timedOut = str_contains(strtolower($exception->getMessage()), 'timed out')
                || str_contains($exception->getMessage(), 'cURL error 28');
            throw new SpeechToTextException(
                __($timedOut ? 'ui.speech_to_text.s11' : 'ui.speech_to_text.s10'),
                503,
            );
        }
        if (! $response->successful()) {
            Log::warning('TinyASR transcription failed', [
                'url' => $url,
                'status' => $response->status(),
                'error' => (string) $response->json('error', ''),
            ]);
            throw new SpeechToTextException(
                __('ui.speech_to_text.s12', ['status' => $response->status()]),
                503,
            );
        }

        return (string) $response->json('text', '');
    }

    private function transcribeWithVajLabs(string $wavBytes, string $context = ''): string
    {
        $key = (string) config('legal.stt.vajlabs_key', '');
        if ($key === '') {
            throw new SpeechToTextException(__('ui.speech_to_text.s6'), 503);
        }

        $baseUrl = rtrim((string) config('legal.stt.vajlabs_base_url', 'https://api.vajlabs.ir/v1'), '/');
        $mode = AppSetting::get('stt_provider') === 'vajlabs-async' ? 'async' : strtolower(trim((string) config('legal.stt.vajlabs_mode', 'sync')));
        $model = trim((string) config('legal.stt.vajlabs_model', ''));
        $timeout = max(5, (int) config('legal.stt.vajlabs_timeout', 60));

        try {
            if ($mode === 'async' || $model === 'mahur-async-stt') {
                return $this->transcribeWithVajLabsAsync($wavBytes, $baseUrl, $key, $timeout, $context);
            }
            // Sync (Shur) has no documented context parameter: send none
            // rather than guessing an undocumented field.

            $response = Http::withToken($key)->timeout($timeout)->connectTimeout(5)->acceptJson()
                ->attach('file', $wavBytes, 'voice.wav', ['Content-Type' => 'audio/wav'])
                ->post($baseUrl.'/transcriptions/sync', ['model' => $model !== '' ? $model : 'shur-sync-stt']);
        } catch (ConnectionException) {
            throw new SpeechToTextException(__('ui.speech_to_text.s4'), 503);
        }

        if (! $response->successful()) {
            throw $this->vajLabsError($response);
        }

        return (string) $response->json('text', '');
    }

    private function transcribeWithVajLabsAsync(string $wavBytes, string $baseUrl, string $key, int $timeout, string $context = ''): string
    {
        $upload = Http::withToken($key)->timeout($timeout)->connectTimeout(5)->acceptJson()
            ->attach('file', $wavBytes, 'voice.wav', ['Content-Type' => 'audio/wav'])
            ->post($baseUrl.'/files');
        if (! $upload->successful() || ! $upload->json('id')) {
            throw $this->vajLabsError($upload);
        }

        $payload = [
            'file_id' => $upload->json('id'),
            'model' => 'mahur-async-stt',
            'language_hints' => ['fa'],
        ];
        // Documented async `context`: operator context + this bot's
        // glossary + recent conversation, assembled by the optimizer.
        if (trim($context) !== '') {
            $payload['context'] = trim($context);
        }

        $created = Http::withToken($key)->timeout($timeout)->connectTimeout(5)->acceptJson()
            ->post($baseUrl.'/transcriptions', $payload);
        if (! $created->successful() || ! $created->json('id')) {
            throw $this->vajLabsError($created);
        }

        $interval = max(0, (int) config('legal.stt.vajlabs_poll_interval', 2));
        $deadline = time() + max(10, (int) config('legal.stt.vajlabs_poll_timeout', 180));
        while (true) {
            $job = Http::withToken($key)->timeout($timeout)->connectTimeout(5)->acceptJson()
                ->get($baseUrl.'/transcriptions/'.$created->json('id'));
            if (! $job->successful()) {
                throw $this->vajLabsError($job);
            }
            $status = (string) $job->json('status', '');
            if ($status === 'completed') {
                return (string) $job->json('transcript.text', '');
            }
            if ($status === 'failed') {
                throw new SpeechToTextException(__('ui.speech_to_text.s5'), 503);
            }
            if (time() >= $deadline) {
                throw new SpeechToTextException(__('ui.speech_to_text.s7'), 503);
            }
            if ($interval > 0) {
                sleep($interval);
            }
        }
    }

    private function vajLabsError(Response $response): SpeechToTextException
    {
        // Only the provider error code is surfaced (charset-filtered); the
        // provider message is never echoed, so a key can never leak through it.
        $code = preg_replace('/[^a-z0-9_-]/', '', strtolower((string) $response->json('error.code', '')));
        $suffix = $code !== '' ? ' ('.$code.')' : '';

        return new SpeechToTextException(__('ui.speech_to_text.s8').$suffix.__('ui.speech_to_text.s9'), 503);
    }
}
