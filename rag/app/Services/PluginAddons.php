<?php
namespace App\Services;
use App\Models\LegalSetting;
use Illuminate\Support\Facades\DB;
use RuntimeException;
/** Phase-5 add-on behaviours. All gated by PluginManager toggles (default off);
 *  channel/phone/payment paths are test harnesses: no real tokens or money. */
class PluginAddons
{
    public function __construct(private PluginManager $plugins, private ChannelGateway $channels) {}
    private function gate(LegalSetting $bot, string $key): void
    {
        if (!$this->plugins->isEnabled($bot->organization, $key, $bot)) throw new RuntimeException(__('plugins.errors.disabled'));
    }
    /** Simulate an official-channel inbound payload; never sends anything real. */
    public function simulateChannel(LegalSetting $bot, string $channel, array $payload): ?array
    {
        $key = in_array($channel,['telegram','bale'],true) ? 'telegram_bale' : 'whatsapp_instagram';
        $this->gate($bot,$key);
        $normalized = $this->channels->normalize($channel,$payload);
        return $normalized ? $normalized + ['channel'=>$channel,'test_path'=>true,'sent'=>false] : null;
    }
    public function guidedBuying(LegalSetting $bot, array $answers): array
    {
        $this->gate($bot,'guided_buying');
        $budget = (int)($answers['budget'] ?? 0); $need = trim((string)($answers['need'] ?? ''));
        $table = \Illuminate\Support\Facades\Schema::hasTable('catalog_products') ? 'catalog_products' : 'catalog_items';
        return DB::table($table)->where('bot_id',$bot->id)->where('stock','>',0)
            ->when($budget, fn($q)=>$q->where('price_toman','<=',$budget))
            ->when($need, fn($q)=>$q->where('name','like',"%$need%"))
            ->orderBy('price_toman')->limit(3)->get()
            ->map(fn($p)=>['name'=>$p->name,'price_toman'=>$p->price_toman,'stock'=>$p->stock,
                'url'=>$p->url ?? $p->product_url ?? null,'reason'=>__('plugins.guided_buying.reason')])->all();
    }
    public function captureLead(LegalSetting $bot, array $data): array
    {
        $this->gate($bot,'lead_profile');
        if (empty($data['consent'])) throw new RuntimeException(__('plugins.errors.consent'));
        $profileId = DB::table('customer_profiles')->insertGetId([
            'organization_id'=>$bot->organization_id,'bot_id'=>$bot->id,
            'external_id'=>$data['external_id'] ?? null,'name'=>$data['name'] ?? null,
            'contact'=>$data['contact'] ?? null,'consent'=>true,
            'meta'=>json_encode($data['meta'] ?? []),'created_at'=>now(),'updated_at'=>now()]);
        $leadId = DB::table('leads')->insertGetId([
            'organization_id'=>$bot->organization_id,'bot_id'=>$bot->id,'profile_id'=>$profileId,
            'type'=>$data['type'] ?? 'general','status'=>'new','created_at'=>now(),'updated_at'=>now()]);
        return ['profile_id'=>$profileId,'lead_id'=>$leadId];
    }
    /** Preliminary only: needs source confirmation and user correction before use. */
    public function imageDiagnosis(LegalSetting $bot, array $input): array
    {
        $this->gate($bot,'image_diagnosis');
        return ['preliminary'=>true,'label'=>$input['label'] ?? null,
            'source_confirmed'=>(bool)($input['source_confirmed'] ?? false),
            'user_correction'=>$input['user_correction'] ?? null,
            'usable_in_answer'=>(bool)($input['source_confirmed'] ?? false)];
    }
    public function blogDraft(LegalSetting $bot, string $question, string $knowledge): int
    {
        $this->gate($bot,'blog_content');
        return DB::table('content_drafts')->insertGetId([
            'organization_id'=>$bot->organization_id,'bot_id'=>$bot->id,
            'title'=>$question,'body'=>$knowledge,'status'=>'draft',
            'source_question'=>$question,'created_at'=>now(),'updated_at'=>now()]);
    }
    public function approveBlogDraft(LegalSetting $bot, int $id): void
    {
        $this->gate($bot,'blog_content');
        DB::table('content_drafts')->where('id',$id)->where('bot_id',$bot->id)
            ->where('organization_id',$bot->organization_id)->update(['status'=>'approved','updated_at'=>now()]);
    }
    public function scheduleFollowup(LegalSetting $bot, int $profileId, string $kind, $dueAt, int $cap = 3): int
    {
        $this->gate($bot,'crm_followup');
        $profile = DB::table('customer_profiles')->where('id',$profileId)
            ->where('organization_id',$bot->organization_id)->first();
        if (!$profile || !$profile->consent) throw new RuntimeException(__('plugins.errors.consent'));
        $count = DB::table('followups')->where('profile_id',$profileId)->where('status','pending')->count();
        if ($count >= $cap) throw new RuntimeException(__('plugins.errors.cap'));
        return DB::table('followups')->insertGetId([
            'organization_id'=>$bot->organization_id,'bot_id'=>$bot->id,'profile_id'=>$profileId,
            'kind'=>$kind,'due_at'=>$dueAt,'status'=>'pending','created_at'=>now(),'updated_at'=>now()]);
    }
    /** Stale store data must never be quoted as current price/stock. */
    public function storeFreshness(LegalSetting $bot, $syncedAt, int $maxAgeMinutes = 60): array
    {
        $this->gate($bot,'store_deep');
        $fresh = $syncedAt && abs(now()->diffInMinutes($syncedAt)) <= $maxAgeMinutes && $syncedAt <= now();
        return ['fresh'=>(bool)$fresh,'quote_price_stock'=>(bool)$fresh,
            'message'=>__('plugins.store_deep.'.($fresh?'fresh':'stale'))];
    }
    /** Phone test path: read back digits for confirmation, consent + handoff flags. */
    public function phoneIntake(LegalSetting $bot, string $transcript, bool $consent): array
    {
        $this->gate($bot,'phone_support');
        preg_match_all('/[0-9\x{06F0}-\x{06F9}]{4,}/u',$transcript,$m);
        return ['test_path'=>true,'consent'=>$consent,'readback'=>$m[0],
            'needs_confirmation'=>!empty($m[0]),'handoff_available'=>true];
    }
    public function voiceReplyEstimate(LegalSetting $bot, string $text, array $sources, float $costPerMinute = 0): array
    {
        $this->gate($bot,'voice_reply');
        $minutes = max(0.1, mb_strlen($text) / 800);
        return ['text'=>$text,'sources'=>$sources,'estimated_minutes'=>round($minutes,2),
            'estimated_cost'=>round($minutes*$costPerMinute,2),'provider'=>'test'];
    }
    public function operatorCopilot(LegalSetting $bot, string $question, string $draft): array
    {
        $this->gate($bot,'operator_copilot');
        return ['suggestion'=>$draft,'auto_send'=>false,'question'=>$question];
    }
    public function inchatOrder(LegalSetting $bot, array $items): array
    {
        $this->gate($bot,'inchat_order');
        $total = collect($items)->sum(fn($i)=>(int)($i['price_toman']??0)*(int)($i['qty']??1));
        return ['status'=>'draft','total_toman'=>$total,'payment'=>'test','paid'=>false];
    }
}
