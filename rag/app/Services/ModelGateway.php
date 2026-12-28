<?php

namespace App\Services;

use App\Models\AiService;
use App\Models\AppSetting;
use App\Models\LegalSetting;
use GuzzleHttp\Psr7\Utils;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class ModelGateway
{
    /** Embedding timeout in seconds: panel setting wins, then config/.env. */
    public static function embeddingTimeout(): int
    {
        $panel = (int) (AppSetting::get('embedding_timeout_seconds') ?? 0);
        $timeout = $panel > 0 ? $panel : (int) config('legal.embedding.timeout', 60);

        return max(10, min(300, $timeout));
    }

    public function request(string $provider, string $path, array $body, bool $stream = false, ?AiService $service = null)
    {
        $config = $service?->config() ?? config("legal.providers.$provider");
        $url = rtrim((string) ($config['url'] ?? ''), '/');
        if (! preg_match('~^https://|^http://(?:localhost|127\.0\.0\.1|host\.docker\.internal)(?::\d+)?(?:/|$)~i', $url) || (! ($config['key'] ?? null) && ! in_array($provider, ['custom', 'ollama', 'openwebui'], true))) {
            throw new RuntimeException('Missing key or secure endpoint');
        }
        $isEmbedding = $path === '/embeddings';
        $timeout = $isEmbedding ? self::embeddingTimeout() : 26;
        $connectTimeout = $isEmbedding
            ? max(2, min($timeout, (int) config('legal.embedding.connect_timeout', 10)))
            : 4;
        // Embedding is a read-only computation, so retrying a network
        // failure, rate limit or provider 5xx is safe. Chat is not retried
        // here because a streamed answer may already be partly delivered.
        $attempts = $isEmbedding ? max(1, min(5, (int) config('legal.embedding.retries', 2) + 1)) : 1;
        $backoffMs = max(0, (int) config('legal.embedding.retry_backoff_ms', 1000));

        for ($attempt = 1; ; $attempt++) {
            $client = Http::withOptions(['verify' => config('legal.ca'), 'allow_redirects' => false, 'stream' => $stream, 'read_timeout' => $timeout])
                ->timeout($timeout)->connectTimeout($connectTimeout);
            if ($config['key'] ?? null) {
                $client->withToken($config['key']);
            }
            try {
                $response = $client->post($url.$path, $body);
            } catch (ConnectionException $e) {
                if ($attempt >= $attempts) {
                    throw $e;
                }
                $this->pause($backoffMs * $attempt);

                continue;
            }
            if ($attempt < $attempts && ($response->status() === 429 || $response->serverError())) {
                $this->pause($backoffMs * $attempt);

                continue;
            }

            if ($response->failed()) {
                $safe = $body;
                if (isset($safe['input'])) {
                    $inputs = is_array($safe['input']) ? $safe['input'] : [$safe['input']];
                    $safe['input'] = ['count' => count($inputs), 'lengths' => array_map(fn ($t) => mb_strlen((string) $t), $inputs)];
                }
                if (isset($safe['messages'])) {
                    $safe['messages'] = ['count' => count($safe['messages'])];
                }
                throw new RuntimeException(
                    'HTTP '.$response->status().' from provider='.$provider.' path='.$path
                    .' model='.($body['model'] ?? '-')
                    .' request='.json_encode($safe, JSON_UNESCAPED_UNICODE)
                    .' response_body='.$response->body()
                );
            }

            return $response;
        }
    }

    /**
     * Bounded-concurrency embedding requests. Embedding speed is bound by
     * provider latency, not PHP/Python CPU, so parallel batches are the
     * real lever; callers fall back to sequential embed() on any failure
     * (429/5xx/400), which keeps retry and batch-splitting behaviour.
     *
     * @param  array<int, array>  $bodies  request bodies, one per batch
     * @return array<int, \Illuminate\Http\Client\Response>
     */
    public function embeddingsPool(string $provider, array $bodies, ?AiService $service = null): array
    {
        $config = $service?->config() ?? config("legal.providers.$provider");
        $url = rtrim((string) ($config['url'] ?? ''), '/');
        if (! preg_match('~^https://|^http://(?:localhost|127\.0\.0\.1|host\.docker\.internal)(?::\d+)?(?:/|$)~i', $url) || (! ($config['key'] ?? null) && ! in_array($provider, ['custom', 'ollama', 'openwebui'], true))) {
            throw new RuntimeException('Missing key or secure endpoint');
        }
        $timeout = self::embeddingTimeout();
        $connectTimeout = max(2, min($timeout, (int) config('legal.embedding.connect_timeout', 10)));
        $responses = Http::pool(function ($pool) use ($bodies, $config, $url, $timeout, $connectTimeout) {
            foreach ($bodies as $i => $body) {
                $request = $pool->as((string) $i)
                    ->withOptions(['verify' => config('legal.ca'), 'allow_redirects' => false, 'read_timeout' => $timeout])
                    ->timeout($timeout)->connectTimeout($connectTimeout);
                if ($config['key'] ?? null) {
                    $request->withToken($config['key']);
                }
                $request->post($url.'/embeddings', $body);
            }
        });
        $out = [];
        foreach ($bodies as $i => $body) {
            $response = $responses[(string) $i] ?? null;
            if (! $response instanceof \Illuminate\Http\Client\Response || $response->failed()) {
                $status = $response instanceof \Illuminate\Http\Client\Response ? $response->status() : 0;
                throw new RuntimeException('HTTP '.$status.' from provider='.$provider.' path=/embeddings model='.($body['model'] ?? '-'));
            }
            $out[$i] = $response;
        }

        return $out;
    }

    private function pause(int $milliseconds): void
    {
        if ($milliseconds > 0) {
            usleep($milliseconds * 1000);
        }
    }

    public function chat(LegalSetting $bot, string $question, array $refs, string $user, callable $emit): string
    {
        $dify = $bot->provider === 'dify';
        $stream = (bool) $bot->stream;
        $custom = trim((string) $bot->instructions);
        $system = ($bot->dadras ? __('ui.model_gateway.s1') : __('ui.model_gateway.general')).($custom !== '' ? "\n".$custom : '');
        $messages = [['role' => 'system', 'content' => $system]];
        if ($refs) {
            $messages[] = ['role' => 'system', 'content' => __('ui.model_gateway.s2')];
            $question = json_encode(['question' => $question, 'sources' => array_combine(range(1, count($refs)), $refs)], JSON_UNESCAPED_UNICODE);
        }
        $messages[] = ['role' => 'user', 'content' => $question];
        $payload = $dify ? ['query' => $system."\n\n".$question, 'inputs' => (object) ['custom_instruction' => $custom], 'user' => $user, 'response_mode' => $stream ? 'streaming' : 'blocking'] : ['model' => $bot->model ?: config('legal.webui_model'), 'messages' => $messages, 'stream' => $stream] + ($stream ? ['stream_options' => ['include_usage' => true]] : []);
        if (! $dify && $bot->temperature !== null) {
            $payload['temperature'] = (float) $bot->temperature;
        }
        $response = $this->request($bot->provider, $dify ? '/chat-messages' : '/chat/completions', $payload, $stream, $bot->chatService);
        if (! $stream || str_contains($response->header('Content-Type'), 'application/json')) {
            $this->recordUsage($bot, $response->json('usage') ?? $response->json('metadata.usage') ?? [], $user);

            $answer = (string) $response->json($dify ? 'answer' : 'choices.0.message.content');
            // Provider gave no stream: emit word by word so the widget
            // still types the answer gradually like a chat stream.
            foreach (preg_split('/(?<=\s)/u', $answer) ?: [] as $word) {
                if ($word !== '') {
                    $emit($word);
                }
            }

            return $answer;
        }
        $body = $response->toPsrResponse()->getBody();
        $answer = '';
        $buffer = '';
        $last = 0;
        $finished = false;
        $streamUsage = [];
        $start = microtime(true);
        while (! $body->eof()) {
            if (microtime(true) - $start > 30 || strlen($answer) > 24000) {
                throw new RuntimeException('Stream limit');
            }
            $line = trim(Utils::readLine($body, 65536));
            if (! str_starts_with($line, 'data:')) {
                continue;
            }
            $raw = trim(substr($line, 5));
            if ($raw === '[DONE]') {
                $finished = true;
                break;
            }
            $part = json_decode($raw, true, flags: JSON_THROW_ON_ERROR);
            if (isset($part['error']) || ($part['event'] ?? null) === 'error') {
                throw new RuntimeException('Stream error');
            }
            if (isset($part['usage']) && is_array($part['usage'])) {
                $streamUsage = $part['usage'];
            }
            if (isset($part['metadata']['usage']) && is_array($part['metadata']['usage'])) {
                $streamUsage = $part['metadata']['usage'];
            }
            if ($dify && ($part['event'] ?? '') === 'message_end') {
                $finished = true;
                break;
            }
            if (! $dify && isset($part['choices'][0]['finish_reason'])) {
                $finished = true;
            }
            $delta = $dify ? ($part['answer'] ?? '') : ($part['choices'][0]['delta']['content'] ?? '');
            $answer .= $delta;
            $buffer .= $delta;
            if ($buffer !== '' && microtime(true) - $last > 0.12) {
                $emit($buffer);
                $last = microtime(true);
                $buffer = '';
            }
        }
        if (! $finished) {
            throw new RuntimeException('Incomplete stream');
        }
        if ($buffer !== '') {
            $emit($buffer);
        }
        $this->recordUsage($bot, $streamUsage, $user);

        return $answer;
    }

    /** Record provider-reported token usage; never break answering. */
    private function recordUsage(LegalSetting $bot, array $usage, string $user): void
    {
        if (! $usage) {
            return;
        }
        $input = (int) ($usage['prompt_tokens'] ?? $usage['input_tokens'] ?? 0);
        $output = (int) ($usage['completion_tokens'] ?? $usage['output_tokens'] ?? 0);
        if (! $input && ! $output && isset($usage['total_tokens'])) {
            $input = (int) $usage['total_tokens'];
        }
        $price = config('legal.prices.'.$bot->provider, []);
        $cost = ($input * ($price['input'] ?? 0) + $output * ($price['output'] ?? 0)) / 1000;
        try {
            app(UsageRecorder::class)->record($bot, 'web', $bot->provider, $bot->model,
                $input, $output, 0, (float) $cost, ['total_tokens' => (int) ($usage['total_tokens'] ?? $input + $output)],
                preg_match('/^[0-9a-f-]{36}$/i', $user) ? $user : null);
        } catch (\Throwable) {
        }
    }
}
