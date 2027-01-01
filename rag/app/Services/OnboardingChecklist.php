<?php

namespace App\Services;

use App\Models\Organization;
use Illuminate\Support\Facades\DB;

class OnboardingChecklist
{
    /** @return array<int,array{key:string,done:bool}> */
    public function steps(Organization $org): array
    {
        $bot = $org->bots()->orderBy('id')->first();
        $state = $org->onboarding_state ?? [];
        $hasKnowledge = $bot && DB::table('legal_sources')->where('bot_id', $bot->id)->exists();
        $hasCatalog = $bot && DB::table('catalog_products')->where('bot_id', $bot->id)->exists();

        return [
            ['key' => 'bot_identity', 'done' => (bool) ($bot && $bot->name)],
            ['key' => 'knowledge', 'done' => (bool) $hasKnowledge],
            ['key' => 'catalog', 'done' => (bool) $hasCatalog],
            ['key' => 'test_bot', 'done' => (bool) ($state['test_bot'] ?? false)],
            ['key' => 'handoff', 'done' => (bool) ($state['handoff'] ?? false)],
            ['key' => 'widget_install', 'done' => (bool) $org->widget_verified_at],
            ['key' => 'invite_operator', 'done' => $org->members()->count() > 1],
        ];
    }

    public function percent(Organization $org): int
    {
        $steps = $this->steps($org);

        return (int) round(collect($steps)->where('done', true)->count() / max(1, count($steps)) * 100);
    }

    public function mark(Organization $org, string $key): void
    {
        $state = $org->onboarding_state ?? [];
        $state[$key] = true;
        $org->forceFill(['onboarding_state' => $state])->save();
    }
}
