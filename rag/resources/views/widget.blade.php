<!doctype html><html lang="fa" dir="rtl"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><link rel="icon" href="{{ \App\Services\Brand::favicon() }}"><link rel="stylesheet" href="/base.css"><style>{!! \App\Services\Brand::cssVariables() !!}</style><title>{{$bot->name}}</title>
<style>html{direction:rtl}body{--brand:{{$bot->color}};direction:rtl;text-align:start;display:flex;flex-direction:column;height:100dvh;font-size:14px;background:#f5f8f6;overflow:hidden}header,nav,form{display:flex;align-items:center;gap:6px;padding:10px 14px;background:white}header{color:white;background:var(--brand);padding:14px}.bot-avatar{width:42px;height:42px;border-radius:50%;background:#fff3;display:grid;place-items:center;flex:0 0 auto}.bot-avatar svg{width:30px;height:30px}header b{font-size:18px;flex:1;min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;text-align:start}#live{width:10px;height:10px;border-radius:50%;background:#f5c542;flex:0 0 auto}#live.connecting{animation:liveBlink 1s ease-in-out infinite}#live.connected{background:#2ecc71;animation:none}#live.unavailable,#live.error{background:#e05252;animation:none}@keyframes liveBlink{50%{opacity:.25}}button{padding:6px 10px;font-size:13px;border-radius:10px}header button{background:#0002;color:white;white-space:nowrap}nav button{background:#ebf2ee;color:#135242;white-space:nowrap}select{flex:1;min-width:0;padding:4px;font-size:12px;text-align:start}main{overflow-y:auto;overflow-x:hidden;flex:1;padding:16px;scrollbar-width:thin;display:flex;flex-direction:column}article{align-self:flex-start;padding:12px 15px;background:white;border:1px solid #e0e9e4;margin-bottom:12px;max-width:94%;border-radius:18px;border-end-start-radius:4px;overflow-wrap:anywhere;text-align:start}.md p{margin:0 0 8px}.md p:last-child{margin:0}.md ul,.md ol{margin:4px 0;padding-inline-start:22px}.md h3,.md h4,.md h5,.md h6{margin:10px 0 6px;font-size:15px}.md code{background:#eef3f0;padding:1px 5px;border-radius:6px;font-size:12px;unicode-bidi:isolate}.md pre{direction:ltr;background:#10231c;color:#e8f5ee;padding:10px;border-radius:10px;overflow:auto;text-align:left}.md pre code{background:none;color:inherit;padding:0}.md table{border-collapse:collapse;width:100%;font-size:12px;margin:6px 0}.md th,.md td{border:1px solid #dbe4df;padding:5px 8px;text-align:start}.md hr{border:0;border-top:1px solid #dbe4df}.user{align-self:flex-end;background:var(--brand);color:white;border-radius:18px;border-end-end-radius:4px;width:fit-content}.system{background:#fff5da}.cites{border-top:1px solid #dbe4df;margin-top:10px;padding-top:8px;font-size:12px}.cites>summary{display:flex;align-items:center;gap:6px}.cite-list{display:grid;gap:6px;margin-top:8px}.cite-item{border:1px solid #dbe4df;border-radius:10px;padding:7px 9px;margin:0;background:#f8fbf9}.cite-item summary{line-height:1.8}.cite-item p{margin:7px 0;line-height:1.9}.cites a,.cites button{text-align:start;background:none;border:0;padding:2px 0;color:#155746;font-weight:650;cursor:pointer}dialog{max-width:min(640px,92vw);border:1px solid #dbe4df;border-radius:14px;line-height:1.9;text-align:start}summary{cursor:pointer;color:#155746;font-weight:650}details{border-top:1px solid #dbe4df;margin-top:10px;padding-top:8px;font-size:12px}a{text-decoration:underline}footer{background:white;padding:0 14px 10px;font-size:11px;text-align:start}footer label{display:flex;align-items:center;gap:7px;font-size:12px;margin:0 0 4px}footer input[type=checkbox]{flex:0 0 auto;margin:0}form{padding:10px 12px}form textarea{flex:1;min-width:0;text-align:start;resize:none;overflow-y:hidden;max-height:132px;line-height:1.7;padding:9px 12px;border:1px solid #dbe4df;border-radius:14px;font:inherit;font-size:16px}form{align-items:flex-end}#status{margin:0 14px;font-size:12px;text-align:start}#status:empty{display:none}form button{padding:10px}.icon-btn{display:inline-flex;align-items:center;justify-content:center;width:42px;height:42px;padding:0;border-radius:50%;flex:0 0 auto}.icon-btn svg{width:20px;height:20px}#send{background:var(--brand);color:white}#mic{background:#ebf2ee;color:#135242}#status{color:#135242;padding:4px 0}input,textarea{font-size:16px}small{display:block}[hidden]{display:none!important}#voiceInline{flex:1;min-width:0;display:flex;align-items:center;gap:8px;min-height:48px;padding:5px 8px;border:1px solid #e3e9e5;background:#f4f7f5;border-radius:24px;direction:ltr}
#voiceInline[hidden]{display:none!important}
.rec-dot{width:10px;height:10px;border-radius:50%;background:#d93025;flex:0 0 auto;animation:recPulse 1.1s ease-in-out infinite}
@keyframes recPulse{0%,100%{opacity:1;transform:scale(1)}50%{opacity:.35;transform:scale(.78)}}
#voiceTime{font-variant-numeric:tabular-nums;white-space:nowrap;color:#b3261e;font-weight:700;font-size:13px;direction:rtl;unicode-bidi:isolate}
.wave{flex:1;min-width:0;display:flex;align-items:center;gap:2.5px;height:34px;overflow:hidden;direction:ltr;background-image:radial-gradient(circle,#b9c8c0 1.3px,transparent 1.4px);background-size:9px 3px;background-repeat:repeat-x;background-position:center}
.wave i{flex:1;min-width:2.5px;height:8%;border-radius:3px;background:#33544a;transition:height .07s linear}.wave.live i{animation:none}.wave:not(.live) i{animation:waveBar .9s ease-in-out infinite}
@keyframes waveBar{0%,100%{height:18%}50%{height:92%}}
.voice-act{width:38px;height:38px;min-width:38px;min-height:38px;padding:0;border-radius:50%;display:inline-flex;align-items:center;justify-content:center;flex:0 0 auto;background:white;color:#40564d;border:1px solid #d8e2dc;cursor:pointer}
.voice-act svg{width:18px;height:18px}
#voiceStop{background:white;color:#20332c;border-color:#d8e2dc}#voiceConfirm{background:var(--brand);color:white;border-color:var(--brand)}
#voiceRetry{background:var(--brand);color:white;border-color:var(--brand)}
.spinner{width:20px;height:20px;border-radius:50%;border:3px solid #cfe3da;border-top-color:var(--brand);flex:0 0 auto;animation:spin .8s linear infinite}
@keyframes spin{to{transform:rotate(360deg)}}
#voiceLabel{flex:1;min-width:0;font-size:13px;color:#135242;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;direction:rtl;text-align:start}
.typing{display:flex;align-items:center;gap:8px;width:fit-content;padding:10px 14px}
.typing .bot-mini{width:26px;height:26px;border-radius:50%;background:var(--brand);display:grid;place-items:center;flex:0 0 auto}
.typing .bot-mini svg{width:19px;height:19px}
.typing-txt{font-size:13px;color:#3d5a4f}
.dots{display:inline-flex;gap:3px;align-items:center}
.dots i{width:6px;height:6px;border-radius:50%;background:#5b8a76;animation:dotBounce 1.2s ease-in-out infinite}
.dots i:nth-child(2){animation-delay:.15s}.dots i:nth-child(3){animation-delay:.3s}
@keyframes dotBounce{0%,60%,100%{transform:translateY(0);opacity:.45}30%{transform:translateY(-4px);opacity:1}}
.draft-head{display:flex;align-items:center;gap:8px;margin-bottom:6px}
.draft-head .bot-mini{width:26px;height:26px;border-radius:50%;background:var(--brand);display:grid;place-items:center;flex:0 0 auto}
.draft-head .bot-mini svg{width:19px;height:19px}
@media(prefers-reduced-motion:reduce){.rec-dot,.wave i,.dots i,.spinner,#live.connecting{animation:none!important}.wave i{height:45%}}@media(max-width:420px){header{padding:12px;gap:5px}.bot-avatar{width:36px;height:36px}header b{font-size:16px}header button{padding:6px 8px}main{padding:12px}article{max-width:96%}}header button,nav button,nav select,form button{min-height:44px}header button,form button{min-width:44px}header,nav{gap:8px}header strong{overflow:hidden;text-overflow:ellipsis;white-space:nowrap}nav select,form textarea{min-width:0}button:focus-visible,select:focus-visible{outline:3px solid #c88200;outline-offset:2px}
@media(max-width:360px){header{padding:8px;gap:4px}.bot-avatar{display:none}nav,form{padding:8px}}
#rating{background:white;padding:8px;text-align:center;border-top:1px solid #d9e5e0}
#rating p{margin:0 0 4px;font-size:13px}
#rating button{width:44px;height:44px;background:#edf4f1;color:#144338;margin:0 2px}
#rating button[aria-pressed=true]{background:#18564c;color:white}
.media-guide{margin-top:10px;border:1px solid #cfe0d6;border-radius:14px;overflow:hidden;background:#f8fbf9}
.media-guide h4{margin:0;padding:8px 12px;font-size:13px;color:#135242;background:#e9f4ee}
.media-frame{position:relative;line-height:0}
.media-frame img,.media-frame video{width:100%;max-height:320px;object-fit:contain;background:#10231c;display:block}.media-frame iframe{width:100%;aspect-ratio:16/9;border:0;display:block;background:#10231c}.media-guide .card-link{display:inline-block;margin:0 12px 12px}header .head-btn{width:38px;height:38px;min-width:38px;min-height:38px;padding:0;display:grid;place-items:center;border-radius:10px}header .head-btn svg{width:18px;height:18px}
.media-mark{position:absolute;border:3px solid #ffb020;border-radius:50%;box-shadow:0 0 0 2px #0006;pointer-events:none}
.media-guide figcaption{padding:8px 12px;font-size:12px;line-height:1.9;color:#33544a}
.media-guide button{margin:0 12px 10px;background:var(--brand);color:white}
dialog.media-dialog{max-width:min(920px,94vw);padding:10px}
dialog.media-dialog img,dialog.media-dialog video{width:100%;max-height:80dvh;object-fit:contain}
.ops{display:none;align-items:center}.ops.show{display:flex}.op{position:relative;width:34px;height:34px;border-radius:50%;border:2px solid #fff;margin-inline-start:-9px;background:#d9e8df;color:#135242;display:grid;place-items:center;font-size:13px;font-weight:700;cursor:pointer;padding:0;min-width:34px;min-height:34px}.op:first-child{margin-inline-start:0}.op img{width:100%;height:100%;border-radius:50%;object-fit:cover}.op i{position:absolute;bottom:0;inset-inline-end:0;width:9px;height:9px;border-radius:50%;border:2px solid #fff;background:#9aa7a0}.op i.online{background:#22c55e}.op i.busy{background:#f59e0b}.op .tip{display:none;position:absolute;top:40px;inset-inline-start:0;background:#10231c;color:#fff;padding:6px 9px;border-radius:9px;font-size:11px;font-weight:400;white-space:nowrap;z-index:5}.op:hover .tip,.op:focus .tip{display:block}
</style>
<header><span class="bot-avatar" aria-hidden="true"><svg viewBox="0 0 60 60"><path d="M30 17V8" stroke="#fff9ed" stroke-width="3"/><circle fill="#93f1bc" cx="30" cy="7" r="4"/><rect x="3" y="27" width="54" height="16" rx="6" fill="#86dcae"/><rect x="7" y="15" width="46" height="36" rx="17" fill="#fff9ed"/><rect x="12" y="21" width="36" height="23" rx="12" fill="#063829"/><path d="M18 32q3-7 6 0m12 0q3-7 6 0M26 36q4 4 8 0" fill="none" stroke="#8af9bb" stroke-width="2.4" stroke-linecap="round"/></svg></span><b id="botName">{{$bot->name}}</b><span class="ops" id="ops">@foreach($operators ?? [] as $op)<button type="button" class="op" aria-label="{{ $op['name'] }}">@if($op['avatar'])<img src="{{ $op['avatar'] }}" alt="">@else{{ mb_substr($op['name'],0,1) }}@endif<i class="{{ $op['status'] }}"></i><span class="tip">{{ $op['name'] }} · {{ __('users.'.$op['status']) }}@if($op['hours']) · {{ $op['hours'] }}@endif</span></button>@endforeach</span><span id="live" class="connecting" role="status" title="{{ __('ui.socket.reconnecting') }}" aria-label="{{ __('ui.socket.reconnecting') }}" data-connecting="{{ __('ui.socket.reconnecting') }}" data-connected="{{ __('ui.socket.connected') }}" data-unavailable="{{ __('ui.socket.unavailable') }}" data-error="{{ __('ui.socket.access_error') }}"></span><button id="fullscreen" class="head-btn" type="button" aria-label="{{ __('ui.widget.fullscreen') }}" title="{{ __('ui.widget.fullscreen') }}" data-enter="{{ __('ui.widget.fullscreen') }}" data-exit="{{ __('ui.widget.exit_fullscreen') }}"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M8 3H5a2 2 0 0 0-2 2v3m18 0V5a2 2 0 0 0-2-2h-3m0 18h3a2 2 0 0 0 2-2v-3M3 16v3a2 2 0 0 0 2 2h3"/></svg></button><button id="openPage" class="head-btn" type="button" aria-label="{{ __('ui.widget.open_new_page') }}" title="{{ __('ui.widget.open_new_page') }}"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 3h6v6M10 14 21 3M21 14v5a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5"/></svg></button><button id="fresh">{{ __('ui.widget.s35') }}</button><button id="close" aria-label="{{ __('ui.widget.s26') }}">✕</button></header>
<nav><select id="threads" aria-label="{{ __('ui.widget.s27') }}"></select><button id="human">{{ __('ui.widget.s4') }}</button></nav>
@if(config('legal.stores.'.$bot->id.'.organization_id') == $bot->organization_id && $bot->organization_id)
@include('partials.store-account')
@endif
<main id="log"  aria-live="polite"></main>
<section id="rating" hidden aria-live="polite">
    <p>{{ __('inbox.survey') }}</p>
    <div dir="ltr">
        @foreach(range(1,5) as $score)
            <button type="button" data-score="{{ $score }}" aria-pressed="false">{{ $score }}</button>
        @endforeach
    </div>
</section><p id="status" role="status"></p>
<form><div id="voiceInline" hidden role="status"><button type="button" id="voiceCancel" class="voice-act" aria-label="{{ __('ui.widget.s40') }}" title="{{ __('ui.widget.s40') }}"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M18 6 6 18M6 6l12 12"/></svg></button><span class="rec-dot" id="recDot" aria-hidden="true"></span><span class="spinner" id="voiceSpinner" hidden aria-hidden="true"></span><span class="wave" id="voiceWave" aria-hidden="true"></span><span id="voiceLabel" hidden></span><span id="voiceTime" aria-live="off">{{ __('ui.widget.s36') }}</span><button type="button" id="voiceRetry" class="voice-act" hidden aria-label="{{ __('ui.widget.voice_retry_send') }}" title="{{ __('ui.widget.voice_retry_send') }}"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 12a9 9 0 1 0 3-6.7L3 8"/><path d="M3 3v5h5"/></svg></button><button type="button" id="voiceRerecord" class="voice-act" hidden aria-label="{{ __('ui.widget.voice_rerecord') }}" title="{{ __('ui.widget.voice_rerecord') }}"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="9" y="2" width="6" height="12" rx="3"/><path d="M5 10a7 7 0 0 0 14 0"/><path d="M12 19v3"/></svg></button><button type="button" id="voiceStop" class="voice-act" aria-label="{{ __('ui.widget.voice_stop_transcribe') }}" title="{{ __('ui.widget.voice_stop_transcribe') }}"><svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><rect x="7" y="7" width="10" height="10" rx="1.5"/></svg></button><button type="button" id="voiceConfirm" class="voice-act" aria-label="{{ __('ui.widget.voice_send_transcribe') }}" title="{{ __('ui.widget.voice_send_transcribe') }}"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 19V5"/><path d="m5 12 7-7 7 7"/></svg></button></div><textarea rows="1" aria-label="{{ __('ui.widget.s28') }}" placeholder="{{ __('ui.widget.s29') }}" required minlength="2" maxlength="1000" autocomplete="off"></textarea><button id="send" class="icon-btn" aria-label="{{ __('ui.widget.s30') }}" title="{{ __('ui.widget.s31') }}"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" style="transform:scaleX(-1)"><path d="M22 2 11 13"/><path d="M22 2 15 22l-4-9-9-4Z"/></svg></button><button type="button" id="mic" class="icon-btn" aria-label="{{ __('ui.widget.s32') }}" title="{{ __('ui.widget.s33') }}"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="9" y="2" width="6" height="12" rx="3"/><path d="M5 10a7 7 0 0 0 14 0"/><path d="M12 19v3"/></svg></button></form>
<footer>{{ __('ui.widget.s42') }} @if($bot->dadras){{ __('ui.widget.legal_advice') }}@endif</footer>
<script src="/markdown.js"></script>
<script>
const el=id=>document.getElementById(id),box=el('log'),field=document.querySelector('form textarea'),sendBtn=el('send'),state=el('status'),menu=el('threads'),human=el('human'),welcome=@js($bot->welcome),endpoint='/api/widget/{{$bot->id}}';
let key=Array.from(crypto.getRandomValues(new Uint8Array(32)),v=>v.toString(16).padStart(2,'0')).join('');
// A store account may change on a shared browser. Store chat keys only for anonymous widgets.
if(!el('orders'))try{key=localStorage.getItem(endpoint)||key;localStorage.setItem(endpoint,key)}catch{}
let chat='',pending=false,fresh=false,version=0,last='',mode='bot';
function node(tag,text,root){const n=document.createElement(tag);n.textContent=text;root.append(n);return n}
// Only http(s) or same-origin paths may load as media; a stored file:// or
// Windows path must never reach img/video src (browser Security Error).
const safeMediaUrl=u=>/^(https?:\/\/|\/(?!\/))/.test(u||'')?u:'';
function greet(){box.replaceChildren();const a=node('article','',box);a.className='md';a.innerHTML=dadbanMarkdown(welcome)}
let current=null,draftRaw='',draftShown=0,draftTimer=0;
const robotSvg='<svg viewBox="0 0 60 60" aria-hidden="true"><path d="M30 17V8" stroke="#fff9ed" stroke-width="3"/><circle fill="#93f1bc" cx="30" cy="7" r="4"/><rect x="7" y="15" width="46" height="36" rx="17" fill="#fff9ed"/><rect x="12" y="21" width="36" height="23" rx="12" fill="#063829"/><path d="M18 32q3-7 6 0m12 0q3-7 6 0M26 36q4 4 8 0" fill="none" stroke="#8af9bb" stroke-width="2.4" stroke-linecap="round"/></svg>';
function typingHead(){return '<span class="bot-mini">'+robotSvg+'</span><span class="typing-txt">'+@json(__('ui.widget.s43'))+'</span><span class="dots" aria-hidden="true"><i></i><i></i><i></i></span>'}
function showTyping(){
 if(el('typing')||el('draft'))return;
 const a=node('article','',box);a.id='typing';a.className='typing';a.setAttribute('aria-label',@json(__('ui.widget.s43')));a.innerHTML=typingHead();
 box.scrollTop=box.scrollHeight;
}
function hideTyping(){el('typing')?.remove()}
const rating=el('rating');
for(const choice of rating.querySelectorAll('button')){
 choice.onclick=async()=>{
  const id=chat;
  if(!id||pending)return;
  for(const item of rating.querySelectorAll('button'))item.disabled=true;
  try{
   await api('/csat',{chat:id,score:Number(choice.dataset.score)});
   if(chat===id)await refresh();
  }catch(e){if(chat===id)state.textContent=e.message}
  finally{for(const item of rating.querySelectorAll('button'))item.disabled=false}
 }
}


function embedUrl(u,start){
 try{const url=new URL(u);
  if(/(^|\.)youtube\.com$/.test(url.hostname)){const id=url.searchParams.get('v')||url.pathname.split('/').filter(Boolean).pop();if(id)return 'https://www.youtube-nocookie.com/embed/'+encodeURIComponent(id)+'?start='+Math.floor(start||0)}
  if(url.hostname==='youtu.be'){const id=url.pathname.split('/').filter(Boolean)[0];if(id)return 'https://www.youtube-nocookie.com/embed/'+encodeURIComponent(id)+'?start='+Math.floor(start||0)}
  if(/(^|\.)aparat\.com$/.test(url.hostname)){const id=url.pathname.split('/').filter(Boolean).pop();if(id)return 'https://www.aparat.com/video/video/embed/videohash/'+encodeURIComponent(id)+'/vt/frame'}
 }catch{}
 return '';
}
// Render the topic media inside the chat itself: image/infographic
// inline, uploaded video playable inline, external video embedded
// when the host supports it. The article/tutorial card stays below.
function inlineMedia(media,card){
 if(!media)return false;
 const frame=node('div','',card);frame.className='media-frame';
 if(media.type==='external_video'){
  const embed=embedUrl(media.video_url||'',media.start||0);
  if(embed){const f=document.createElement('iframe');f.src=embed;f.title=media.title||'';f.loading='lazy';f.allow='accelerometer; autoplay; encrypted-media; picture-in-picture';f.allowFullscreen=true;frame.append(f);return true}
  frame.remove();return false;
 }
 if(media.type==='video'&&safeMediaUrl(media.video_url)){
  const v=document.createElement('video');v.controls=true;v.playsInline=true;v.preload='metadata';
  if(safeMediaUrl(media.frame_url))v.poster=safeMediaUrl(media.frame_url);
  v.src=safeMediaUrl(media.video_url)+'#t='+(media.start||0)+(media.end?','+media.end:'');
  v.title=media.title||'';frame.append(v);return true;
 }
 if(safeMediaUrl(media.image_url)){
  const img=document.createElement('img');img.src=safeMediaUrl(media.image_url);img.alt=media.title||'';img.loading='lazy';frame.append(img);
  for(const part of (media.parts||[])){
   if(part.x==null||part.y==null)continue;
   const mark=node('span','',frame);mark.className='media-mark';mark.title=part.name||'';
   mark.style.left=(part.x*100)+'%';mark.style.top=(part.y*100)+'%';
   mark.style.width=((part.w||0.12)*100)+'%';mark.style.height=((part.h||0.12)*100)+'%';
  }
  return true;
 }
 frame.remove();return false;
}
function mediaGuide(m,a){
 if(!@js((bool) ($bot->show_sources ?? true))||!m.refs)return;
 const seen=new Set();
 for(const r of m.refs){
  if(r.link_url&&/^https?:\/\//i.test(r.link_url)&&!seen.has('link:'+r.link_url)){
   seen.add('link:'+r.link_url);
   const card=node('figure','',a);card.className='media-guide';
   node('h4',(r.link_label||'')+' — '+(r.title||''),card);
   if(inlineMedia(r.media,card))seen.add((r.media.image_url||r.media.video_url||'')+'@'+(r.media.start??''));
   const cap=node('figcaption','',card);cap.textContent=r.text||'';
   const link=node('a',r.link_label||r.link_url,card);link.href=r.link_url;link.target='_blank';link.rel='noopener noreferrer';link.className='card-link';
  }
  const media=r.media;if(!media)continue;
  const key=(media.image_url||media.video_url||'')+'@'+(media.start??'');
  if(seen.has(key))continue;seen.add(key);
  const fig=node('figure','',a);fig.className='media-guide';
  node('h4',@json(__('media.guide_title'))+' — '+(media.title||r.title||''),fig);
  inlineMedia(media,fig);
  const cap=node('figcaption','',fig);
  const parts=(media.parts||[]).map(p=>p.name+(p.location?' ('+p.location+')':'')).join('، ');
  cap.textContent=parts;
  if(media.type!=='video'&&media.type!=='external_video'&&safeMediaUrl(media.image_url)){
   const btn=node('button',@json(__('media.open_image')),fig);btn.type='button';
   btn.onclick=()=>{
    const d=document.createElement('dialog');d.className='media-dialog';
    const big=document.createElement('img');big.src=safeMediaUrl(media.image_url);big.alt=media.title||r.title||'';d.append(big);
    const c=node('button',@json(__('media.close')),d);c.type='button';c.onclick=()=>d.close();
    d.onclose=()=>d.remove();document.body.append(d);d.showModal();
   };
  }
 }
}

function draw(data){
current=data;
rating.hidden=fresh||data.chat?.status!=='resolved';
if(!rating.hidden){
 for(const item of rating.querySelectorAll('button')){
  item.setAttribute('aria-pressed',String(Number(item.dataset.score)===Number(data.chat.csat)));
 }
}
if(data.chat && data.messages.at(-1)?.role!=='user')state.textContent='';
menu.replaceChildren(new Option(@json(__('ui.widget.s1')),''));
for(const t of data.threads)menu.add(new Option(t.title,t.id));
if(fresh){menu.value='';return}
chat=data.chat?.id||'';menu.value=chat;mode=data.chat?.state||'bot';
human.disabled=mode!=='bot';el('ops').classList.toggle('show',mode!=='bot');el('botName').hidden=mode!=='bot';human.textContent=mode==='waiting'?@json(__('ui.widget.s2')):mode==='human'?@json(__('ui.widget.s3')):@json(__('ui.widget.s4'));
const mark=chat+'-'+mode+'-'+data.messages.map(message=>message.id).join(',');
if(mark===last)return;last=mark;greet();
for(const m of data.messages){
const a=node('article','',box);a.className=m.role+(m.role==='user'?'':' md');
if(m.role==='user')a.textContent=m.body;else a.innerHTML=dadbanMarkdown((m.role==='human'?@json(__('ui.widget.s5')):'')+m.body);
mediaGuide(m,a);
if(@js((bool) ($bot->show_sources ?? true))&&m.refs&&m.refs.length){const wrap=node('details','',a);wrap.className='cites';const count=String(m.refs.length).replace(/\d/g,d=>'۰۱۲۳۴۵۶۷۸۹'[d]);node('summary',@json(__('ui.muchat.cite_sources_count')).replace(':count',count),wrap);const list=node('div','',wrap);list.className='cite-list';
m.refs.forEach((r,i)=>{const art=(r.text||'').match(/ماده\s*[0-9۰-۹]+/);const vtime=r.media&&r.media.start!=null?' — '+@json(__('media.video_at'))+' '+String(Math.floor(r.media.start/60)).padStart(2,'0')+':'+String(Math.floor(r.media.start%60)).padStart(2,'0'):'';const label='['+(i+1)+'] '+(r.tutorial_id?@json(__('media.tutorial_label'))+' — ':'')+(r.title||'')+(r.source?' — '+r.source:'')+(art?' — '+art[0]:'')+vtime;
const item=node('details','',list);item.className='cite-item';node('summary',label,item);node('p',r.text||'',item);
if(/^https?:\/\//i.test(r.url||'')){const link=node('a',@json(__('ui.muchat.cite_open')),item);link.href=r.url;link.target='_blank';link.rel='noopener noreferrer';link.title=@json(__('ui.muchat.cite_open'))}
else{const b=node('button',@json(__('ui.muchat.cite_chunk')),item);b.type='button';b.onclick=()=>{const d=document.createElement('dialog');node('strong',label,d);node('p',r.text||'',d);const c=node('button',@json(__('ui.muchat.cite_close')),d);c.onclick=()=>d.close();d.onclose=()=>d.remove();document.body.append(d);d.showModal()}}})}
}
if(mode==='bot'&&data.messages.at(-1)?.role==='user')showTyping();
const end=box.lastElementChild;
if(end)box.scrollTop=end.offsetHeight>box.clientHeight-30?end.offsetTop-box.offsetTop-10:box.scrollHeight
}
async function api(path='',payload){
const res=await fetch(endpoint+path,{method:payload?'POST':'GET',headers:{Authorization:'Bearer '+key,Accept:'application/json','Content-Type':'application/json'},body:payload?JSON.stringify(payload):undefined});
if(!res.ok)throw Error(res.status===429?@json(__('ui.widget.s8')):@json(__('ui.widget.s9')));return res.json()
}
async function refresh(){
 const v=version, requested=chat;
 const data=await api(requested?'?chat='+requested:'');
 if(v!==version || requested!==chat)return;
 if(current?.chat?.id===data.chat?.id && (current?.messages.at(-1)?.id??0)>(data.messages.at(-1)?.id??0))return;
 draw(data);
}
let retryRequest;
async function submit(isHuman){
const text=isHuman?@json(__('ui.widget.s10')):field.value.trim();
if(text.length<2||(!isHuman&&pending))return;
if(!isHuman && el('orders') && /سفارش(?:م|‌هایم)|(?:پیگیری|وضعیت|رهگیری)\s*سفارش|سفارش\s*(?:شماره\s*)?[۰-۹0-9٠-٩]/u.test(text) && !/لغو|مرجوع|پشتیبان|اپراتور/.test(text)){
 const account=el('orders');
 account.open=true;
 const number=text.match(/[۰-۹0-9٠-٩]{1,15}/u)?.[0]||'';
 el('order-id').value=number;
 if(el('order-tools').hidden)el('account-login').click();
 else el('order-search').click();
 field.value='';grow();
 return;
}
const v=++version;pending=true;sendBtn.disabled=true;human.disabled=true;state.textContent='';if(!isHuman&&mode==='bot')showTyping();
try{
const payload={text,chat:chat||null,human:isHuman,external:true};
const fingerprint=JSON.stringify(payload);
if(retryRequest?.fingerprint!==fingerprint)retryRequest={fingerprint,id:crypto.randomUUID()};
const outgoing=retryRequest;
const res=await api('',{...payload,request_id:outgoing.id});
if(retryRequest===outgoing)retryRequest=null;
if(v!==version)return;
chat=res.id;fresh=false;if(!isHuman){field.value='';grow()}await refresh();
if(v===version){
state.textContent=res.pending && current?.messages.at(-1)?.id===res.pending?@json(__('ui.widget.s12')):'';
if(res.pending)setTimeout(()=>{if(v===version&&current?.messages.at(-1)?.id===res.pending)refresh().then(()=>{if(current?.messages.at(-1)?.id===res.pending)state.textContent=@json(__('ui.widget.s13'))})},60000);
}
}catch(e){if(v===version){hideTyping();state.textContent=e.message}}
finally{if(v===version){pending=false;sendBtn.disabled=false;human.disabled=mode!=='bot'}}
}
// Voice dictation inside the composer, like Telegram/WhatsApp/ChatGPT:
// record inline -> loading inline -> transcript lands in the text box
// (editable, auto-grown) and is NOT sent until the user presses send.
// The recording is decoded to mono 16kHz PCM16 WAV in the browser; the
// server only transcribes it (audio is not stored, no message is created).
const micBtn=el('mic'),voiceInline=el('voiceInline'),voiceTime=el('voiceTime'),voiceWave=el('voiceWave'),voiceLabel=el('voiceLabel'),recDot=el('recDot'),voiceSpinner=el('voiceSpinner'),voiceStop=el('voiceStop'),voiceConfirm=el('voiceConfirm'),voiceRetry=el('voiceRetry'),voiceRerecord=el('voiceRerecord'),voiceCancel=el('voiceCancel');
for(let i=0;i<22;i++){const bar=document.createElement('i');bar.style.animationDelay=(i*0.055)+'s';voiceWave.append(bar)}
let recorder=null,micStream=null,voiceChunks=[],voiceBlob=null,voiceWav=null,voiceDiscard=false,voiceBusy=false,sendAfterVoice=false,recStarted=0,recTimer=0,stopMode='transcribe';
let analyserCtx=null,analyser=null,waveRaf=0;
function startWave(){
 // Live mic-level waveform (WebAudio analyser); CSS bars are the fallback.
 try{
  const AudioCtx=window.AudioContext||window.webkitAudioContext;if(!AudioCtx)return;
  analyserCtx=new AudioCtx();analyser=analyserCtx.createAnalyser();analyser.fftSize=256;analyser.smoothingTimeConstant=.72;
  analyserCtx.createMediaStreamSource(micStream).connect(analyser);
  const data=new Uint8Array(analyser.frequencyBinCount),bars=[...voiceWave.children];
  voiceWave.classList.add('live');
  const tick=()=>{
   if(!analyser)return;
   analyser.getByteFrequencyData(data);
   bars.forEach((bar,i)=>{
    const bin=2+Math.floor(Math.pow(i/bars.length,1.35)*(data.length*.62));
    const level=Math.max(data[bin]||0,(data[bin+1]||0)*.8)/255;
    bar.style.height=Math.max(7,Math.min(100,7+level*115))+'%';
   });
   waveRaf=requestAnimationFrame(tick);
  };tick();
 }catch{analyser=null}
}
function stopWave(freeze){
 cancelAnimationFrame(waveRaf);waveRaf=0;
 if(analyserCtx)analyserCtx.close().catch(()=>{});
 analyserCtx=null;analyser=null;
 if(!freeze){voiceWave.classList.remove('live');for(const bar of voiceWave.children)bar.style.height=''}
}
function stopMicTracks(){if(micStream){micStream.getTracks().forEach(t=>t.stop());micStream=null}}
function fmtTime(sec){const m=String(Math.floor(sec/60)).padStart(2,'0'),s=String(Math.floor(sec%60)).padStart(2,'0');return (m+':'+s).replace(/\d/g,d=>@json(__('ui.widget.s14'))[d])}
function voiceUi(mode){
 // mode: idle | recording | ready | transcribing | error
 const active=mode!=='idle';
 voiceInline.hidden=!active;field.hidden=active;sendBtn.hidden=active;micBtn.hidden=active;
 recDot.hidden=mode!=='recording';
 voiceWave.hidden=!(mode==='recording'||mode==='ready');
 voiceTime.hidden=!(mode==='recording'||mode==='ready'||mode==='error');
 voiceSpinner.hidden=mode!=='transcribing';
 voiceLabel.hidden=!(mode==='transcribing'||mode==='error');
 voiceStop.hidden=mode!=='recording';
 voiceConfirm.hidden=!(mode==='recording'||mode==='ready');
 voiceRetry.hidden=mode!=='error';
 voiceRerecord.hidden=!(mode==='ready'||mode==='error');
 voiceCancel.hidden=!active;
 if(mode==='transcribing')voiceLabel.textContent=@json(__('ui.widget.s23'));
}
function resetVoice(){
clearInterval(recTimer);recTimer=0;stopWave(false);stopMicTracks();recorder=null;voiceChunks=[];voiceBlob=null;voiceWav=null;voiceDiscard=false;voiceBusy=false;sendAfterVoice=false;
voiceTime.textContent=fmtTime(0);voiceUi('idle');
}
async function startRecording(){
if(pending||voiceBusy){state.textContent=@json(__('ui.widget.s16'));return}
if(!window.isSecureContext){state.textContent=@json(__('ui.widget.s17'));return}
if(!navigator.mediaDevices?.getUserMedia||!window.MediaRecorder){state.textContent=@json(__('ui.widget.s18'));return}
try{micStream=await navigator.mediaDevices.getUserMedia({audio:{echoCancellation:true,noiseSuppression:true,autoGainControl:true,channelCount:{ideal:1}}})}
catch(e){
 // Older browsers may reject the constraints; plain audio still records.
 if(e?.name==='OverconstrainedError'){try{micStream=await navigator.mediaDevices.getUserMedia({audio:true})}catch{state.textContent=@json(__('ui.widget.s19'));return}}
 else{state.textContent=@json(__('ui.widget.s19'));return}
}
voiceChunks=[];voiceBlob=null;voiceWav=null;voiceDiscard=false;sendAfterVoice=false;stopMode='transcribe';state.textContent='';
recorder=new MediaRecorder(micStream);
recorder.ondataavailable=e=>{if(e.data.size)voiceChunks.push(e.data)};
recorder.onstop=()=>{
clearInterval(recTimer);recTimer=0;stopMicTracks();
const blob=new Blob(voiceChunks,{type:recorder.mimeType||'audio/webm'});recorder=null;voiceChunks=[];
if(voiceDiscard){resetVoice();state.textContent='';field.focus();return}
if(!blob.size){resetVoice();state.textContent=@json(__('ui.widget.s20'));return}
voiceBlob=blob;
transcribeVoice(stopMode==='send');
};
voiceUi('recording');voiceTime.textContent=fmtTime(0);startWave();
recStarted=Date.now();recorder.start(250);
recTimer=setInterval(()=>{
const sec=(Date.now()-recStarted)/1000;voiceTime.textContent=fmtTime(Math.min(sec,120));
if(sec>=120&&recorder?.state==='recording')recorder.stop();
},250);
}
function cancelVoice(){
if(recorder?.state==='recording'){voiceDiscard=true;recorder.stop();return}
resetVoice();state.textContent='';field.focus();
}
async function encodeWav16k(blob){
const AudioCtx=window.AudioContext||window.webkitAudioContext;
if(!AudioCtx)throw Error(@json(__('ui.widget.s22')));
const ctx=new AudioCtx();
try{
const decoded=await ctx.decodeAudioData(await blob.arrayBuffer());
const frames=Math.max(1,Math.ceil(decoded.duration*16000));
const offline=new OfflineAudioContext(1,frames,16000);
const source=offline.createBufferSource();source.buffer=decoded;source.connect(offline.destination);source.start();
const rendered=await offline.startRendering();
let samples=rendered.getChannelData(0);
// Gently lift quiet recordings before encoding; loud recordings pass
// through untouched. Silence trimming was A/B-tested against TinyASR and
// hurt word onsets, so it is deliberately not done.
{
 let peak=0;for(let i=0;i<samples.length;i++)peak=Math.max(peak,Math.abs(samples[i]));
 if(peak>0.02&&peak<0.5){
  const gain=Math.min(0.89/peak,4),lifted=new Float32Array(samples.length);
  for(let i=0;i<samples.length;i++)lifted[i]=samples[i]*gain;
  samples=lifted;
 }
}
const buffer=new ArrayBuffer(44+samples.length*2),view=new DataView(buffer);
const writeText=(offset,text)=>{for(let i=0;i<text.length;i++)view.setUint8(offset+i,text.charCodeAt(i))};
writeText(0,'RIFF');view.setUint32(4,36+samples.length*2,true);writeText(8,'WAVE');writeText(12,'fmt ');
view.setUint32(16,16,true);view.setUint16(20,1,true);view.setUint16(22,1,true);
view.setUint32(24,16000,true);view.setUint32(28,32000,true);view.setUint16(32,2,true);view.setUint16(34,16,true);
writeText(36,'data');view.setUint32(40,samples.length*2,true);
for(let i=0;i<samples.length;i++){
const clamped=Math.max(-1,Math.min(1,samples[i]));
view.setInt16(44+i*2,clamped<0?clamped*32768:clamped*32767,true);
}
return new Blob([buffer],{type:'audio/wav'});
}finally{ctx.close().catch(()=>{})}
}
async function transcribeVoice(sendAfter=false){
if(!voiceBlob||voiceBusy)return;
sendAfterVoice=sendAfter;voiceBusy=true;voiceUi('transcribing');state.textContent='';
try{
if(!voiceWav)voiceWav=await encodeWav16k(voiceBlob);
const wav=voiceWav;
const form=new FormData();
form.append('audio',wav,'voice.wav');
if(chat)form.append('chat',chat);
const res=await fetch(endpoint+'/voice',{method:'POST',headers:{Authorization:'Bearer '+key,Accept:'application/json'},body:form});
const data=await res.json().catch(()=>({}));
if(!res.ok)throw Error(data.message||(res.status===429?@json(__('ui.widget.s8')):@json(__('ui.widget.s24'))));
const transcript=(data.transcript||'').trim();
if(!transcript)throw Error(@json(__('ui.widget.s24')));
resetVoice();
// Stop: transcript lands in the box for editing. Send: transcribe and send together.
field.value=(field.value.trim()?field.value.trim()+' ':'')+transcript;
field.value=field.value.slice(0,1000);grow();
if(sendAfter){submit(false);return}
field.focus();
field.setSelectionRange(field.value.length,field.value.length);
state.textContent=@json(__('ui.widget.s44'));
}catch(e){
voiceBusy=false;voiceUi('error');voiceLabel.textContent=e.message;state.textContent='';
}
}
micBtn.onclick=startRecording;
voiceStop.onclick=()=>{if(recorder?.state==='recording'){stopMode='transcribe';recorder.stop()}};
voiceConfirm.onclick=()=>{
 if(recorder?.state==='recording'){stopMode='send';recorder.stop();return}
 if(voiceBlob)transcribeVoice(true);
};
voiceCancel.onclick=cancelVoice;
voiceRetry.onclick=()=>{if(voiceBlob)transcribeVoice(sendAfterVoice)};
voiceRerecord.onclick=()=>{resetVoice();startRecording()};
function change(id){retryRequest=null;cancelVoice();current=null;rating.hidden=true;version++;fresh=!id;chat=id;last='';pending=false;mode='bot';human.disabled=false;human.textContent=@json(__('ui.widget.s4'));sendBtn.disabled=false;state.textContent='';menu.value=id;greet();if(id)refresh().catch(e=>state.textContent=e.message);field.focus()}
menu.onchange=()=>change(menu.value);el('fresh').onclick=()=>change('');human.onclick=()=>submit(true);
function grow(){field.style.height='auto';field.style.height=Math.min(field.scrollHeight,132)+'px';field.style.overflowY=field.scrollHeight>132?'auto':'hidden'}
field.addEventListener('input',grow);grow();
field.addEventListener('keydown',e=>{if(e.key==='Enter'&&!e.shiftKey&&!e.isComposing){e.preventDefault();submit(false)}});
document.querySelector('form').onsubmit=e=>{e.preventDefault();submit(false)};

el('openPage').onclick=()=>window.open(location.href,'_blank','noopener');
const fsBtn=el('fullscreen');
function fsLabel(){const on=!!document.fullscreenElement;fsBtn.title=on?fsBtn.dataset.exit:fsBtn.dataset.enter;fsBtn.setAttribute('aria-label',fsBtn.title)}
fsBtn.onclick=async()=>{
 try{
  if(document.fullscreenElement)await document.exitFullscreen();
  else await document.documentElement.requestFullscreen();
 }catch{parent.postMessage('dadban:fullscreen','*')}
 fsLabel();
};
document.addEventListener('fullscreenchange',fsLabel);fsLabel();
el('close').onclick=()=>parent.postMessage('dadban:close','*');
document.onkeydown=e=>{if(e.key==='Escape'&&!document.querySelector('dialog[open]'))el('close').click()};
addEventListener('message',e=>{
 if(e.source!==parent)return;
 if(e.data?.type==='dadban:open'){if(e.data.prompt)field.value=e.data.prompt;field.focus()}
 if(e.data?.type==='dadban:logout'&&!el('orders'))parent.postMessage('dadban:ready','*');
});
greet();refresh().catch(e=>state.textContent=e.message);parent.postMessage('dadban:ready','*');
window.chatHandlers={
delta:event=>{
if(chat!==event.id||mode!=='bot'||current?.messages.at(-1)?.id!==event.turn)return;
let draft=el('draft');
if(!draft){
 state.textContent='';
 draft=el('typing')||node('article','',box);
 draft.id='draft';draft.className='md';draft.removeAttribute('aria-label');
 draft.innerHTML='<div class="draft-head">'+typingHead()+'</div><div class="draft-body"></div>';
 draftRaw='';draftShown=0;box.scrollTop=box.scrollHeight;
}
draftRaw+=event.text;
if(!draftTimer)draftTimer=setInterval(()=>{
 const step=Math.max(2,Math.ceil((draftRaw.length-draftShown)/18));
 draftShown=Math.min(draftRaw.length,draftShown+step);
 const d=el('draft');if(!d){clearInterval(draftTimer);draftTimer=0;return}
 const body=d.querySelector('.draft-body');if(body)body.innerHTML=dadbanMarkdown(draftRaw.slice(0,draftShown));
 box.scrollTop=box.scrollHeight;
 if(draftShown>=draftRaw.length){clearInterval(draftTimer);draftTimer=0}
},28);
},
visitor:key,status:state=>{const d=el('live');d.className=state;d.title=d.dataset[state]||'';d.setAttribute('aria-label',d.title)},
sync:()=>refresh().catch(()=>{}),
update:event=>{
 if(!chat||current?.chat?.id!==chat||!event.messages||event.chat.id!==chat){if(!fresh)refresh().catch(()=>{});return}
 const next=event.messages.filter(m=>m.id>(current.messages.at(-1)?.id??0));
 if(!next.length && event.chat.state===current.chat?.state&&event.chat.status===current.chat?.status&&event.chat.csat===current.chat?.csat)return;
 draw({chat:event.chat,threads:[event.chat,...current.threads.filter(t=>t.id!==chat)],messages:[...current.messages,...next]})
}
}
</script>
@include('socket')</html>
