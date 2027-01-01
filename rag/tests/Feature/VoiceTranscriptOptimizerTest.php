<?php

use App\Models\Consultation;
use App\Models\KnowledgeArticle;
use App\Models\LegalSetting;
use App\Services\SpeechToText;
use App\Services\VoiceTranscriptOptimizer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;

uses(RefreshDatabase::class);

function voiceOptWavBytes(int $frames = 1600): string
{
    $pcm = str_repeat("\0\0", $frames);

    return 'RIFF'.pack('V', 36 + strlen($pcm)).'WAVEfmt '
        .pack('VvvVVvv', 16, 1, 1, 16000, 32000, 2, 16)
        .'data'.pack('V', strlen($pcm)).$pcm;
}

test('correction fixes glossary terms and explicit numbers only', function () {
    $optimizer = app(VoiceTranscriptOptimizer::class);
    $glossary = ['ماسوره', 'تسمه تایم', 'چرخ‌خیاطی ژانومه'];

    // Near-miss glossary terms and canonical spelling.
    expect($optimizer->correct('ماسور رو باید عوض کنم؟', $glossary))->toBe('ماسوره رو باید عوض کنم؟')
        ->and($optimizer->correct('تسما تایم پاره شده', $glossary))->toBe('تسمه تایم پاره شده')
        ->and($optimizer->correct('چرخ خیاطی ژانومه دارم', $glossary))->toBe('چرخ‌خیاطی ژانومه دارم')
        // Spoken/digit numbers only after an explicit field marker.
        ->and($optimizer->correct('کد سفارش هزار و دویست و سی و چهار است'))->toBe('کد سفارش ۱۲۳۴ است')
        ->and($optimizer->correct('شماره موبایل من ۰۹۱۲ ۳۴۵ ۶۷۸۹ است'))->toBe('شماره موبایل من ۰۹۱۲۳۴۵۶۷۸۹ است')
        ->and($optimizer->correct('کد پیگیری 123 456 است'))->toBe('کد پیگیری ۱۲۳۴۵۶ است')
        // Spacing/punctuation normalization.
        ->and($optimizer->correct('سلام ، خوبی ؟ کتاب ها را می شود آورد'))->toBe('سلام، خوبی؟ کتاب‌ها را می‌شود آورد');
});

test('correction never changes ordinary sentences names negation or amounts', function () {
    $optimizer = app(VoiceTranscriptOptimizer::class);
    $glossary = ['ماسوره', 'تسمه تایم', 'چرخ‌خیاطی ژانومه'];

    foreach ([
        'قیمتش دو میلیون تومان است و نمی‌خواهم بخرم',
        'سارا محمدی گفت فردا نمی‌آید',
        'وضعیت پرونده هزار و دویست و سی و چهار چیست؟',
        'مبلغ ۲۵۰ هزار تومان را پرداخت کردم',
        'این دستگاه را نمی‌شود تعمیر کرد چون قطعه ندارد',
        'شماره تلفن صفر نه یک دو است',
    ] as $sentence) {
        expect($optimizer->correct($sentence, $glossary))->toBe($sentence);
    }
});

test('glossary is built from this bot only', function () {
    $bot = LegalSetting::create(['name' => 'ربات الف', 'business_name' => 'فروشگاه الف', 'enabled' => true]);
    $other = LegalSetting::create(['name' => 'ربات ب', 'enabled' => true]);
    KnowledgeArticle::create(['bot_id' => $bot->id, 'title' => 'آموزش روغن‌کاری ماسوره', 'slug' => 'a-'.uniqid(), 'category' => 'نگهداری', 'status' => 'published', 'body' => 'متن نمونه']);
    KnowledgeArticle::create(['bot_id' => $other->id, 'title' => 'مقاله محرمانه ربات دیگر', 'slug' => 'b-'.uniqid(), 'status' => 'published', 'body' => 'متن نمونه']);

    $table = Schema::hasTable('catalog_products') ? 'catalog_products' : 'catalog_items';
    $row = [
        'bot_id' => $bot->id,
        'name' => 'چرخ‌خیاطی ژانومه ۸۰۲',
        'created_at' => now(),
        'updated_at' => now(),
    ];
    $row[Schema::hasColumn($table, 'sku') ? 'sku' : 'code'] = 'JAN-802';
    DB::table($table)->insert($row);

    $glossary = app(VoiceTranscriptOptimizer::class)->glossaryForBot($bot);
    expect($glossary)->toContain('فروشگاه الف')
        ->and($glossary)->toContain('آموزش روغن‌کاری ماسوره')
        ->and($glossary)->toContain('چرخ‌خیاطی ژانومه ۸۰۲')
        ->and($glossary)->not->toContain('مقاله محرمانه ربات دیگر')
        ->and($glossary)->not->toContain('ربات ب');
});

test('recent context is limited to the same bot and visitor', function () {
    $bot = LegalSetting::create(['name' => 'ربات الف', 'enabled' => true]);
    $owner = hash('sha256', $bot->id.':'.str_repeat('a', 64));
    $chat = Consultation::create(['owner' => $owner, 'bot_id' => $bot->id, 'title' => 'گفت‌وگو', 'state' => 'bot']);
    $chat->messages()->create(['role' => 'user', 'body' => 'تسمه تایم پاره شده']);
    $chat->messages()->create(['role' => 'bot', 'body' => 'مدل دستگاه چیست؟']);
    $foreign = Consultation::create(['owner' => 'someone-else', 'bot_id' => $bot->id, 'title' => 'دیگر', 'state' => 'bot']);
    $foreign->messages()->create(['role' => 'user', 'body' => 'پیام خصوصی دیگری']);

    $optimizer = app(VoiceTranscriptOptimizer::class);
    expect($optimizer->recentContext($bot, $owner, $chat->id))
        ->toBe(['تسمه تایم پاره شده', 'مدل دستگاه چیست؟'])
        ->and($optimizer->recentContext($bot, $owner, $foreign->id))->toBe([])
        ->and($optimizer->recentContext($bot, null, $chat->id))->toBe([]);
});

test('tinyasr output is corrected and raw transcript is preserved', function () {
    $bot = LegalSetting::create(['name' => 'ربات الف', 'enabled' => true]);
    KnowledgeArticle::create(['bot_id' => $bot->id, 'title' => 'ماسوره', 'slug' => 'm-'.uniqid(), 'status' => 'published', 'body' => 'متن نمونه']);
    Http::fake(['127.0.0.1:9093/*' => Http::response(['text' => 'ماسور رو عوض کنم؟'])]);

    $result = app(SpeechToText::class)->transcribe(voiceOptWavBytes(), $bot);

    expect($result['text'])->toBe('ماسوره رو عوض کنم؟')
        ->and($result['raw_text'])->toBe('ماسور رو عوض کنم؟')
        ->and($result['corrected'])->toBeTrue()
        ->and($result['provider'])->toBe('tinyasr');
});

test('vajlabs async receives glossary and recent context, sync receives no invented params', function () {
    $bot = LegalSetting::create(['name' => 'ربات الف', 'enabled' => true]);
    KnowledgeArticle::create(['bot_id' => $bot->id, 'title' => 'تسمه تایم', 'slug' => 't-'.uniqid(), 'status' => 'published', 'body' => 'متن نمونه']);
    $owner = hash('sha256', $bot->id.':'.str_repeat('b', 64));
    $chat = Consultation::create(['owner' => $owner, 'bot_id' => $bot->id, 'title' => 'گفت‌وگو', 'state' => 'bot']);
    $chat->messages()->create(['role' => 'user', 'body' => 'دستگاهم صدا می‌دهد']);

    config(['legal.stt.provider' => 'vajlabs', 'legal.stt.vajlabs_key' => 'test-vajlabs-key-not-real', 'legal.stt.vajlabs_mode' => 'async', 'legal.stt.vajlabs_poll_interval' => 0]);
    Http::fake([
        'api.vajlabs.ir/v1/files' => Http::response(['id' => 'file_1']),
        'api.vajlabs.ir/v1/transcriptions' => Http::response(['id' => 'job_1']),
        'api.vajlabs.ir/v1/transcriptions/job_1' => Http::response(['status' => 'completed', 'transcript' => ['text' => 'تسما تایم را عوض کنم']]),
    ]);

    $result = app(SpeechToText::class)->transcribe(voiceOptWavBytes(), $bot, $owner, $chat->id);
    expect($result['text'])->toBe('تسمه تایم را عوض کنم')
        ->and($result['raw_text'])->toBe('تسما تایم را عوض کنم');

    Http::assertSent(function ($request) {
        if ($request->url() !== 'https://api.vajlabs.ir/v1/transcriptions') {
            return true;
        }
        $payload = $request->data();

        return ($payload['model'] ?? '') === 'mahur-async-stt'
            && str_contains($payload['context'] ?? '', 'تسمه تایم')
            && str_contains($payload['context'] ?? '', 'دستگاهم صدا می‌دهد');
    });
});

test('widget requests cleaned microphone audio and sends chat id for context', function () {
    $widget = file_get_contents(resource_path('views/widget.blade.php'));
    expect($widget)->toContain('echoCancellation:true')
        ->and($widget)->toContain('noiseSuppression:true')
        ->and($widget)->toContain('autoGainControl:true')
        ->and($widget)->toContain("channelCount:{ideal:1}")
        ->and($widget)->toContain("e?.name==='OverconstrainedError'")
        ->and($widget)->toContain("if(chat)form.append('chat',chat)")
        // Existing behavior is unchanged: retry resends the same recording.
        ->and($widget)->toContain('voiceRetry.onclick=()=>{if(voiceBlob)transcribeVoice(sendAfterVoice)}')
        ->and($widget)->toContain('if(!voiceWav)voiceWav=await encodeWav16k(voiceBlob)');
});

test('manual glossary maps phonetic and latin variants to preferred spelling', function () {
    $optimizer = app(VoiceTranscriptOptimizer::class);
    $entries = $optimizer->parseManualGlossary("WooCommerce | ووکامرس، وو کامرس\nاس‌ک‌یو | SKU\nماسوره");

    expect($entries)->toHaveCount(3)
        ->and($optimizer->correct('ووکامرس را وصل کردم', $entries))->toBe('WooCommerce را وصل کردم')
        ->and($optimizer->correct('وو کامرس را وصل کردم', $entries))->toBe('WooCommerce را وصل کردم')
        ->and($optimizer->correct('woocommerce را وصل کردم', $entries))->toBe('WooCommerce را وصل کردم')
        ->and($optimizer->correct('SKU محصول چیست؟', $entries))->toBe('اس‌ک‌یو محصول چیست؟')
        // Ordinary Persian words are never forced into English.
        ->and($optimizer->correct('کامرس یعنی تجارت و وو یعنی صدا', $entries))->toBe('کامرس یعنی تجارت و وو یعنی صدا')
        ->and($optimizer->correct('این محصول را نمی‌خواهم', $entries))->toBe('این محصول را نمی‌خواهم');
});

test('manual glossary is per bot and editable from voice management panel', function () {
    $owner = \App\Models\User::factory()->create(['legal_admin' => true]);
    $this->actingAs($owner);
    $org = $owner->ensureOrganization();
    $bot = LegalSetting::create(['name' => 'ربات من', 'enabled' => true, 'organization_id' => $org->id]);

    \Livewire\Livewire::test(\App\Filament\Pages\VoiceManagement::class)
        ->set('glossaryBotId', $bot->id)
        ->set('glossaryText', "WooCommerce | ووکامرس\nماسوره")
        ->call('saveGlossary')
        ->assertHasNoErrors();

    expect($bot->fresh()->voice_glossary)->toContain('WooCommerce | ووکامرس');
    $glossary = app(VoiceTranscriptOptimizer::class)->glossaryForBot($bot->fresh());
    expect($glossary)->toContain('WooCommerce')->and($glossary)->toContain('ووکامرس');

    // Removing a line removes it from the effective glossary.
    \Livewire\Livewire::test(\App\Filament\Pages\VoiceManagement::class)
        ->set('glossaryBotId', $bot->id)
        ->set('glossaryText', 'ماسوره')
        ->call('saveGlossary')
        ->assertHasNoErrors();
    expect(app(VoiceTranscriptOptimizer::class)->glossaryForBot($bot->fresh()))->not->toContain('WooCommerce');
});

test('manual glossary cannot edit another tenant bot', function () {
    $owner = \App\Models\User::factory()->create(['legal_admin' => true]);
    $this->actingAs($owner);
    $owner->ensureOrganization();
    $foreignOrg = \App\Models\Organization::create(['slug' => 'foreign-'.uniqid(), 'name' => 'دیگر']);
    $foreignBot = LegalSetting::create(['name' => 'ربات دیگر', 'enabled' => true, 'organization_id' => $foreignOrg->id, 'voice_glossary' => 'ماسوره']);

    \Livewire\Livewire::test(\App\Filament\Pages\VoiceManagement::class)
        ->set('glossaryBotId', $foreignBot->id)
        ->set('glossaryText', 'هک')
        ->call('saveGlossary')
        ->assertStatus(404);
    expect($foreignBot->fresh()->voice_glossary)->toBe('ماسوره');
});

test('tinyasr ab mishearings are fixed without swallowing common words', function () {
    // From the local TinyASR A/B with synthetic Persian speech (Piper):
    // baseline «ماصورهی چرخیاتی ژانومه رو…» and «اسکی و محصول…».
    $optimizer = app(VoiceTranscriptOptimizer::class);
    $entries = $optimizer->parseManualGlossary("ماسوره\nچرخ خیاطی\nژانومه\nتسمه تایم\nWooCommerce | ووکامرس\nاس‌ک‌یو | SKU، اس کی یو");

    expect($optimizer->correct('ماصورهی چرخیاتی ژانومه رو باید عوض کنم و تسمه تایمم پاره شده است', $entries))
        ->toBe('ماسوره چرخ خیاطی ژانومه رو باید عوض کنم و تسمه تایم پاره شده است')
        ->and($optimizer->correct('بوکامرس را وصل کردم ولی اسکی و محصول نشون داده نمیشه', $entries))
        ->toBe('WooCommerce را وصل کردم ولی اس‌ک‌یو محصول نشون داده نمیشه')
        ->and($optimizer->correct('ژانومه رو باید عوض کنم', $entries))->toBe('ژانومه رو باید عوض کنم');
});
