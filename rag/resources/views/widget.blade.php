<!doctype html><html lang="fa" dir="rtl"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><link rel="stylesheet" href="/base.css"><title>{{$bot->name}}</title>
<style>body{--brand:{{$bot->color}};display:flex;flex-direction:column;height:100dvh;font-size:14px;background:#f5f8f6}header,nav,form{display:flex;align-items:center;gap:6px;padding:10px 14px;background:white}header{color:white;background:var(--brand);padding:14px}header b{font-size:18px;flex:1;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}button{padding:6px 10px;font-size:13px;border-radius:10px}header button{background:#0002;color:white}nav button{background:#ebf2ee;color:#135242;white-space:nowrap}select{padding:4px;font-size:12px}main{overflow:auto;flex:1;padding:16px;scrollbar-width:thin}article{padding:12px 15px;background:white;border:1px solid #e0e9e4;margin-bottom:12px;max-width:94%;border-radius:18px 18px 4px 18px;white-space:pre-wrap;overflow-wrap:anywhere}.user{margin-right:auto;background:var(--brand);color:white;border-radius:18px 18px 18px 4px;width:fit-content}.system{background:#fff5da}summary{cursor:pointer;color:#155746;font-weight:650}details{border-top:1px solid #dbe4df;margin-top:10px;padding-top:8px;font-size:12px}a{text-decoration:underline}footer{background:white;padding:0 12px 10px;font-size:11px}label{font-size:12px;margin:0}form{padding:10px 12px}#status{margin:0 14px;font-size:12px}#status:empty{display:none}form button{padding:10px}input{font-size:16px}small{display:block}</style>
<header><b>{{$bot->name}}</b><span id="live">اتصال…</span><button id="fresh">＋ جدید</button><button id="close" aria-label="بستن">✕</button></header>
<nav><select id="threads" aria-label="تاریخچه"></select><button id="human">پشتیبان انسانی</button></nav>
<main id="log" aria-live="polite"></main><p id="status" role="status"></p>
<form><input aria-label="پیام" placeholder="سؤالتان را بنویسید…" required minlength="2" maxlength="200" autocomplete="off"><button>ارسال</button></form>
<footer><label><input type="checkbox" id="external" checked> جست‌وجو با سرویس‌های بیرونی و مدل فعال</label>اطلاعات محرمانه وارد نکنید. @if($bot->dadras)برای تصمیم حقوقی با وکیل مشورت کنید.@endif</footer>
<script>
const el=id=>document.getElementById(id),box=el('log'),field=document.querySelector('form input'),sendBtn=document.querySelector('form button'),state=el('status'),menu=el('threads'),human=el('human'),welcome=@js($bot->welcome),endpoint='/api/widget/{{$bot->id}}';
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
(m.refs||[]).forEach((r,i)=>{const d=node('details','',a);node('summary','['+(i+1)+'] '+r.title,d);node('p',r.text,d);const link=node('a','مشاهدهٔ منبع ↗',d);link.href=r.url;link.target='_blank';link.rel='noopener noreferrer'})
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
state.textContent=res.pending && current?.messages.at(-1)?.id===res.pending?'در حال بررسی منابع…':'';
if(res.pending)setTimeout(()=>{if(v===version&&current?.messages.at(-1)?.id===res.pending)refresh().then(()=>{if(current?.messages.at(-1)?.id===res.pending)state.textContent='پاسخ طول کشیده است. می‌توانید پشتیبان را انتخاب کنید.'})},60000);
}
}catch(e){if(v===version)state.textContent=e.message}
finally{if(v===version){pending=false;sendBtn.disabled=false;human.disabled=mode!=='bot'}}
}
function change(id){version++;fresh=!id;chat=id;last='';pending=false;mode='bot';human.disabled=false;human.textContent='پشتیبان انسانی';sendBtn.disabled=false;state.textContent='';menu.value=id;greet();if(id)refresh().catch(e=>state.textContent=e.message);field.focus()}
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
