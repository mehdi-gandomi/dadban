<?php

namespace App\Services;

use App\Jobs\IndexSource;
use App\Models\LegalSetting;
use App\Models\LegalSource;

class BotWizardService
{
    /** @param array<string, string> $vars */
    public function buildInstructions(array $vars): string
    {
        return __('ui.muchat.prompt_template', [
            'org' => $vars['org'] ?: $vars['name'],
            'tone' => $vars['tone'] ?: 'رسمی و دوستانه',
            'industry' => $vars['industry'] ?: 'عمومی',
            'audience' => $vars['audience'] ?: 'مشتریان',
            'desc' => $vars['org_desc'] ?: '—',
        ]);
    }

    /** @param array<string, string> $vars */
    public function create(array $vars, ?string $websiteUrl): LegalSetting
    {
        $bot = LegalSetting::create([
            'organization_id' => auth()->user()?->ensureOrganization()->id,
            'name' => $vars['name'],
            'color' => $vars['color'] ?: '#145DEE',
            'instructions' => $this->buildInstructions($vars),
            'enabled' => true,
        ]);
        if ($websiteUrl) {
            try {
                $page = app(KnowledgeSync::class)->fetchPage($websiteUrl);
                $source = LegalSource::create([
                    'bot_id' => $bot->id, 'title' => $page['title'], 'body' => $page['body'],
                    'url' => $websiteUrl, 'active' => true, 'source_type' => 'web', 'auto_sync' => true,
                    'content_hash' => hash('sha256', $page['body']), 'synced_at' => now(),
                ]);
                IndexSource::schedule($source);
            } catch (\Throwable $e) {
                app(ErrorRecorder::class)->record('knowledge', $e, $bot->id, null, ['message' => __('ui.muchat.wizard')]);
            }
        }

        return $bot;
    }

    public function domainChangedWarning(LegalSetting $bot, string $newSourceTitle): ?string
    {
        $instructions = (string) $bot->instructions;
        if ($instructions === '' || str_contains($instructions, $newSourceTitle)) {
            return null;
        }

        return __('ui.muchat.wizard_domain_warn');
    }
}
