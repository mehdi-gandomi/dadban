<?php
use App\Models\LegalSetting;
use App\Models\Organization;
use App\Services\PluginAddons;
use App\Services\PluginManager;
use App\Services\PluginRegistry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
uses(RefreshDatabase::class);
function phase5Bot(): LegalSetting {
    return LegalSetting::create(['name'=>'ربات','provider'=>'avalai','model'=>'x',
        'embedding_provider'=>'avalai','embedding_model'=>'y',
        'organization_id'=>Organization::create(['name'=>'سازمان','slug'=>'org-'.uniqid()])->id]);
}
function enablePlugin(LegalSetting $bot, string $key): void {
    app(PluginManager::class)->install($bot->organization,$key,$bot);
    app(PluginManager::class)->setEnabled($bot->organization,$key,true,$bot);
}
test('plugin manifests follow SDK contract and default off', function () {
    foreach (app(PluginRegistry::class)->all() as $m) {
        expect($m)->toHaveKeys(['key','name','version','description','dependencies','settings','plan_feature','cost_factor','extension_points'])
            ->and($m['default_enabled'])->toBeFalse();
    }
    expect(app(PluginRegistry::class)->publicCatalogue())->not->toHaveKey('custom_plugin');
    $bot = phase5Bot();
    expect(app(PluginManager::class)->isEnabled($bot->organization,'telegram_bale',$bot))->toBeFalse();
    expect(fn()=>app(PluginAddons::class)->guidedBuying($bot,[]))->toThrow(RuntimeException::class);
});
test('scaffold generates plugin template', function () {
    $dir = sys_get_temp_dir().'/plugin-scaffold-'.uniqid();
    Artisan::call('plugin:scaffold',['key'=>'demo_plugin','--path'=>$dir]);
    expect(file_exists("$dir/DemoPluginPlugin.php"))->toBeTrue()
        ->and(file_exists("$dir/lang-fa.php"))->toBeTrue()
        ->and(file_exists("$dir/DemoPluginPluginTest.php"))->toBeTrue();
});
test('install enable disable isolation and fallback', function () {
    $bot = phase5Bot(); $other = phase5Bot();
    enablePlugin($bot,'telegram_bale');
    expect(app(PluginManager::class)->isEnabled($other->organization,'telegram_bale',$other))->toBeFalse();
    expect(fn()=>app(PluginManager::class)->install($other->organization,'telegram_bale',$bot))->toThrow(RuntimeException::class);
    $result = app(PluginManager::class)->dispatch($bot->organization,'telegram_bale','inbound_message',
        fn()=>throw new RuntimeException('boom'),$bot);
    expect($result)->toBeNull()
        ->and(app(PluginManager::class)->status($bot->organization,'telegram_bale',$bot)['health'])->toBe('error');
    app(PluginManager::class)->setEnabled($bot->organization,'telegram_bale',false,$bot);
    expect(app(PluginManager::class)->isEnabled($bot->organization,'telegram_bale',$bot))->toBeFalse();
});
test('channel test paths telegram bale whatsapp instagram', function () {
    $bot = phase5Bot(); enablePlugin($bot,'telegram_bale'); enablePlugin($bot,'whatsapp_instagram');
    $tg = app(PluginAddons::class)->simulateChannel($bot,'telegram',
        ['message'=>['chat'=>['id'=>7],'text'=>'سلام','from'=>['first_name'=>'مهدی']]]);
    expect($tg['text'])->toBe('سلام')->and($tg['sent'])->toBeFalse();
    $wa = app(PluginAddons::class)->simulateChannel($bot,'whatsapp',
        ['entry'=>[['changes'=>[['value'=>['messages'=>[['from'=>'0912','type'=>'text','text'=>['body'=>'قیمت؟']]]]]]]]]);
    expect($wa['text'])->toBe('قیمت؟');
});
test('guided buying lead consent image blog crm store phone voice copilot order', function () {
    $bot = phase5Bot();
    foreach (['guided_buying','lead_profile','image_diagnosis','blog_content','store_deep','phone_support','voice_reply','operator_copilot'] as $k) enablePlugin($bot,$k);
    enablePlugin($bot,'crm_followup'); enablePlugin($bot,'inchat_order');
    DB::table(\Illuminate\Support\Facades\Schema::hasTable('catalog_products')?'catalog_products':'catalog_items')->insert(['bot_id'=>$bot->id,'name'=>'چرخ خیاطی خانگی','sku'=>'A1','price_toman'=>5000000,'stock'=>2,'created_at'=>now(),'updated_at'=>now()]);
    expect(app(PluginAddons::class)->guidedBuying($bot,['need'=>'چرخ','budget'=>6000000]))->toHaveCount(1);
    expect(fn()=>app(PluginAddons::class)->captureLead($bot,['consent'=>false]))->toThrow(RuntimeException::class);
    $lead = app(PluginAddons::class)->captureLead($bot,['consent'=>true,'contact'=>'0912','meta'=>['device'=>'ژانومه']]);
    expect(DB::table('leads')->where('id',$lead['lead_id'])->exists())->toBeTrue();
    expect(app(PluginAddons::class)->imageDiagnosis($bot,['label'=>'تسمه'])['usable_in_answer'])->toBeFalse();
    $draft = app(PluginAddons::class)->blogDraft($bot,'سؤال؟','دانش تأییدشده');
    expect(DB::table('content_drafts')->where('id',$draft)->value('status'))->toBe('draft');
    app(PluginAddons::class)->approveBlogDraft($bot,$draft);
    expect(DB::table('content_drafts')->where('id',$draft)->value('status'))->toBe('approved');
    expect(app(PluginAddons::class)->scheduleFollowup($bot,$lead['profile_id'],'service',now()->addDay()))->toBeGreaterThan(0);
    expect(app(PluginAddons::class)->storeFreshness($bot,now()->subHours(3))['quote_price_stock'])->toBeFalse();
    expect(app(PluginAddons::class)->phoneIntake($bot,'کد سفارش 123456',true)['needs_confirmation'])->toBeTrue();
    expect(app(PluginAddons::class)->voiceReplyEstimate($bot,'پاسخ منبع‌دار',['منبع'])['sources'])->toBe(['منبع']);
    expect(app(PluginAddons::class)->operatorCopilot($bot,'سؤال','پیش‌نویس')['auto_send'])->toBeFalse();
    expect(app(PluginAddons::class)->inchatOrder($bot,[['price_toman'=>1000,'qty'=>2]])['paid'])->toBeFalse();
});
