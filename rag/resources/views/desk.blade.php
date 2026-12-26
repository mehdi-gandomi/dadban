<!doctype html><html dir="{{ app()->getLocale() === 'fa' ? 'rtl' : 'ltr' }}" lang="{{ app()->getLocale() }}"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>{{ __('ui.desk.s26') }}</title><link rel="stylesheet" href="/base.css">
<style>body{background:#f1f5f2;display:grid;grid-template-columns:255px 1fr;min-height:100dvh}aside{background:#093e33;color:white;padding:25px 18px}aside a,aside summary{display:block;padding:10px 14px;border-radius:12px}aside h2{margin:0 12px 24px}.active,aside button{background:#ffffff20}aside input{color:#143e32;margin:10px 0}main{padding:32px 5%;min-width:0;max-width:1150px;width:100%;margin:auto;margin-top:0}nav,header,.row{display:flex;gap:14px;align-items:center;flex-wrap:wrap}nav{margin:20px 0;gap:20px;border-bottom:1px solid #ccdcd4}nav a{padding:8px 0}nav .active{border-bottom:3px solid #11754f;font-weight:bold}header{justify-content:space-between}section,main details{padding:22px;background:white;margin:14px 0;border:1px solid #dce6df;border-radius:18px}.row>*{flex:1;min-width:115px}summary{cursor:pointer;font-weight:bold}input[type=color]{height:50px}textarea{resize:vertical}.danger{color:#a12929;background:#ffeded;margin-top:10px}.thread{display:block;padding:12px 0;border-bottom:1px solid #ebf1ed}.thread small{float:left}article{white-space:pre-wrap;overflow-wrap:anywhere;border-bottom:1px solid #eef1ef;padding:12px}p{overflow-wrap:anywhere}main small{display:block}label{font-weight:550}aside hr{border:0;border-top:1px solid #ffffff30;margin:25px 0}@media(max-width:760px){body{display:block}aside{padding:14px}aside h2{margin-bottom:6px}aside a,aside form,aside details{display:inline-block}aside hr{display:none}main{padding:16px}section{padding:14px}nav{gap:12px;font-size:14px}}</style>
<aside><a href="/admin/legal-settings">{{ __('ui.desk.s27') }}</a><h2>{{ __('ui.desk.s28') }}</h2>@foreach($bots as $item)<a class="{{$item->is($bot)?'active':''}}" href="/admin/workspace?bot={{$item->id}}">{{$item->name}} {{$item->enabled?'':__('ui.desk.s12')}}</a>@endforeach
<details><summary>{{ __('ui.desk.s29') }}</summary><form action="/admin/bots" method="post">@csrf<input required name="name" maxlength="60" placeholder="{{ __('ui.desk.s24') }}"><button>{{ __('ui.desk.s30') }}</button></form></details><hr><a href="/">{{ __('ui.desk.s31') }}</a><form method="post" action="/admin/logout">@csrf<button>{{ __('ui.desk.s32') }}</button></form></aside>
@php($tab=request('tab','settings'))
<main><header><h1>{{$bot->name}}</h1><small>{{$sources->where('active',true)->count()}} {{ __('ui.desk.s33') }} {{$threads->total()}} {{ __('ui.desk.s34') }}</small></header>
<nav>@foreach(['settings'=>__('ui.desk.s19'),'sources'=>__('ui.desk.s20'),'inbox'=>__('ui.desk.s21'),'embed'=>__('ui.desk.s22')] as $key=>$label)<a class="{{$tab===$key?'active':''}}" href="?bot={{$bot->id}}&tab={{$key}}">{{$label}}</a>@endforeach</nav>
@if(session('ok')||$errors->any())<p role="status">{{session('ok') ?: $errors->first()}}</p>@endif
@if($tab==='settings')
<form action="/admin/{{$bot->id}}/settings" method="post">@csrf<section><h3>{{ __('ui.desk.s35') }}</h3><div class="row"><label>{{ __('ui.desk.s24') }}<input name="name" required value="{{$bot->name}}"></label><label>{{ __('ui.desk.s36') }}<input type="color" name="color" value="{{$bot->color}}"></label></div><label>{{ __('ui.desk.s37') }}<input name="welcome" required value="{{$bot->welcome}}"></label><label><input type="checkbox" name="enabled" value="1" @checked($bot->enabled)> {{ __('ui.desk.s38') }}</label>
<label>{{ __('ui.desk.s39') }}<textarea name="origins" dir="ltr" placeholder="https://example.com">{{$bot->origins}}</textarea></label><small>{{ __('ui.desk.s40') }}</small></section>
<section><h3>{{ __('ui.desk.s41') }}</h3><div class="row"><label>{{ __('ui.desk.s42') }}<select name="provider">@foreach(['avalai'=>'AvalAI','openai'=>'OpenAI','custom'=>__('ui.bot.custom_service'),'openwebui'=>'Open WebUI','dify'=>'Dify','ollama'=>__('ui.desk.s23')] as $k=>$v)<option value="{{$k}}" @selected($bot->provider===$k)>{{$v}}</option>@endforeach</select></label><label>{{ __('ui.desk.s43') }}<input name="model" dir="ltr" list="chat-models" value="{{$bot->model}}" placeholder="{{ __('ui.desk.s25') }}"><datalist id="chat-models"></datalist></label><button type="button" data-models="provider" data-list="chat-models" data-status="chat-models-status">{{ __('ui.desk.s44') }}</button><small id="chat-models-status"></small></div>
<small>{{ __('ui.desk.s45') }}</small>
<label><input type="checkbox" name="stream" value="1" @checked($bot->stream)> {{ __('ui.desk.s46') }}</label>
<small>{{ __('ui.desk.s47') }}</small>
<label>{{ __('ui.desk.s48') }}<select name="embedding_provider">@foreach(['avalai'=>'AvalAI','openai'=>'OpenAI','custom'=>__('ui.bot.custom_service'),'ollama'=>__('ui.desk.s23')] as $k=>$v)<option value="{{$k}}" @selected($bot->embedding_provider===$k)>{{$v}}</option>@endforeach</select></label>
<label>{{ __('ui.desk.s49') }}<input name="embedding_model" dir="ltr" list="embedding-models" placeholder="{{ __('ui.desk.s25') }}" value="{{$bot->embedding_model}}"><datalist id="embedding-models"></datalist></label><button type="button" data-models="embedding_provider" data-list="embedding-models" data-status="embedding-models-status">{{ __('ui.desk.s44') }}</button><small id="embedding-models-status"></small>
@if(!$bot->embedding_model)<p role="alert" style="color:#a12929;font-weight:bold">{{ __('ui.desk.s50') }}</p>@endif
<small>{{ __('ui.desk.s51') }}</small>
<label>{{ __('ui.desk.s52') }}<textarea name="instructions" rows="4">{{$bot->instructions}}</textarea></label>
<label><input type="checkbox" name="dadras" value="1" @checked($bot->dadras)> {{ __('ui.desk.s53') }}</label></section><button>{{ __('ui.desk.s54') }}</button></form>
@elseif($tab==='sources')
<section><h3>{{ __('ui.desk.s20') }}</h3><p>{{ __('ui.desk.s55') }}</p><p><a href="/admin/knowledge-management?bot={{$bot->id}}"><button type="button">{{ __('ui.desk.s56') }}</button></a></p>
@foreach($sources as $source)<p>{{$source->title}} · {{$source->active?__('ui.desk.s13'):__('ui.desk.s14')}} · {{['off'=>__('ui.desk.s15'),'pending'=>__('ui.desk.s16'),'ready'=>__('ui.desk.s17'),'failed'=>__('ui.desk.s18')][$source->index_state] ?? $source->index_state}}</p>@endforeach
@if(!$sources->count())<small>{{ __('ui.desk.s57') }}</small>@endif</section>
@elseif($tab==='inbox')
@if($chat)<section><h3>{{$chat->title}}</h3><div id="messages">@foreach($messages as $msg)<article>{{['user'=>__('ui.desk.s1'),'human'=>__('ui.desk.supporter'),'bot'=>__('ui.desk.s2'),'system'=>__('ui.desk.s3')][$msg->role]}} · {{$msg->body}}</article>@endforeach</div>
<form id="reply" action="/admin/desk/{{$chat->id}}" method="post">@csrf<label>{{ __('ui.desk.s58') }}<textarea name="text" required></textarea></label><button>{{ __('ui.desk.s59') }}</button> <button name="resume" value="1" formnovalidate>{{ __('ui.desk.s60') }}</button></form></section>
@endif
<small id="live">{{ __('ui.desk.s61') }}</small>
<script>
const selected=@js($chat?->id);
let lastId={{$messages?->last()?->id??0}};
function appendMessages(messages){
for(const m of messages){
if(m.id<=lastId)continue;document.getElementById('draft')?.remove();
let a=document.createElement('article');
a.textContent=({user:@json(__('ui.desk.s1')),bot:@json(__('ui.desk.s2')),system:@json(__('ui.desk.s3')),human:@json(__('ui.desk.s4'))})[m.role]+' · '+m.body;
document.getElementById('messages').append(a);lastId=m.id
}}
async function sync(){
const r=await fetch(location.href,{headers:{Accept:'application/json'}});
if(!r.ok)return;
const data=await r.json();if(selected)appendMessages(data.messages);
const list=document.getElementById('threadlist');
list.replaceChildren();
for(const t of data.threads){
const a=document.createElement('a');a.className='thread';a.href='?bot={{$bot->id}}&tab=inbox&chat='+t.id;
const label=document.createElement('small');label.textContent=({waiting:@json(__('ui.desk.s5')),bot:@json(__('ui.desk.s2')),human:@json(__('ui.desk.s6'))})[t.state];a.append(label,t.title);list.append(a)
}
}
window.chatHandlers={sync,delta:event=>{
if(event.id!==selected||event.turn!==lastId)return;
let draft=document.getElementById('draft');if(!draft){draft=document.createElement('article');draft.id='draft';document.getElementById('messages').append(draft)}
draft.textContent+=event.text;
},status:t=>document.getElementById('live').textContent=t,update:event=>{
if(selected===event.chat.id&&event.messages)appendMessages(event.messages);
sync()
}};
const reply=document.getElementById('reply');
if(reply)reply.onsubmit=async e=>{
e.preventDefault();const form=new FormData(reply,e.submitter);
const result=await fetch(reply.action,{method:'POST',body:form,headers:{Accept:'application/json'}});
if(!result.ok){alert(result.status===409?@json(__('ui.desk.s7')):@json(__('ui.desk.s8')));return}
reply.reset();await sync()
};
</script>
@include('socket')
<section><h3>{{ __('ui.desk.s62') }}</h3><div id="threadlist">@forelse($threads as $thread)<a class="thread" href="?bot={{$bot->id}}&tab=inbox&chat={{$thread->id}}"><small>{{['waiting'=>__('ui.desk.s5'),'bot'=>__('ui.desk.s2'),'human'=>__('ui.desk.s6')][$thread->state]}}</small>{{$thread->title}}</a>@empty {{ __('ui.desk.s63') }} @endforelse</div>
@if($threads->previousPageUrl())<a href="{{$threads->previousPageUrl()}}">{{ __('ui.desk.s64') }}</a>@endif @if($threads->nextPageUrl())<a href="{{$threads->nextPageUrl()}}">{{ __('ui.desk.s65') }}</a>@endif</section>
@elseif($tab==='embed')
<section><h3>{{ __('ui.desk.s66') }}</h3><p>{{ __('ui.desk.s67') }}</p><textarea readonly dir="ltr" id="code" rows="3"><script async src="{{url('/embed/'.$bot->id.'/widget.js')}}"></script></textarea><button onclick="navigator.clipboard.writeText(document.getElementById('code').value).then(()=>this.textContent=@js(__('ui.desk.s68')))">{{ __('ui.desk.copy_code') }}</button></section>
@if($bot->enabled)<section>{{ __('ui.desk.s69') }}</section><script src="/embed/{{$bot->id}}/widget.js"></script>@endif
@endif<script>
async function loadModels(btn, refresh){
 const provider=document.querySelector(`[name="${btn.dataset.models}"]`).value;
 const status=document.getElementById(btn.dataset.status);
 status.textContent=@json(__('ui.desk.s9'));
 try{
  const r=await fetch('/admin/models/'+provider+(refresh?'?refresh=1':''),{headers:{Accept:'application/json'}});
  const d=await r.json();
  const list=document.getElementById(btn.dataset.list);
  list.replaceChildren(...(d.models||[]).map(m=>{const o=document.createElement('option');o.value=m;return o}));
  status.replaceChildren(document.createTextNode(d.message+' '));
  if(d.detail){const det=document.createElement('details');const sum=document.createElement('summary');sum.textContent=@json(__('ui.desk.s10'));const pre=document.createElement('pre');pre.dir='ltr';pre.textContent=d.detail;det.append(sum,pre);status.append(det)}
 }catch(e){status.textContent=@json(__('ui.desk.s11'))}
}
document.querySelectorAll('[data-models]').forEach(btn=>{
 btn.onclick=()=>loadModels(btn,true);
 document.querySelector(`[name="${btn.dataset.models}"]`).onchange=()=>loadModels(btn,false);
 loadModels(btn,false);
});
</script>
</main></html>
