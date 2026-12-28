<?php

namespace App\Services;

use App\Models\LegalSetting;
use Throwable;

class LegalAnswer
{
    public function __construct(private LawSearch $search, private VectorSearch $vectors, private ModelGateway $gateway) {}

    /** Greeting/about questions must not trigger source retrieval or tools. */
    public function intent(string $q): ?string
    {
        $text = trim(preg_replace('/[^\p{L}\p{N} ]+/u', ' ', PersianText::normalize($q)));
        $text = trim(preg_replace('/\s+/u', ' ', $text));
        if (in_array($text, ['سلام', 'سلام علیکم', 'درود', 'وقت بخیر', 'صبح بخیر', 'عصر بخیر', 'شب بخیر', 'خسته نباشید', 'سلام چطوری', 'سلام خوبی', 'چطوری', 'خوبی'], true)) {
            return 'greeting';
        }
        foreach ([__('ui.legal_answer.s1'), __('ui.legal_answer.s2'), __('ui.legal_answer.s3'), __('ui.legal_answer.s4'), __('ui.legal_answer.s5'), __('ui.legal_answer.s6'), __('ui.legal_answer.s7'), __('ui.legal_answer.s8'), __('ui.legal_answer.s9'), __('ui.legal_answer.s10'), __('ui.legal_answer.s11'), __('ui.legal_answer.s12'), __('ui.legal_answer.s13'), __('ui.legal_answer.s14')] as $phrase) {
            if (str_contains($text, $phrase)) {
                return 'about';
            }
        }

        return null;
    }

    public function answer(string $q, bool $external, LegalSetting $settings, ?callable $emit = null, string $user = 'visitor'): array
    {
        $emit ??= static function (string $delta) {};
        $intent = $this->intent($q);
        if ($intent === 'greeting') {
            $body = __('ui.legal_answer.s15').$settings->name.__('ui.legal_answer.s16');
            foreach (preg_split('/(?<=\s)/u', $body) as $word) {
                $emit($word);
            }

            return ['body' => $body, 'refs' => []];
        }
        if ($intent === 'about') {
            return ['body' => __('ui.legal_answer.s17').$settings->name.__('ui.legal_answer.s18'), 'refs' => []];
        }
        if ($external && $settings->organization?->capExceeded()) {
            $external = false;
        }
        if ($external && in_array($settings->provider, ['openwebui', 'dify'], true)) {
            try {
                $body = $this->gateway->chat($settings, $q, [], $user, $emit);
                if (trim($body) !== '') {
                    return ['body' => $body, 'refs' => []];
                }
            } catch (Throwable $e) {
                app(ErrorRecorder::class)->record('llm', $e, $settings->id);
            }

            return ['body' => __('ui.legal_answer.s19'), 'refs' => []];
        }
        $refs = $this->search->local($q, $settings->id);
        $warning = '';
        if ($external && $settings->embedding_model) {
            try {
                $semantic = $this->vectors->find($settings, $q);
                $refs = collect([$refs[0] ?? null, ...$semantic, ...array_slice($refs, 1)])->filter()->unique('text')->take(4)->values()->all();
            } catch (Throwable $e) {
                app(ErrorRecorder::class)->record('embedding', $e, $settings->id);
                $warning = __('ui.legal_answer.s20').$settings->embedding_provider.' / '.$settings->embedding_model.__('ui.legal_answer.s21');
            }
        }
        if ($external && $settings->dadras) {
            try {
                $refs = array_slice(array_merge($refs, $this->search->dadras($q)), 0, 6);
                try {
                    app(UsageRecorder::class)->record($settings, 'mcp', 'dadras', 'search_iranian_law');
                } catch (Throwable) {
                }
            } catch (Throwable $e) {
                app(ErrorRecorder::class)->record('mcp', $e, $settings->id);
                $warning = __('ui.legal_answer.s22');
            }
        }
        $refs = array_values(array_filter($refs, fn (array $ref) => $this->search->matchesIdentifiers($q, ($ref['title'] ?? '').' '.($ref['text'] ?? ''))));
        if (! $refs) {
            return ['body' => $warning.__('ui.legal_answer.s23'), 'refs' => []];
        }
        $p = $settings->chatService?->config() ?? config('legal.providers.'.$settings->provider);
        if ($external && $settings->model && $p && $p['url'] && ($p['key'] || in_array($settings->provider, ['custom', 'ollama'], true))) {
            try {
                $answer = $this->gateway->chat($settings, $q, $refs, $user, $emit);
                if (is_string($answer) && preg_match_all('/\[(\d+)\]/', $answer, $ids) && min($ids[1]) >= 1 && max($ids[1]) <= count($refs)) {
                    return ['body' => $warning.$answer, 'refs' => $refs];
                }
            } catch (Throwable $e) {
                app(ErrorRecorder::class)->record('llm', $e, $settings->id);
            }
            $warning .= __('ui.legal_answer.s24');
        }

        $body = $warning.__('ui.legal_answer.s25').$refs[0]['title'].'» [1]: '.$refs[0]['text'];
        foreach (preg_split('/(?<=\s)/u', $body) as $word) {
            $emit($word);
        }

        return ['body' => $body, 'refs' => $refs];
    }
}
