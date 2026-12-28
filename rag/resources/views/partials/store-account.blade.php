<style>
#orders{padding:8px 12px;background:#fff;border-block:1px solid #d7e5df;overflow:auto;max-height:45dvh;flex:none}
#orders summary{cursor:pointer;color:#18564c;font-weight:700;padding:10px;min-height:44px}
#orders button{min-height:44px;padding:6px 12px;margin:4px;background:#18564c;color:white}
#orders input{max-width:100%;padding:10px;border:1px solid #78968d;border-radius:8px;font:inherit}
#orders output{display:block;white-space:pre-line;line-height:2}
</style>
<details id="orders">
 <summary>سفارش‌های من</summary>
 <button id="account-login" type="button">ورود از حساب فروشگاه</button>
 <div hidden id="order-tools">
    <label>شماره سفارش (اختیاری) <input id="order-id" maxlength="15" inputmode="numeric"></label>
    <button type="button" id="order-search">بررسی سفارش‌ها</button>
    <button type="button" id="account-logout">خروج از حساب</button>
 </div>
 <output role="status" id="order-result"></output>
</details>
<script>
(()=>{
 const root=document.getElementById('orders'), result=document.getElementById('order-result');
 const login=document.getElementById('account-login'),tools=document.getElementById('order-tools');
 const field=document.getElementById('order-id'),search=document.getElementById('order-search');
 const endpoint='/api/stores/{{$bot->id}}/';
 let token='',timer,sequence=0;
 const origin=document.referrer?new URL(document.referrer).origin:null;
 const request=async(path,body={},bearer=token)=>{
  const res=await fetch(endpoint+path,{method:'POST',cache:'no-store',keepalive:path==='logout',headers:{Accept:'application/json','Content-Type':'application/json',Authorization:'Bearer '+bearer},body:JSON.stringify(body)});
  if(!res.ok)throw new Error(String(res.status));
  return res.json();
 };
 function clear(){
  sequence++;
  clearTimeout(timer);
  const old=token;
  token='';field.value='';result.textContent='';tools.hidden=true;login.hidden=false;search.disabled=false;
  if(old)request('logout',{},old).catch(()=>{});
 }
 async function orders(){
  const id=field.value.trim().replace(/[۰-۹٠-٩]/g,n=>String(n.charCodeAt(0)%16));
  if(id&&!/^[1-9]\d{0,14}$/.test(id)){result.textContent='شماره سفارش را با رقم وارد کنید.';return}
  const current=sequence;
  search.disabled=true;
  result.textContent='در حال بررسی سفارش‌ها…';
  try{
   const data=await request('orders',id?{order_id:id}:{});
   if(current!==sequence)return;
   const states=new Map(Object.entries({'pending':'در انتظار پرداخت','processing':'در حال آماده‌سازی','completed':'تکمیل شده','cancelled':'لغو شده','failed':'ناموفق','on-hold':'در انتظار بررسی','refunded':'بازپرداخت شده'}));
   result.textContent=data.orders.map(order=>'سفارش '+order.id+' · '+(states.get(order.status)||'در حال بررسی')).join('\n')||'سفارشی در این حساب پیدا نشد.';
  }catch(e){
   if(current!==sequence)return;
   if(e.message==='401'){clear();result.textContent='دوباره وارد حساب شوید.'}
   else result.textContent='اتصال به فروشگاه برقرار نشد. دوباره تلاش کنید.';
  }finally{if(current===sequence)search.disabled=false}
 }
 login.onclick=()=>{
  result.textContent='برای ادامه، از سایت فروشگاه وارد حساب خود شوید.';
  if(origin&&parent!==window)parent.postMessage('dadban:login-request',origin);
 };
 search.onclick=orders;
 function signOut(){
  clear();
  if(origin&&parent!==window)parent.postMessage('dadban:reloading',origin);
  try{localStorage.removeItem('/api/widget/{{$bot->id}}')}catch{}
  location.reload();
 }
 document.getElementById('account-logout').onclick=signOut;
 addEventListener('storage',event=>{
  if(event.key==='/api/widget/{{$bot->id}}' && event.newValue===null){clear();location.reload()}
 });
 addEventListener('message',async event=>{
  if(!origin||event.source!==parent||event.origin!==origin||parent===window)return;
  if(event.data?.type==='dadban:logout'){signOut();return}
  if(event.data?.type!=='dadban:identify'||typeof event.data.ticket!=='string')return;
  clear();
  const current=sequence;
  root.open=true;result.textContent='در حال ورود…';
  try{
   const data=await request('login',{ticket:event.data.ticket});
   if(current!==sequence){request('logout',{},data.session).catch(()=>{});return}
   token=data.session;login.hidden=true;tools.hidden=false;
   timer=setTimeout(clear,data.expires_in*1000);
   await orders();
  }catch{if(current===sequence)result.textContent='ورود انجام نشد. دوباره از فروشگاه وارد شوید.'}
 });
 addEventListener('pagehide',clear);
})();
</script>
