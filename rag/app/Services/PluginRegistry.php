<?php
namespace App\Services;
/** Built-in plugin catalogue. Custom customer plugins are org-scoped, never listed generally. */
class PluginRegistry
{
    public function all(): array
    {
        $m = fn ($key,$feature,$points,$cost,$deps=[],$custom=false) => [
            'key'=>$key,'name'=>"plugins.$key.name",'description'=>"plugins.$key.description",
            'version'=>'1.0.0','dependencies'=>$deps,'settings'=>['enabled'=>'boolean'],
            'plan_feature'=>$feature,'cost_factor'=>$cost,'extension_points'=>$points,
            'default_enabled'=>false,'custom_only'=>$custom,
        ];
        return collect([
            $m('telegram_bale','channel_telegram_bale',['inbound_message','outbound_message','human_inbox'],'per_message'),
            $m('whatsapp_instagram','channel_meta',['inbound_message','outbound_message','human_inbox'],'per_message'),
            $m('guided_buying','guided_buying',['catalog','inbound_message'],'per_conversation'),
            $m('lead_profile','lead_profile',['inbound_message','reports'],'per_lead'),
            $m('image_diagnosis','image_diagnosis',['inbound_message','knowledge'],'per_image'),
            $m('blog_content','blog_content',['knowledge','panel_page'],'per_draft'),
            $m('crm_followup','crm_followup',['reports','outbound_message'],'per_message',['lead_profile']),
            $m('store_deep','store_deep',['catalog'],'per_sync'),
            $m('phone_support','phone_support',['inbound_message','human_inbox'],'per_minute'),
            $m('voice_reply','voice_reply',['outbound_message'],'per_minute'),
            $m('operator_copilot','operator_copilot',['human_inbox'],'per_suggestion'),
            $m('inchat_order','inchat_order',['catalog','outbound_message'],'per_order',['guided_buying']),
            $m('custom_plugin','custom_plugin',['panel_page'],'contract',[],true),
        ])->keyBy('key')->all();
    }
    public function get(string $key): ?array { return $this->all()[$key] ?? null; }
    public function publicCatalogue(): array { return array_filter($this->all(), fn($p)=>!$p['custom_only']); }
}
