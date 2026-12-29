<?php

use App\Jobs\IndexSource;
use App\Models\Consultation;
use App\Models\KnowledgeArticle;
use App\Models\KnowledgeQa;
use App\Models\KnowledgeTutorial;
use App\Models\LegalSetting;
use App\Models\LegalSource;
use App\Models\Organization;
use App\Models\User;
use App\Services\ContentManager;
use App\Services\LegalAnswer;
use App\Services\MediaIndexer;
use App\Services\SewingBotTemplate;
use App\Services\TutorialManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

function contentBot(array $extra = []): LegalSetting
{
    $bot = LegalSetting::findOrFail(1);
    $bot->update(array_merge([
        'embedding_provider' => 'avalai', 'embedding_model' => 'text-embedding-3-small',
        'vision_provider' => 'avalai', 'vision_model' => null, 'dadras' => false,
        'access_qa' => true, 'access_articles' => true, 'access_tutorials' => true, 'access_knowledge' => true,
    ], $extra));

    return $bot->fresh();
}

function fakeContentHttp(): void
{
    config(['legal.providers.avalai.key' => 'test']);
    Http::fake([
        '*/embeddings' => fn ($request) => Http::response([
            'data' => array_map(fn ($i) => ['embedding' => [0.1, 0.99], 'index' => $i], array_keys((array) $request['input'])),
            'usage' => ['total_tokens' => 10],
        ]),
        '*/chat/completions' => Http::response([
            'choices' => [['message' => ['content' => '{"description":"پیچ تنظیم تسمه","parts":[],"problems":"شل شدن تسمه","steps":"","ocr":""}']]],
            'usage' => ['prompt_tokens' => 10, 'completion_tokens' => 5],
        ]),
        '*9093*' => Http::response(['text' => 'پیچ تنظیم تسمه را سفت کنید']),
    ]);
}

function sampleImageFile(): string
{
    $path = tempnam(sys_get_temp_dir(), 'tutorial-img-').'.png';
    imagepng(imagecreatetruecolor(64, 48), $path);

    return $path;
}

test('complete tutorial keeps ordered steps with image and main video range, answers and continues', function () {
    fakeContentHttp();
    $bot = contentBot();
    $video = null;
    if (trim((string) shell_exec('command -v ffmpeg'))) {
        $video = tempnam(sys_get_temp_dir(), 'tutorial-video-').'.mp4';
        shell_exec('ffmpeg -y -f lavfi -i color=c=teal:s=320x240:d=6:r=10 -f lavfi -i sine=frequency=440:d=6 -shortest -c:v libx264 -pix_fmt yuv420p -c:a aac '.escapeshellarg($video).' 2>/dev/null');
    }
    $tutorial = app(TutorialManager::class)->save($bot, [
        'title' => 'آموزش تنظیم تسمه', 'description' => 'سفت‌کردن تسمهٔ شل',
        'tags' => 'تسمه، موتور', 'category' => 'عیب‌یابی', 'model_name' => 'مدل الف', 'status' => 'published',
    ], [
        ['title' => 'قطع برق', 'body' => 'چرخ را خاموش و از برق جدا کن و قاب موتور را باز کن.', 'safety' => 'برق وصل نباشد.', 'video_start' => '0:00', 'video_end' => '0:03',
            'media' => [['path' => sampleImageFile(), 'mime' => 'image/png', 'name' => 'motor.png', 'type' => 'image']]],
        ['title' => 'تنظیم پیچ', 'body' => 'پیچ سمت راست موتور را شل کن، موتور را عقب بکش و پیچ را محکم کن.', 'video_start' => '0:03', 'video_end' => '0:06'],
    ], $video ? ['path' => $video, 'mime' => 'video/mp4', 'name' => 'main.mp4', 'type' => 'video'] : null);

    expect($tutorial->steps->pluck('position')->all())->toBe([1, 2])
        ->and($tutorial->slug)->not->toBeEmpty()
        ->and(LegalSource::where('tutorial_id', $tutorial->id)->where('tutorial_step_id', $tutorial->steps[0]->id)->where('source_type', 'image')->exists())->toBeTrue()
        ->and(DB::table('knowledge_chunks')->where('tutorial_id', $tutorial->id)->where('step_position', 1)->exists())->toBeTrue();
    $this->get('/tutorials/'.$tutorial->slug)->assertOk()->assertSee('آموزش تنظیم تسمه')->assertSee('قطع برق');

    $chat = Consultation::create(['bot_id' => $bot->id, 'owner' => 'visitor', 'title' => 'تست', 'state' => 'bot']);
    $first = app(LegalAnswer::class)->answer('آموزش تنظیم تسمه چرخ خیاطی را بگو', true, $bot, null, $chat->id);
    expect($first['body'])->toContain('مرحلهٔ ۱ از ۲')->toContain('قطع برق')
        ->and(collect($first['refs'])->contains(fn ($ref) => ($ref['link_type'] ?? null) === 'tutorial'))->toBeTrue()
        ->and(collect($first['refs'])->contains(fn ($ref) => ! empty($ref['media'])))->toBeTrue();
    $second = app(LegalAnswer::class)->answer('مرحله بعد', true, $bot, null, $chat->id);
    expect($second['body'])->toContain('مرحلهٔ ۲ از ۲')->toContain('تنظیم پیچ');
    if ($video) {
        expect(collect($second['refs'])->contains(fn ($ref) => ($ref['media']['type'] ?? null) === 'video' && (float) $ref['media']['start'] === 3.0))->toBeTrue();
    }

    $dirs = LegalSource::where('tutorial_id', $tutorial->id)->whereIn('source_type', ['image', 'video'])
        ->pluck('id')->map(fn ($id) => MediaIndexer::mediaDir($id))->all();
    app(TutorialManager::class)->delete($tutorial);
    expect(KnowledgeTutorial::find($tutorial->id))->toBeNull();
    foreach ($dirs as $dir) {
        expect(is_dir($dir))->toBeFalse();
    }
});

test('qa variant returns prepared answer first and article returns link; access and draft are honoured', function () {
    fakeContentHttp();
    $bot = contentBot();
    $manager = app(ContentManager::class);
    $article = $manager->saveArticle($bot, [
        'title' => 'نگهداری چرخ خیاطی', 'summary' => 'تمیزکاری و روغن‌کاری منظم.',
        'body' => "## نگهداری\n\nپرز زیر صفحهٔ سوزن را تمیز کن و طبق دفترچه روغن‌کاری کن.",
        'category' => 'نگهداری', 'tags' => 'روغن', 'status' => 'published',
    ]);
    $draft = $manager->saveArticle($bot, [
        'title' => 'مقالهٔ پیش‌نویس مخفی', 'body' => 'این متن پیش‌نویس نباید به کاربر برسد و نباید در پاسخ بیاید.',
        'status' => 'draft',
    ]);
    $qa = $manager->saveQa($bot, [
        'question' => 'هر چند وقت چرخ را روغن‌کاری کنم؟',
        'variants' => "روغن چرخ کی بزنم؟\nروغن‌کاری هر چند وقت لازمه؟",
        'answer' => 'جواب آماده: طبق دفترچهٔ همان مدل، یک قطره کافی است.',
        'category' => 'نگهداری', 'related_article_id' => $article->id,
    ]);
    expect($manager->importQa($bot, 'سؤال واردشده؟ | جواب واردشده | شکل دیگر سؤال'))->toBe(1);
    $this->get('/articles/'.$article->slug)->assertOk()->assertSee('نگهداری چرخ خیاطی');
    $this->get('/articles/'.$draft->slug)->assertNotFound();

    $answer = app(LegalAnswer::class)->answer('روغن چرخ کی بزنم؟', true, $bot);
    expect($answer['body'])->toBe('جواب آماده: طبق دفترچهٔ همان مدل، یک قطره کافی است.')
        ->and(collect($answer['refs'])->contains(fn ($ref) => ($ref['link_type'] ?? null) === 'article'))->toBeTrue();

    $articleAnswer = app(LegalAnswer::class)->answer('نگهداری چرخ خیاطی و روغن‌کاری', true, $bot);
    expect(collect($articleAnswer['refs'])->contains(fn ($ref) => ($ref['link_url'] ?? null) === $article->publicUrl()))->toBeTrue();

    $bot->update(['access_qa' => false, 'access_articles' => false]);
    $blocked = app(LegalAnswer::class)->answer('روغن چرخ کی بزنم؟', true, $bot->fresh());
    expect($blocked['body'])->not->toContain('جواب آماده')
        ->and(collect($blocked['refs'])->contains(fn ($ref) => ! empty($ref['qa_id']) || ! empty($ref['article_id'])))->toBeFalse();
});

test('legacy bot without new content keeps previous text source behaviour', function () {
    fakeContentHttp();
    $bot = LegalSetting::findOrFail(1);
    // Existing-install defaults: new libraries off, knowledge on.
    expect((bool) $bot->access_qa)->toBeFalse()
        ->and((bool) $bot->access_articles)->toBeFalse()
        ->and((bool) $bot->access_tutorials)->toBeFalse()
        ->and((bool) $bot->access_knowledge)->toBeTrue();
    $bot->update(['embedding_model' => 'text-embedding-3-small', 'dadras' => false]);
    $source = LegalSource::create([
        'bot_id' => $bot->id, 'title' => 'منبع متنی قبلی', 'url' => '',
        'body' => 'زمان ارسال کالا سه روز کاری است و هزینهٔ ارسال با خریدار است.',
        'active' => true, 'source_type' => 'text',
    ]);
    IndexSource::schedule($source);
    $result = app(LegalAnswer::class)->answer('زمان ارسال کالا چقدر است؟', true, $bot->fresh());
    expect($result['refs'])->not->toBeEmpty()
        ->and($result['refs'][0]['title'])->toBe('منبع متنی قبلی');
});

test('sewing seeder creates qa article and tutorial once', function () {
    fakeContentHttp();
    $org = Organization::firstOrFail();
    LegalSetting::findOrFail(1)->update(['embedding_model' => 'text-embedding-3-small']);
    $bot = app(SewingBotTemplate::class)->create($org);
    $again = app(SewingBotTemplate::class)->create($org);
    expect($again->id)->toBe($bot->id)
        ->and(KnowledgeTutorial::where('bot_id', $bot->id)->count())->toBe(1)
        ->and(KnowledgeArticle::where('bot_id', $bot->id)->count())->toBe(1)
        ->and(KnowledgeQa::where('bot_id', $bot->id)->count())->toBe(3)
        ->and((bool) $bot->fresh()->access_qa)->toBeTrue()
        ->and((bool) $bot->fresh()->access_articles)->toBeTrue()
        ->and((bool) $bot->fresh()->access_tutorials)->toBeTrue();
});


test('knowledge cards keep old modes and add tutorial qa article for existing and new bots', function () {
    $user = User::factory()->create(['legal_admin' => true]);
    $org = $user->ensureOrganization();
    $existing = LegalSetting::findOrFail(1);
    $existing->update(['organization_id' => $org->id]);
    $new = LegalSetting::create(['name' => 'ربات تازه', 'organization_id' => $org->id]);
    foreach ([$existing, $new] as $bot) {
        $this->actingAs($user)->get('/admin/knowledge-management?bot='.$bot->id)
            ->assertOk()
            ->assertSee(__('ui.muchat.src_file'))
            ->assertSee(__('ui.muchat.src_website'))
            ->assertSee(__('ui.muchat.src_text'))
            ->assertSee(__('media.src_image'))
            ->assertSee(__('media.src_video'))
            ->assertSee(__('media.src_tutorial'))
            ->assertSee(__('media.src_qa'))
            ->assertSee(__('media.src_article'));
    }
});
