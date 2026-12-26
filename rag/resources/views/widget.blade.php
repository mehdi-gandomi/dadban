<!doctype html><html lang="fa" dir="rtl"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><link rel="stylesheet" href="/base.css"><title>{{$bot->name}}</title>
<style>body{--brand:{{$bot->color}};display:flex;flex-direction:column;height:100dvh;font-size:14px;background:#f5f8f6}header,nav,form{display:flex;align-items:center;gap:6px;padding:10px 14px;background:white}header{color:white;background:var(--brand);padding:14px}header b{font-size:18px;flex:1;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}button{padding:6px 10px;font-size:13px;border-radius:10px}header button{background:#0002;color:white}nav button{background:#ebf2ee;color:#135242;white-space:nowrap}select{padding:4px;font-size:12px}main{overflow:auto;flex:1;padding:16px;scrollbar-width:thin}article{padding:12px 15px;background:white;border:1px solid #e0e9e4;margin-bottom:12px;max-width:94%;border-radius:18px 18px 4px 18px;white-space:pre-wrap;overflow-wrap:anywhere}.user{margin-right:auto;background:var(--brand);color:white;border-radius:18px 18px 18px 4px;width:fit-content}.system{background:#fff5da}summary{cursor:pointer;color:#155746;font-weight:650}details{border-top:1px solid #dbe4df;margin-top:10px;padding-top:8px;font-size:12px}a{text-decoration:underline}footer{background:white;padding:0 12px 10px;font-size:11px}label{font-size:12px;margin:0}form{padding:10px 12px}#status{margin:0 14px;font-size:12px}#status:empty{display:none}form button{padding:10px}.icon-btn{display:inline-flex;align-items:center;justify-content:center;width:42px;height:42px;padding:0;border-radius:50%;flex:0 0 auto}.icon-btn svg{width:20px;height:20px}#send{background:var(--brand);color:white}#mic{background:#ebf2ee;color:#135242}#status{color:#135242;padding:4px 0}input{font-size:16px}small{display:block}[hidden]{display:none!important}#voice{display:flex;align-items:center;gap:6px;padding:8px 12px;background:#ebf2ee}#voice audio{flex:1;min-width:0;height:36px}#voiceTime{font-variant-numeric:tabular-nums;white-space:nowrap}.rec{color:#b3261e;font-weight:700}</style>
<header><b>{{$bot->name}}</b><span id="live">اتصال…</span><button id="fresh">＋ جدید</button><button id="close" aria-label="بستن">✕</button></header>
<nav><select id="threads" aria-label="تاریخچه"></select><button id="human">پشتیبان انسانی</button></nav>
<main id="log" aria-live="polite"></main><p id="status" role="status"></p>
<div id="voice" hidden><span id="voiceTime" aria-live="off">۰۰:۰۰</span><audio id="voicePreview" controls hidden></audio><button type="button" id="voiceStop">توقف</button><button type="button" id="voiceSend" hidden>ارسال ویس</button><button type="button" id="voiceRetry" hidden>ضبط دوباره</button><button type="button" id="voiceCancel">لغو</button></div>
<form><input aria-label="پیام" placeholder="سؤالتان را بنویسید…" required minlength="2" maxlength="200" autocomplete="off"><button id="send" class="icon-btn" aria-label="ارسال پیام" title="ارسال"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" style="transform:scaleX(-1)"><path d="M22 2 11 13"/><path d="M22 2 15 22l-4-9-9-4Z"/></svg></button><button type="button" id="mic" class="icon-btn" aria-label="ضبط پیام صوتی" title="پیام صوتی"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="9" y="2" width="6" height="12" rx="3"/><path d="M5 10a7 7 0 0 0 14 0"/><path d="M12 19v3"/></svg></button></form>
<footer><label><input type="checkbox" id="external" checked> جست‌وجو با سرویس‌های بیرونی و مدل فعال</label>اطلاعات محرمانه وارد نکنید. @if($bot->dadras)برای تصمیم حقوقی با وکیل مشورت کنید.@endif</footer>
<script>
const el=id=>document.getElementById(id),box=el('log'),field=document.querySelector('form input'),sendBtn=el('send'),state=el('status'),menu=el('threads'),human=el('human'),welcome=@js($bot->welcome),endpoint='/api/widget/{{$bot->id}}';
let key=Array.from(crypto.getRandomValues(new Uint8Array(32)),v=>v.toString(16).padStart(2,'0')).join('');
try{key=localStorage.getItem(endpoint)||key;localStorage.setItem(endpoint,key)}catch{}
let chat='',pending=false,fresh=false,version=0,last='',mode='bot';
function node(tag,text,root){const n=document.createElement(tag);n.textContent=text;root.append(n);return n}
function greet(){box.replaceChildren();node('article',welcome,box)}
let current=null;
function draw(data){
current=data;
if(data.chat && data.messages.at(-1)?.role!=='user')state.textContent='';
menu.replaceChildren(new Option('گفتگوی جدید',''));
for(const t of data.threads)menu.add(new Option(t.title,t.id));
if(fresh){menu.value='';return}
chat=data.chat?.id||'';menu.value=chat;mode=data.chat?.state||'bot';
human.disabled=mode!=='bot';human.textContent=mode==='waiting'?'در صف پشتیبانی':mode==='human'?'پشتیبان متصل است':'پشتیبان انسانی';
const mark=chat+'-'+data.messages.at(-1)?.id;
if(mark===last)return;last=mark;greet();
for(const m of data.messages){
const a=node('article',(m.role==='human'?'پشتیبان • ':'')+m.body,box);a.className=m.role;
(m.refs||[]).forEach((r,i)=>{const d=node('details','',a);node('summary','منبع ['+(i+1)+']: '+r.title+(r.source?' — '+r.source:''),d);node('p',r.text,d);if(r.url){const link=node('a','مشاهدهٔ منبع ↗',d);link.href=r.url;link.target='_blank';link.rel='noopener noreferrer'}})
}
const end=box.lastElementChild;
box.scrollTop=end.offsetHeight>box.clientHeight-30?end.offsetTop-box.offsetTop-10:box.scrollHeight
}
async function api(path='',payload){
const res=await fetch(endpoint+path,{method:payload?'POST':'GET',headers:{Authorization:'Bearer '+key,Accept:'application/json','Content-Type':'application/json'},body:payload?JSON.stringify(payload):undefined});
if(!res.ok)throw Error(res.status===429?'کمی صبر کنید و دوباره تلاش کنید.':'ارتباط برقرار نشد. دوباره تلاش کنید.');return res.json()
}
async function refresh(){const v=version;const data=await api(chat?'?chat='+chat:'');if(v===version)draw(data)}
async function submit(isHuman){
const text=isHuman?'درخواست پشتیبان انسانی':field.value.trim();
if(text.length<2||(!isHuman&&pending))return;
const v=++version;pending=true;sendBtn.disabled=true;human.disabled=true;state.textContent='در حال ثبت پیام…';
try{
const res=await api('',{text,chat:chat||null,human:isHuman,external:el('external').checked});
if(v!==version)return;
chat=res.id;fresh=false;if(!isHuman)field.value='';await refresh();
if(v===version){
state.textContent=res.pending && current?.messages.at(-1)?.id===res.pending?'در حال پاسخ…':'';
if(res.pending)setTimeout(()=>{if(v===version&&current?.messages.at(-1)?.id===res.pending)refresh().then(()=>{if(current?.messages.at(-1)?.id===res.pending)state.textContent='پاسخ طول کشیده است. می‌توانید پشتیبان را انتخاب کنید.'})},60000);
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
function fmtTime(sec){const m=String(Math.floor(sec/60)).padStart(2,'0'),s=String(Math.floor(sec%60)).padStart(2,'0');return (m+':'+s).replace(/\d/g,d=>'۰۱۲۳۴۵۶۷۸۹'[d])}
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
voiceTime.className='';state.textContent='ویس آماده است؛ گوش دهید و ارسال کنید یا لغو کنید.';
}
async function startRecording(){
if(pending||voiceSending){state.textContent='کمی صبر کنید تا پاسخ قبلی برسد.';return}
if(!window.isSecureContext){state.textContent='ضبط ویس فقط روی اتصال امن (HTTPS) ممکن است؛ پیام را متنی بفرستید.';return}
if(!navigator.mediaDevices?.getUserMedia||!window.MediaRecorder){state.textContent='مرورگر شما ضبط ویس را پشتیبانی نمی‌کند؛ پیام را متنی بفرستید.';return}
try{micStream=await navigator.mediaDevices.getUserMedia({audio:true})}
catch{state.textContent='اجازهٔ دسترسی به میکروفون داده نشد؛ پیام را متنی بفرستید.';return}
voiceChunks=[];voiceBlob=null;voiceDiscard=false;
recorder=new MediaRecorder(micStream);
recorder.ondataavailable=e=>{if(e.data.size)voiceChunks.push(e.data)};
recorder.onstop=()=>{
clearInterval(recTimer);recTimer=0;stopMicTracks();
const blob=new Blob(voiceChunks,{type:recorder.mimeType||'audio/webm'});recorder=null;voiceChunks=[];
if(voiceDiscard||!blob.size){const discarded=voiceDiscard;resetVoice();state.textContent=discarded?'':'ضبط ویس انجام نشد؛ دوباره تلاش کنید.';return}
voiceBlob=blob;showVoicePreview();
};
voicePanel.hidden=false;voicePreview.hidden=true;voiceStop.hidden=false;voiceSend.hidden=true;voiceRetry.hidden=true;voiceCancel.hidden=false;
voiceTime.className='rec';voiceTime.textContent=fmtTime(0);micBtn.disabled=true;state.textContent='در حال ضبط…';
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
if(!AudioCtx)throw Error('مرورگر شما تبدیل ویس را پشتیبانی نمی‌کند؛ پیام را متنی بفرستید.');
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
if(pending){state.textContent='کمی صبر کنید تا پاسخ قبلی برسد.';return}
voiceSending=true;voiceSend.disabled=true;voiceRetry.disabled=true;voiceCancel.disabled=true;micBtn.disabled=true;
state.textContent='در حال تبدیل ویس به متن…';
const v=++version;
try{
const wav=await encodeWav16k(voiceBlob);
const form=new FormData();
form.append('audio',wav,'voice.wav');
form.append('external',el('external').checked?'1':'0');
if(chat)form.append('chat',chat);
const res=await fetch(endpoint+'/voice',{method:'POST',headers:{Authorization:'Bearer '+key,Accept:'application/json'},body:form});
const data=await res.json().catch(()=>({}));
if(!res.ok)throw Error(data.message||(res.status===429?'کمی صبر کنید و دوباره تلاش کنید.':'ارسال ویس ناموفق بود؛ دوباره تلاش کنید.'));
if(v!==version)return;
chat=data.id;fresh=false;resetVoice();await refresh();
if(v===version){
state.textContent=data.pending&&current?.messages.at(-1)?.id===data.pending?'در حال پاسخ…':'';
if(data.pending)setTimeout(()=>{if(v===version&&current?.messages.at(-1)?.id===data.pending)refresh().then(()=>{if(current?.messages.at(-1)?.id===data.pending)state.textContent='پاسخ طول کشیده است. می‌توانید پشتیبان را انتخاب کنید.'})},60000);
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
function change(id){cancelVoice();version++;fresh=!id;chat=id;last='';pending=false;mode='bot';human.disabled=false;human.textContent='پشتیبان انسانی';sendBtn.disabled=false;state.textContent='';menu.value=id;greet();if(id)refresh().catch(e=>state.textContent=e.message);field.focus()}
menu.onchange=()=>change(menu.value);el('fresh').onclick=()=>change('');human.onclick=()=>submit(true);
document.querySelector('form').onsubmit=e=>{e.preventDefault();submit(false)};
el('close').onclick=()=>parent.postMessage('dadban:close','*');
document.onkeydown=e=>{if(e.key==='Escape')el('close').click()};
addEventListener('message',e=>{if(e.source===parent&&e.data?.type==='dadban:open'){if(e.data.prompt)field.value=e.data.prompt;field.focus()}});
greet();refresh().catch(e=>state.textContent=e.message);parent.postMessage('dadban:ready','*');
window.chatHandlers={
delta:event=>{
if(chat!==event.id||mode!=='bot'||current?.messages.at(-1)?.id!==event.turn)return;
let draft=el('draft');
if(!draft){state.textContent='پیش‌نویس در حال تولید';draft=node('article','',box);draft.id='draft'}
draft.textContent+=event.text;box.scrollTop=box.scrollHeight
},
visitor:key,status:text=>el('live').textContent=text,
sync:()=>refresh().catch(()=>{}),
update:event=>{
 if(!current||!event.messages||event.chat.id!==chat){if(!fresh)refresh().catch(()=>{});return}
 const next=event.messages.filter(m=>m.id>(current.messages.at(-1)?.id??0));
 if(!next.length)return;
 draw({chat:event.chat,threads:[event.chat,...current.threads.filter(t=>t.id!==chat)],messages:[...current.messages,...next]})
}
}
</script>
@include('socket')</html>
