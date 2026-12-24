<!doctype html><html dir="rtl" lang="fa"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>مدیریت ربات‌ها</title><link rel="stylesheet" href="/base.css">
<style>body{background:#f1f5f2;display:grid;grid-template-columns:255px 1fr;min-height:100dvh}aside{background:#093e33;color:white;padding:25px 18px}aside a,aside summary{display:block;padding:10px 14px;border-radius:12px}aside h2{margin:0 12px 24px}.active,aside button{background:#ffffff20}aside input{color:#143e32;margin:10px 0}main{padding:32px 5%;min-width:0;max-width:1150px;width:100%;margin:auto;margin-top:0}nav,header,.row{display:flex;gap:14px;align-items:center;flex-wrap:wrap}nav{margin:20px 0;gap:20px;border-bottom:1px solid #ccdcd4}nav a{padding:8px 0}nav .active{border-bottom:3px solid #11754f;font-weight:bold}header{justify-content:space-between}section,main details{padding:22px;background:white;margin:14px 0;border:1px solid #dce6df;border-radius:18px}.row>*{flex:1;min-width:115px}summary{cursor:pointer;font-weight:bold}input[type=color]{height:50px}textarea{resize:vertical}.danger{color:#a12929;background:#ffeded;margin-top:10px}.thread{display:block;padding:12px 0;border-bottom:1px solid #ebf1ed}.thread small{float:left}article{white-space:pre-wrap;overflow-wrap:anywhere;border-bottom:1px solid #eef1ef;padding:12px}p{overflow-wrap:anywhere}main small{display:block}label{font-weight:550}aside hr{border:0;border-top:1px solid #ffffff30;margin:25px 0}@media(max-width:760px){body{display:block}aside{padding:14px}aside h2{margin-bottom:6px}aside a,aside form,aside details{display:inline-block}aside hr{display:none}main{padding:16px}section{padding:14px}nav{gap:12px;font-size:14px}}</style>
<aside><a href="/admin/legal-settings">← مدیریت ربات‌ها</a><h2>ربات‌های من</h2>@foreach($bots as $item)<a class="{{$item->is($bot)?'active':''}}" href="/admin/workspace?bot={{$item->id}}">{{$item->name}} {{$item->enabled?'':'· خاموش'}}</a>@endforeach
<details><summary>＋ ربات جدید</summary><form action="/admin/bots" method="post">@csrf<input required name="name" maxlength="60" placeholder="نام ربات"><button>ساخت ربات</button></form></details><hr><a href="/">صفحهٔ اصلی</a><form method="post" action="/admin/logout">@csrf<button>خروج</button></form></aside>
@php($tab=request('tab','settings'))
<main><header><h1>{{$bot->name}}</h1><small>{{$sources->where('active',true)->count()}} منبع داخلی فعال · {{$threads->total()}} گفتگو</small></header>
<nav>@foreach(['settings'=>'تنظیمات','sources'=>'منابع دانش','inbox'=>'صندوق گفتگو','embed'=>'نصب و آزمایش'] as $key=>$label)<a class="{{$tab===$key?'active':''}}" href="?bot={{$bot->id}}&tab={{$key}}">{{$label}}</a>@endforeach</nav>
@if(session('ok')||$errors->any())<p role="status">{{session('ok') ?: $errors->first()}}</p>@endif
@if($tab==='settings')
<form action="/admin/{{$bot->id}}/settings" method="post">@csrf<section><h3>هویت و ظاهر</h3><div class="row"><label>نام ربات<input name="name" required value="{{$bot->name}}"></label><label>رنگ ویجت<input type="color" name="color" value="{{$bot->color}}"></label></div><label>پیام خوشامد<input name="welcome" required value="{{$bot->welcome}}"></label><label><input type="checkbox" name="enabled" value="1" @checked($bot->enabled)> نمایش ربات در سایت</label>
<label>دامنه‌های مجاز برای نصب، هر کدام در یک خط<textarea name="origins" dir="ltr" placeholder="https://example.com">{{$bot->origins}}</textarea></label><small>اگر خالی باشد فقط سایت خود پنل مجاز است. پورت را هم در صورت نیاز بنویسید.</small></section>
<section><h3>موتور پاسخ</h3><div class="row"><label>سرویس<select name="provider">@foreach(['avalai'=>'AvalAI','openai'=>'OpenAI','custom'=>'OpenAI Compatible','openwebui'=>'Open WebUI','dify'=>'Dify'] as $k=>$v)<option value="{{$k}}" @selected($bot->provider===$k)>{{$v}}</option>@endforeach</select></label><label>شناسه مدل<input name="model" dir="ltr" value="{{$bot->model}}" placeholder="بدون مدل"></label></div>
<small>برای فعال‌سازی، کلید سرویس را در فایل .env سرور و نام مدل را اینجا وارد کنید. برای AvalAI از AVALAI_API_KEY و برای سرویس سفارشی از LEGAL_LLM_URL و LEGAL_LLM_KEY استفاده کنید.</small>
<label><input type="checkbox" name="stream" value="1" @checked($bot->stream)> پخش تدریجی پاسخ</label>
<small>در Open WebUI و Dify دانش در سرویس بیرونی مدیریت می‌شود. برای Open WebUI مدل پیش‌فرض hoghooghi است. در Dify برنامه را کلید سرویس تعیین می‌کند. سه گزینهٔ دیگر از منابع داخلی استفاده می‌کنند.</small>
<label>سرویس بردارسازی منابع داخلی<select name="embedding_provider">@foreach(['avalai'=>'AvalAI','openai'=>'OpenAI','custom'=>'OpenAI Compatible'] as $k=>$v)<option value="{{$k}}" @selected($bot->embedding_provider===$k)>{{$v}}</option>@endforeach</select></label>
<label>نام مدل embedding<input name="embedding_model" dir="ltr" placeholder="text-embedding-3-small" value="{{$bot->embedding_model}}"></label>
<small>خالی یعنی بدون جست‌وجوی برداری. با ثبت مدل، متن منابع فعال برای سرویس انتخابی ارسال می‌شود.</small>
<label>دستور پاسخ‌گویی<textarea name="instructions" rows="4">{{$bot->instructions}}</textarea></label>
<label><input type="checkbox" name="dadras" value="1" @checked($bot->dadras)> جست‌وجوی قوانین از طریق دادرس MCP</label></section><button>ذخیرهٔ تنظیمات</button></form>
@elseif($tab==='sources')
<section><h3>منابع دانش</h3><p>متن تأییدشده را از <a href="https://qavanin.ir/" target="_blank" rel="noopener"><u>سامانهٔ قوانین</u></a> یا منابع خودتان وارد کنید. پیوند برای ارجاع است و متن خودکار دریافت نمی‌شود.</p><small>هر ماده را در خط جدید یا بندها را با یک سطر خالی جدا کنید. متن منابع فعال برای کاربران ویجت قابل نمایش است.</small></section>
@foreach([null,...$sources] as $source)
<details @if(!$source && !$sources->count()) open @endif><summary>{{$source?->title??'＋ افزودن منبع'}} @if($source) · {{$source->active?'فعال':'پیش‌نویس'}} · {{['off'=>'متنی','pending'=>'در صف بردارسازی','ready'=>'بردار آماده','failed'=>'خطای بردارسازی، برای تلاش دوباره ذخیره کنید'][$source->index_state]}} @endif</summary>
<form action="/admin/{{$bot->id}}/sources{{$source?'/'.$source->id:''}}" method="post" enctype="multipart/form-data">@csrf
<label>عنوان<input required name="title" value="{{$source?->title}}"></label><label>پیوند منبع<input required dir="ltr" type="url" name="url" value="{{$source?->url}}"></label><label>متن<textarea name="body" rows="8">{{$source?->body}}</textarea></label><label>یا جایگزینی متن با فایل TXT یا Markdown<input name="file" type="file" accept=".txt,.md"></label><label><input type="checkbox" name="active" value="1" @checked($source?->active)> انتشار برای پاسخ‌گویی</label><button>ذخیرهٔ منبع</button></form>
@if($source)<form method="post" action="/admin/{{$bot->id}}/sources/{{$source->id}}" onsubmit="return confirm('این منبع حذف شود؟')">@csrf @method('DELETE')<button class="danger">حذف منبع</button></form>@endif</details>
@endforeach
@elseif($tab==='inbox')
@if($chat)<section><h3>{{$chat->title}}</h3><div id="messages">@foreach($messages as $msg)<article>{{['user'=>'کاربر','human'=>'پشتیبان','bot'=>'ربات','system'=>'سیستم'][$msg->role]}} · {{$msg->body}}</article>@endforeach</div>
<form id="reply" action="/admin/desk/{{$chat->id}}" method="post">@csrf<label>پاسخ پشتیبان<textarea name="text" required></textarea></label><button>ارسال و تحویل گرفتن</button> <button name="resume" value="1" formnovalidate>بازگشت به ربات</button></form></section>
@endif
<small id="live">اتصال…</small>
<script>
const selected=@js($chat?->id);
let lastId={{$messages?->last()?->id??0}};
function appendMessages(messages){
for(const m of messages){
if(m.id<=lastId)continue;document.getElementById('draft')?.remove();
let a=document.createElement('article');
a.textContent=({user:'کاربر',bot:'ربات',system:'سیستم',human:'پشتیبان'})[m.role]+' · '+m.body;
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
const label=document.createElement('small');label.textContent=({waiting:'در انتظار پشتیبان',bot:'ربات',human:'انسان'})[t.state];a.append(label,t.title);list.append(a)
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
if(!result.ok){alert(result.status===409?'این گفتگو در اختیار پشتیبان دیگری است.':'ارسال انجام نشد.');return}
reply.reset();await sync()
};
</script>
@include('socket')
<section><h3>همهٔ گفتگوها</h3><div id="threadlist">@forelse($threads as $thread)<a class="thread" href="?bot={{$bot->id}}&tab=inbox&chat={{$thread->id}}"><small>{{['waiting'=>'در انتظار پشتیبان','bot'=>'ربات','human'=>'انسان'][$thread->state]}}</small>{{$thread->title}}</a>@empty هنوز گفتگویی ثبت نشده است. @endforelse</div>
@if($threads->previousPageUrl())<a href="{{$threads->previousPageUrl()}}">قبلی</a>@endif @if($threads->nextPageUrl())<a href="{{$threads->nextPageUrl()}}">بعدی</a>@endif</section>
@elseif($tab==='embed')
<section><h3>نصب با یک اسکریپت</h3><p>پس از ثبت دامنه در تنظیمات، این کد را پیش از پایان بدنهٔ سایت بگذارید. برای هر صفحه یک ربات انتخاب کنید.</p><textarea readonly dir="ltr" id="code" rows="3"><script async src="{{url('/embed/'.$bot->id.'/widget.js')}}"></script></textarea><button onclick="navigator.clipboard.writeText(document.getElementById('code').value).then(()=>this.textContent='کپی شد')">کپی کد</button></section>
@if($bot->enabled)<section>برای آزمایش، روی آیکون ربات در پایین صفحه کلیک کنید.</section><script src="/embed/{{$bot->id}}/widget.js"></script>@endif
@endif</main></html>
