<!doctype html><html lang="fa" dir="rtl"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><link rel="stylesheet" href="/base.css"><title>{{$bot->name}}</title>
<style>html{direction:rtl}body{--brand:{{$bot->color}};direction:rtl;text-align:start;display:flex;flex-direction:column;height:100dvh;font-size:14px;background:#f5f8f6;overflow:hidden}header,nav,form{display:flex;align-items:center;gap:6px;padding:10px 14px;background:white}header{color:white;background:var(--brand);padding:14px}.bot-avatar{width:42px;height:42px;border-radius:50%;background:#fff3;display:grid;place-items:center;flex:0 0 auto}.bot-avatar svg{width:30px;height:30px}header b{font-size:18px;flex:1;min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;text-align:start}#live{white-space:nowrap;font-size:12px}button{padding:6px 10px;font-size:13px;border-radius:10px}header button{background:#0002;color:white;white-space:nowrap}nav button{background:#ebf2ee;color:#135242;white-space:nowrap}select{flex:1;min-width:0;padding:4px;font-size:12px;text-align:start}main{overflow-y:auto;overflow-x:hidden;flex:1;padding:16px;scrollbar-width:thin;display:flex;flex-direction:column}article{align-self:flex-start;padding:12px 15px;background:white;border:1px solid #e0e9e4;margin-bottom:12px;max-width:94%;border-radius:18px;border-end-start-radius:4px;overflow-wrap:anywhere;text-align:start}.md p{margin:0 0 8px}.md p:last-child{margin:0}.md ul,.md ol{margin:4px 0;padding-inline-start:22px}.md h3,.md h4,.md h5,.md h6{margin:10px 0 6px;font-size:15px}.md code{background:#eef3f0;padding:1px 5px;border-radius:6px;font-size:12px;unicode-bidi:isolate}.md pre{direction:ltr;background:#10231c;color:#e8f5ee;padding:10px;border-radius:10px;overflow:auto;text-align:left}.md pre code{background:none;color:inherit;padding:0}.md table{border-collapse:collapse;width:100%;font-size:12px;margin:6px 0}.md th,.md td{border:1px solid #dbe4df;padding:5px 8px;text-align:start}.md hr{border:0;border-top:1px solid #dbe4df}.user{align-self:flex-end;background:var(--brand);color:white;border-radius:18px;border-end-end-radius:4px;width:fit-content}.system{background:#fff5da}.cites{border-top:1px solid #dbe4df;margin-top:10px;padding-top:8px;font-size:12px}.cites>summary{display:flex;align-items:center;gap:6px}.cite-list{display:grid;gap:6px;margin-top:8px}.cite-item{border:1px solid #dbe4df;border-radius:10px;padding:7px 9px;margin:0;background:#f8fbf9}.cite-item summary{line-height:1.8}.cite-item p{margin:7px 0;line-height:1.9}.cites a,.cites button{text-align:start;background:none;border:0;padding:2px 0;color:#155746;font-weight:650;cursor:pointer}dialog{max-width:min(640px,92vw);border:1px solid #dbe4df;border-radius:14px;line-height:1.9;text-align:start}summary{cursor:pointer;color:#155746;font-weight:650}details{border-top:1px solid #dbe4df;margin-top:10px;padding-top:8px;font-size:12px}a{text-decoration:underline}footer{background:white;padding:0 14px 10px;font-size:11px;text-align:start}footer label{display:flex;align-items:center;gap:7px;font-size:12px;margin:0 0 4px}footer input[type=checkbox]{flex:0 0 auto;margin:0}form{padding:10px 12px}form textarea{flex:1;min-width:0;text-align:start;resize:none;overflow-y:hidden;max-height:132px;line-height:1.7;padding:9px 12px;border:1px solid #dbe4df;border-radius:14px;font:inherit;font-size:16px}form{align-items:flex-end}#status{margin:0 14px;font-size:12px;text-align:start}#status:empty{display:none}form button{padding:10px}.icon-btn{display:inline-flex;align-items:center;justify-content:center;width:42px;height:42px;padding:0;border-radius:50%;flex:0 0 auto}.icon-btn svg{width:20px;height:20px}#send{background:var(--brand);color:white}#mic{background:#ebf2ee;color:#135242}#status{color:#135242;padding:4px 0}input,textarea{font-size:16px}small{display:block}[hidden]{display:none!important}#voice{display:flex;align-items:center;gap:6px;padding:8px 12px;background:#ebf2ee}#voice audio{direction:ltr;flex:1;min-width:0;height:36px}#voiceTime{font-variant-numeric:tabular-nums;white-space:nowrap}.rec{color:#b3261e;font-weight:700}@media(max-width:420px){header{padding:12px;gap:5px}.bot-avatar{width:36px;height:36px}header b{font-size:16px}#live{font-size:11px}header button{padding:6px 8px}main{padding:12px}article{max-width:96%}}header button,nav button,nav select,form button{min-height:44px}header button,form button{min-width:44px}header,nav{gap:8px}header strong{overflow:hidden;text-overflow:ellipsis;white-space:nowrap}nav select,form textarea{min-width:0}button:focus-visible,select:focus-visible{outline:3px solid #c88200;outline-offset:2px}
@media(max-width:360px){header{padding:8px;gap:4px}.bot-avatar{display:none}nav,form{padding:8px}}
#rating{background:white;padding:8px;text-align:center;border-top:1px solid #d9e5e0}
#rating p{margin:0 0 4px;font-size:13px}
#rating button{width:44px;height:44px;background:#edf4f1;color:#144338;margin:0 2px}
#rating button[aria-pressed=true]{background:#18564c;color:white}
</style>
<header><span class="bot-avatar" aria-hidden="true"><svg viewBox="0 0 60 60"><path d="M30 17V8" stroke="#fff9ed" stroke-width="3"/><circle fill="#93f1bc" cx="30" cy="7" r="4"/><rect x="3" y="27" width="54" height="16" rx="6" fill="#86dcae"/><rect x="7" y="15" width="46" height="36" rx="17" fill="#fff9ed"/><rect x="12" y="21" width="36" height="23" rx="12" fill="#063829"/><path d="M18 32q3-7 6 0m12 0q3-7 6 0M26 36q4 4 8 0" fill="none" stroke="#8af9bb" stroke-width="2.4" stroke-linecap="round"/></svg></span><b>{{$bot->name}}</b><span id="live">{{ __('ui.widget.s34') }}</span><button id="fresh">{{ __('ui.widget.s35') }}</button><button id="close" aria-label="{{ __('ui.widget.s26') }}">✕</button></header>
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
<div id="voice" hidden><span id="voiceTime" aria-live="off">{{ __('ui.widget.s36') }}</span><audio id="voicePreview" controls hidden></audio><button type="button" id="voiceStop">{{ __('ui.widget.s37') }}</button><button type="button" id="voiceSend" hidden>{{ __('ui.widget.s38') }}</button><button type="button" id="voiceRetry" hidden>{{ __('ui.widget.s39') }}</button><button type="button" id="voiceCancel">{{ __('ui.widget.s40') }}</button></div>
<form><textarea rows="1" aria-label="{{ __('ui.widget.s28') }}" placeholder="{{ __('ui.widget.s29') }}" required minlength="2" maxlength="1000" autocomplete="off"></textarea><button id="send" class="icon-btn" aria-label="{{ __('ui.widget.s30') }}" title="{{ __('ui.widget.s31') }}"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" style="transform:scaleX(-1)"><path d="M22 2 11 13"/><path d="M22 2 15 22l-4-9-9-4Z"/></svg></button><button type="button" id="mic" class="icon-btn" aria-label="{{ __('ui.widget.s32') }}" title="{{ __('ui.widget.s33') }}"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="9" y="2" width="6" height="12" rx="3"/><path d="M5 10a7 7 0 0 0 14 0"/><path d="M12 19v3"/></svg></button></form>
<footer><label><input type="checkbox" id="external" checked> {{ __('ui.widget.s41') }}</label>{{ __('ui.widget.s42') }} @if($bot->dadras){{ __('ui.widget.legal_advice') }}@endif</footer>
<script src="/markdown.js"></script>
<script>
const el=id=>document.getElementById(id),box=el('log'),field=document.querySelector('form textarea'),sendBtn=el('send'),state=el('status'),menu=el('threads'),human=el('human'),welcome=@js($bot->welcome),endpoint='/api/widget/{{$bot->id}}';
let key=Array.from(crypto.getRandomValues(new Uint8Array(32)),v=>v.toString(16).padStart(2,'0')).join('');
// A store account may change on a shared browser. Store chat keys only for anonymous widgets.
if(!el('orders'))try{key=localStorage.getItem(endpoint)||key;localStorage.setItem(endpoint,key)}catch{}
let chat='',pending=false,fresh=false,version=0,last='',mode='bot';
function node(tag,text,root){const n=document.createElement(tag);n.textContent=text;root.append(n);return n}
function greet(){box.replaceChildren();const a=node('article','',box);a.className='md';a.innerHTML=dadbanMarkdown(welcome)}
let current=null,draftRaw='',draftShown=0,draftTimer=0;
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
human.disabled=mode!=='bot';human.textContent=mode==='waiting'?@json(__('ui.widget.s2')):mode==='human'?@json(__('ui.widget.s3')):@json(__('ui.widget.s4'));
const mark=chat+'-'+mode+'-'+data.messages.map(message=>message.id).join(',');
if(mark===last)return;last=mark;greet();
for(const m of data.messages){
const a=node('article','',box);a.className=m.role+(m.role==='user'?'':' md');
if(m.role==='user')a.textContent=m.body;else a.innerHTML=dadbanMarkdown((m.role==='human'?@json(__('ui.widget.s5')):'')+m.body);
if(@js((bool) ($bot->show_sources ?? true))&&m.refs&&m.refs.length){const wrap=node('details','',a);wrap.className='cites';const count=String(m.refs.length).replace(/\d/g,d=>'۰۱۲۳۴۵۶۷۸۹'[d]);node('summary',@json(__('ui.muchat.cite_sources_count')).replace(':count',count),wrap);const list=node('div','',wrap);list.className='cite-list';
m.refs.forEach((r,i)=>{const art=(r.text||'').match(/ماده\s*[0-9۰-۹]+/);const label='['+(i+1)+'] '+(r.title||'')+(r.source?' — '+r.source:'')+(art?' — '+art[0]:'');
const item=node('details','',list);item.className='cite-item';node('summary',label,item);node('p',r.text||'',item);
if(/^https?:\/\//i.test(r.url||'')){const link=node('a',@json(__('ui.muchat.cite_open')),item);link.href=r.url;link.target='_blank';link.rel='noopener noreferrer';link.title=@json(__('ui.muchat.cite_open'))}
else{const b=node('button',@json(__('ui.muchat.cite_chunk')),item);b.type='button';b.onclick=()=>{const d=document.createElement('dialog');node('strong',label,d);node('p',r.text||'',d);const c=node('button',@json(__('ui.muchat.cite_close')),d);c.onclick=()=>d.close();d.onclose=()=>d.remove();document.body.append(d);d.showModal()}}})}
}
const end=box.lastElementChild;
box.scrollTop=end.offsetHeight>box.clientHeight-30?end.offsetTop-box.offsetTop-10:box.scrollHeight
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
const v=++version;pending=true;sendBtn.disabled=true;human.disabled=true;state.textContent=@json(__('ui.widget.s11'));
try{
const payload={text,chat:chat||null,human:isHuman,external:el('external').checked};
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
}catch(e){if(v===version)state.textContent=e.message}
finally{if(v===version){pending=false;sendBtn.disabled=false;human.disabled=mode!=='bot'}}
}
// Voice messages: record -> preview -> send (or cancel/re-record).
// The recording is decoded, downmixed to mono 16kHz PCM16 WAV in the
// browser and uploaded; the server transcribes it and the transcript
// appears as the user's message through the normal refresh/draw path.
const micBtn=el('mic'),voicePanel=el('voice'),voiceTime=el('voiceTime'),voicePreview=el('voicePreview'),voiceStop=el('voiceStop'),voiceSend=el('voiceSend'),voiceRetry=el('voiceRetry'),voiceCancel=el('voiceCancel');
let recorder=null,micStream=null,voiceChunks=[],voiceBlob=null,voiceUrl='',voiceDiscard=false,voiceSending=false,recStarted=0,recTimer=0;
function stopMicTracks(){if(micStream){micStream.getTracks().forEach(t=>t.stop());micStream=null}}
function fmtTime(sec){const m=String(Math.floor(sec/60)).padStart(2,'0'),s=String(Math.floor(sec%60)).padStart(2,'0');return (m+':'+s).replace(/\d/g,d=>@json(__('ui.widget.s14'))[d])}
function resetVoice(){
clearInterval(recTimer);recTimer=0;stopMicTracks();recorder=null;voiceChunks=[];voiceBlob=null;voiceDiscard=false;voiceSending=false;
if(voiceUrl)URL.revokeObjectURL(voiceUrl);voiceUrl='';
voicePreview.removeAttribute('src');voicePreview.hidden=true;voicePanel.hidden=true;
voiceStop.hidden=false;voiceSend.hidden=true;voiceRetry.hidden=true;voiceCancel.hidden=false;
voiceStop.disabled=false;voiceSend.disabled=false;voiceRetry.disabled=false;voiceCancel.disabled=false;
voiceTime.textContent=fmtTime(0);voiceTime.className='';micBtn.disabled=false;
}
function showVoicePreview(){
voiceUrl=URL.createObjectURL(voiceBlob);voicePreview.src=voiceUrl;voicePreview.hidden=false;
voiceStop.hidden=true;voiceSend.hidden=false;voiceRetry.hidden=false;voiceCancel.hidden=false;
voiceTime.className='';state.textContent=@json(__('ui.widget.s15'));
}
async function startRecording(){
if(pending||voiceSending){state.textContent=@json(__('ui.widget.s16'));return}
if(!window.isSecureContext){state.textContent=@json(__('ui.widget.s17'));return}
if(!navigator.mediaDevices?.getUserMedia||!window.MediaRecorder){state.textContent=@json(__('ui.widget.s18'));return}
try{micStream=await navigator.mediaDevices.getUserMedia({audio:true})}
catch{state.textContent=@json(__('ui.widget.s19'));return}
voiceChunks=[];voiceBlob=null;voiceDiscard=false;
recorder=new MediaRecorder(micStream);
recorder.ondataavailable=e=>{if(e.data.size)voiceChunks.push(e.data)};
recorder.onstop=()=>{
clearInterval(recTimer);recTimer=0;stopMicTracks();
const blob=new Blob(voiceChunks,{type:recorder.mimeType||'audio/webm'});recorder=null;voiceChunks=[];
if(voiceDiscard||!blob.size){const discarded=voiceDiscard;resetVoice();state.textContent=discarded?'':@json(__('ui.widget.s20'));return}
voiceBlob=blob;showVoicePreview();
};
voicePanel.hidden=false;voicePreview.hidden=true;voiceStop.hidden=false;voiceSend.hidden=true;voiceRetry.hidden=true;voiceCancel.hidden=false;
voiceTime.className='rec';voiceTime.textContent=fmtTime(0);micBtn.disabled=true;state.textContent=@json(__('ui.widget.s21'));
recStarted=Date.now();recorder.start(250);
recTimer=setInterval(()=>{
const sec=(Date.now()-recStarted)/1000;voiceTime.textContent=fmtTime(Math.min(sec,120));
if(sec>=120&&recorder?.state==='recording')recorder.stop();
},250);
}
function cancelVoice(){
if(recorder?.state==='recording'){voiceDiscard=true;recorder.stop();return}
resetVoice();state.textContent='';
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
const samples=rendered.getChannelData(0);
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
async function sendVoice(){
if(!voiceBlob||voiceSending)return;
if(pending){state.textContent=@json(__('ui.widget.s16'));return}
voiceSending=true;voiceSend.disabled=true;voiceRetry.disabled=true;voiceCancel.disabled=true;micBtn.disabled=true;
state.textContent=@json(__('ui.widget.s23'));
const v=++version;
try{
const wav=await encodeWav16k(voiceBlob);
const form=new FormData();
form.append('audio',wav,'voice.wav');
form.append('external',el('external').checked?'1':'0');
if(chat)form.append('chat',chat);
const res=await fetch(endpoint+'/voice',{method:'POST',headers:{Authorization:'Bearer '+key,Accept:'application/json'},body:form});
const data=await res.json().catch(()=>({}));
if(!res.ok)throw Error(data.message||(res.status===429?@json(__('ui.widget.s8')):@json(__('ui.widget.s24'))));
if(v!==version)return;
chat=data.id;fresh=false;resetVoice();await refresh();
if(v===version){
state.textContent=data.pending&&current?.messages.at(-1)?.id===data.pending?@json(__('ui.widget.s12')):'';
if(data.pending)setTimeout(()=>{if(v===version&&current?.messages.at(-1)?.id===data.pending)refresh().then(()=>{if(current?.messages.at(-1)?.id===data.pending)state.textContent=@json(__('ui.widget.s13'))})},60000);
}
}catch(e){
if(v===version){state.textContent=e.message;voiceSending=false;voiceSend.disabled=false;voiceRetry.disabled=false;voiceCancel.disabled=false}
}
}
micBtn.onclick=startRecording;
voiceStop.onclick=()=>{if(recorder?.state==='recording')recorder.stop()};
voiceCancel.onclick=cancelVoice;
voiceRetry.onclick=()=>{resetVoice();startRecording()};
voiceSend.onclick=sendVoice;
function change(id){retryRequest=null;cancelVoice();current=null;rating.hidden=true;version++;fresh=!id;chat=id;last='';pending=false;mode='bot';human.disabled=false;human.textContent=@json(__('ui.widget.s4'));sendBtn.disabled=false;state.textContent='';menu.value=id;greet();if(id)refresh().catch(e=>state.textContent=e.message);field.focus()}
menu.onchange=()=>change(menu.value);el('fresh').onclick=()=>change('');human.onclick=()=>submit(true);
function grow(){field.style.height='auto';field.style.height=Math.min(field.scrollHeight,132)+'px';field.style.overflowY=field.scrollHeight>132?'auto':'hidden'}
field.addEventListener('input',grow);grow();
field.addEventListener('keydown',e=>{if(e.key==='Enter'&&!e.shiftKey&&!e.isComposing){e.preventDefault();submit(false)}});
document.querySelector('form').onsubmit=e=>{e.preventDefault();submit(false)};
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
if(!draft){state.textContent=@json(__('ui.widget.s25'));draft=node('article','',box);draft.id='draft';draft.className='md';draftRaw='';draftShown=0}
draftRaw+=event.text;
if(!draftTimer)draftTimer=setInterval(()=>{
 const step=Math.max(2,Math.ceil((draftRaw.length-draftShown)/18));
 draftShown=Math.min(draftRaw.length,draftShown+step);
 const d=el('draft');if(!d){clearInterval(draftTimer);draftTimer=0;return}
 d.innerHTML=dadbanMarkdown(draftRaw.slice(0,draftShown));
 box.scrollTop=box.scrollHeight;
 if(draftShown>=draftRaw.length){clearInterval(draftTimer);draftTimer=0}
},28);
},
visitor:key,status:text=>el('live').textContent=text,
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
