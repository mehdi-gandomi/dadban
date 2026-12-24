<?php
use App\Models\Consultation;
use App\Models\LegalSetting;
use App\Services\AnalyticsService;
use App\Services\UsageRecorder;
use Illuminate\Foundation\Testing\RefreshDatabase;
uses(RefreshDatabase::class);

test('analytics report covers resolution, handoff, csat, cost and gaps', function () {
    $bot = LegalSetting::find(1);
    $auto = Consultation::create(['owner' => 'a', 'bot_id' => 1, 'title' => 'مرجوعی', 'state' => 'bot',
        'status' => 'resolved', 'csat' => 5]);
    $auto->messages()->create(['role' => 'bot', 'body' => 'پاسخ بدون منبع', 'refs' => []]);
    Consultation::create(['owner' => 'b', 'bot_id' => 1, 'title' => 'سفارش', 'state' => 'waiting',
        'handoff_reason' => 'درخواست مشتری']);
    app(UsageRecorder::class)->record($bot, 'web', 'avalai', 'm', 10, 10, 0, 2.0);
    $report = app(AnalyticsService::class)->report($bot->organization_id, 7);
    expect($report['total_conversations'])->toBe(2)
        ->and($report['auto_resolution_rate'])->toBe(0.5)
        ->and($report['handoff_reasons']['درخواست مشتری'])->toBe(1)
        ->and($report['csat_average'])->toBe(5.0)
        ->and($report['cost_per_resolution'])->toBe(2.0)
        ->and($report['knowledge_gaps'][0]['topic'])->toBe('مرجوعی');
    expect(app(AnalyticsService::class)->autoTags('وضعیت سفارش و مرجوعی'))->toContain('سفارش');
    expect(str_contains(app(AnalyticsService::class)->weeklyReportText($bot->organization_id), 'گزارش هفتگی'))->toBeTrue();
});
