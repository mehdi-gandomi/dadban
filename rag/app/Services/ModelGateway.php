<?php

namespace App\Services;

use App\Models\AiService;
use App\Models\AppSetting;
use App\Models\LegalSetting;
use GuzzleHttp\Psr7\Utils;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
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
        $url = rtrim((string) HostUrl::resolve($config['url'] ?? ''), '/');
        if (! HostUrl::isAllowedProviderUrl($url) || (! ($config['key'] ?? null) && ! in_array($provider, ['custom', 'ollama', 'openwebui'], true))) {
            throw new RuntimeException('Missing key or secure endpoint');
        }
        $isEmbedding = $path === '/embeddings';
        $timeout = $isEmbedding ? self::embeddingTimeout() : 45;
        $connectTimeout = $isEmbedding
            ? max(2, min($timeout, (int) config('legal.embedding.connect_timeout', 10)))
            : 8;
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
     * @return array<int, Response>
     */
    public function embeddingsPool(string $provider, array $bodies, ?AiService $service = null): array
    {
        $config = $service?->config() ?? config("legal.providers.$provider");
        $url = rtrim((string) HostUrl::resolve($config['url'] ?? ''), '/');
        if (! HostUrl::isAllowedProviderUrl($url) || (! ($config['key'] ?? null) && ! in_array($provider, ['custom', 'ollama', 'openwebui'], true))) {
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
            if (! $response instanceof Response || $response->failed()) {
                $status = $response instanceof Response ? $response->status() : 0;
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
        return $this->chatWithSources($bot, $question, $refs, $user, $emit)['body'];
    }

    /**
     * Chat plus provider-returned citations (Open WebUI `sources`), mapped
     * to dadban's ref shape so widget/playground show them like local refs.
     *
     * @return array{body: string, refs: array<int, array{title: string, text: string, url: ?string, source: string}>}
     */
    public function chatWithSources(LegalSetting $bot, string $question, array $refs, string $user, callable $emit): array
    {
        $dify = $bot->provider === 'dify';
        $openWebUi = ! $dify && ($bot->provider === 'openwebui' || $bot->chatService?->type === 'openwebui');
        $stream = (bool) $bot->stream;
        $custom = trim((string) $bot->instructions);
        $system = ($bot->dadras ? __('ui.model_gateway.s1') : __('ui.model_gateway.general'))
            .($openWebUi && ! $refs ? "\n".__('ui.model_gateway.openwebui_grounding') : '')
            .($custom !== '' ? "\n".$custom : '');
        if ($bot->business_name || $bot->support_phone) {
            $system .= "\nنام کسب‌وکار: ".($bot->business_name ?: '-').'؛ شمارهٔ پشتیبانی/تعمیرکار برای ارجاع: '.($bot->support_phone ?: '-');
        }
        if (collect($refs)->contains(fn ($ref) => ! empty($ref['media']))) {
            $system .= "\n".__('media.safety');
            $system .= "\n".__('media.answer_style');
        }
        $messages = [['role' => 'system', 'content' => $system]];
        if ($refs) {
            $messages[] = ['role' => 'system', 'content' => __('ui.model_gateway.s2')];
            $question = json_encode(['question' => $question, 'sources' => array_combine(range(1, count($refs)), array_map(fn ($ref) => array_diff_key($ref, ['media' => true]) + (isset($ref['media']['start']) ? ['video_start_seconds' => $ref['media']['start']] : []), $refs))], JSON_UNESCAPED_UNICODE);
        }
        $messages[] = ['role' => 'user', 'content' => $question];
        $payload = $dify ? ['query' => $system."\n\n".$question, 'inputs' => (object) ['custom_instruction' => $custom], 'user' => $user, 'response_mode' => $stream ? 'streaming' : 'blocking'] : ['model' => $bot->model ?: config('legal.webui_model'), 'messages' => $messages, 'stream' => $stream] + ($stream ? ['stream_options' => ['include_usage' => true]] : []);
        if (! $dify && $bot->temperature !== null) {
            $payload['temperature'] = (float) $bot->temperature;
        }
        if ($openWebUi && ! $refs) {
            // A plain /api/chat/completions call does NOT search the
            // knowledge attached to a workspace model: native function
            // calling only offers knowledge tools to web-UI sessions.
            // Official Open WebUI docs: either list the collection in
            // `files` (searched either way), or send legacy function
            // calling and Open WebUI searches the model's own knowledge
            // before answering. Prefer the explicit collection when the
            // panel service has one selected; otherwise legacy mode keeps
            // dadban2-style model-attached knowledge working with no
            // extra configuration.
            $collectionId = trim((string) ($bot->chatService?->config()['knowledge_collection_id']
                ?? config('legal.providers.openwebui.knowledge_collection_id') ?? ''));
            if ($collectionId !== '') {
                $payload['files'] = [['type' => 'collection', 'id' => $collectionId]];
            } else {
                $payload['params'] = ['function_calling' => 'legacy'];
            }
        }
        $response = $this->request($bot->provider, $dify ? '/chat-messages' : '/chat/completions', $payload, $stream, app(ProviderResolver::class)->resolve($bot, 'chat', $bot->provider));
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

            return ['body' => $answer, 'refs' => $openWebUi ? self::openWebUiRefs($response->json('sources')) : []];
        }
        $body = $response->toPsrResponse()->getBody();
        $answer = '';
        $buffer = '';
        $last = 0;
        $finished = false;
        $streamUsage = [];
        $streamSources = [];
        $start = microtime(true);
        while (! $body->eof()) {
            if (microtime(true) - $start > 60 || strlen($answer) > 24000) {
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
            // Open WebUI streaming sends citations first, as an event
            // with only `sources` and no choices; keep them, don't emit.
            if (isset($part['sources']) && is_array($part['sources'])) {
                $streamSources = $part['sources'];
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

        return ['body' => $answer, 'refs' => $openWebUi ? self::openWebUiRefs($streamSources) : []];
    }

    /**
     * Map Open WebUI `sources` (source + document chunks + per-chunk
     * metadata) to dadban refs. Unknown shapes are skipped, never fatal.
     *
     * @return array<int, array{title: string, text: string, url: ?string, source: string}>
     */
    public static function openWebUiRefs(mixed $sources): array
    {
        if (! is_array($sources)) {
            return [];
        }
        $refs = [];
        foreach ($sources as $entry) {
            if (! is_array($entry)) {
                continue;
            }
            $source = is_array($entry['source'] ?? null) ? $entry['source'] : [];
            $documents = is_array($entry['document'] ?? null) ? $entry['document'] : [];
            $metadatas = is_array($entry['metadata'] ?? null) ? $entry['metadata'] : [];
            foreach ($documents as $i => $document) {
                $text = trim((string) $document);
                if ($text === '') {
                    continue;
                }
                $meta = is_array($metadatas[$i] ?? null) ? $metadatas[$i] : [];
                $title = trim((string) ($meta['name'] ?? $meta['file_name'] ?? $source['name'] ?? $meta['source'] ?? $source['id'] ?? 'Open WebUI'));
                $url = $meta['source'] ?? $source['url'] ?? null;
                $refs[] = [
                    'title' => $title !== '' ? $title : 'Open WebUI',
                    'text' => mb_strimwidth($text, 0, 2000, '…'),
                    'url' => is_string($url) && str_starts_with($url, 'http') ? $url : null,
                    'source' => 'Open WebUI',
                ];
                if (count($refs) >= 6) {
                    return $refs;
                }
            }
        }

        return $refs;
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
                $input, $output, 0, (float) $cost, ['total_tokens' => (int) ($usage['total_tokens'] ?? $input + $output), 'key_owner' => app(ProviderResolver::class)->keyOwner($bot, 'chat', $bot->provider)],
                preg_match('/^[0-9a-f-]{36}$/i', $user) ? $user : null);
        } catch (\Throwable) {
        }
    }
}
