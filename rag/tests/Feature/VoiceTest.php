<?php
use App\Models\LegalSource;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
uses(RefreshDatabase::class);

test('voice answer is grounded and handoff lands in inbox with summary', function () {
    config(['legal.voice_key' => 'voice-secret']);
    LegalSource::create(['bot_id' => 1, 'title' => 'مرجوعی', 'url' => 'https://example.org',
        'body' => 'شرایط مرجوعی کالا تا هفت روز است.', 'active' => true]);
    $this->withToken('wrong')->postJson('/api/voice/1/answer', ['question' => 'شرایط مرجوعی'])->assertForbidden();
    $this->withToken('voice-secret')->postJson('/api/voice/1/answer', ['question' => 'شرایط مرجوعی کالا'])
        ->assertOk()->assertJsonPath('handoff', false);
    $this->withToken('voice-secret')->postJson('/api/voice/1/handoff', [
        'call_id' => 'call-1', 'reason' => 'درخواست مشتری',
        'transcript' => [['question' => 'سفارشم کجاست؟', 'answer' => 'بررسی می‌کنم']],
    ])->assertOk();
    $chat = DB::table('consultations')->where('channel', 'voice')->first();
    expect($chat)->not->toBeNull()->and(str_contains($chat->summary, 'علت ارجاع'))->toBeTrue();
});
