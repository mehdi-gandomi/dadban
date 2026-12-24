<?php
namespace App\Services;
use App\Models\LegalSetting;
use Illuminate\Support\Facades\DB;

class Evaluator
{
    public function __construct(private LegalAnswer $engine) {}

    /** Run cases.csv against local knowledge; report sourced answers and safe handoffs. */
    public function run(LegalSetting $bot, ?string $path = null): array
    {
        $path ??= collect([base_path('../docs/cases.csv'), base_path('docs/cases.csv'), storage_path('app/cases.csv')])
            ->first(fn ($p) => is_file($p));
        if (! $path) {
            throw new \RuntimeException('cases.csv not found');
        }
        $rows = array_map('str_getcsv', file($path));
        $header = array_shift($rows);
        $total = $sourced = $handoff = 0;
        $details = [];
        foreach ($rows as $row) {
            if (count($row) < 4 || ! trim($row[3] ?? '')) {
                continue;
            }
            $case = array_combine($header, array_slice(array_pad($row, count($header), ''), 0, count($header)));
            $result = $this->engine->answer($case['input'], false, $bot);
            $total++;
            $hasSource = ! empty($result['refs']);
            $safe = ! $hasSource && str_contains($result['body'], 'پشتیبان');
            $sourced += $hasSource ? 1 : 0;
            $handoff += $safe ? 1 : 0;
            $details[] = ['id' => $case['id'], 'sourced' => $hasSource, 'safe_handoff' => $safe];
        }
        $cost = (float) DB::table('usage_events')->where('created_at', '>=', now()->startOfDay())->sum('cost');
        $run = ['total' => $total, 'answered_with_source' => $sourced, 'correct_handoff' => $handoff, 'cost' => $cost, 'details' => $details];
        DB::table('evaluation_runs')->insert([
            'total' => $total, 'answered_with_source' => $sourced, 'correct_handoff' => $handoff,
            'cost' => $cost, 'details' => json_encode($details, JSON_UNESCAPED_UNICODE),
            'created_at' => now(), 'updated_at' => now(),
        ]);

        return $run;
    }
}
