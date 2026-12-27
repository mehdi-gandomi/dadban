(()=>{
const url=new URL(document.currentScript.src),id='dadban-{{$bot->id}}';
if(document.getElementById(id))return;
const host=document.createElement('div');host.id=id;(document.body||document.documentElement).append(host);
const root=host.attachShadow({mode:'open'});
root.innerHTML=`<style>:host{all:initial;direction:rtl;position:fixed;bottom:20px;right:20px;left:auto;z-index:2147483000}button{border:0;cursor:pointer;background:{{$bot->color}};height:72px;width:72px;border-radius:50%;box-shadow:0 5px 20px #06251f35;transition:transform .2s}button:hover{transform:translateY(-4px)}iframe{direction:rtl;border:0;background:white;display:block;border-radius:24px;width:min(405px,calc(100vw - 32px));height:min(670px,calc(100dvh - 42px));box-shadow:0 15px 75px #031e2340} [hidden]{display:none}@media(max-width:500px){:host{bottom:12px;right:12px;left:auto}iframe{width:calc(100vw - 24px);height:calc(100dvh - 24px)}}</style><button aria-label="{{ __('ui.embed.s1') }}"><svg viewBox="0 0 60 60"><path d="M30 17V8" stroke="#fff9ed" stroke-width="3"/><circle fill="#93f1bc" cx="30" cy="7" r="4"/><rect x="3" y="27" width="54" height="16" rx="6" fill="#86dcae"/><rect x="7" y="15" width="46" height="36" rx="17" fill="#fff9ed"/><rect x="12" y="21" width="36" height="23" rx="12" fill="#063829"/><path d="M18 32q3-7 6 0m12 0q3-7 6 0M26 36q4 4 8 0" fill="none" stroke="#8af9bb" stroke-width="2.4" stroke-linecap="round"/></svg></button><iframe hidden title="{{ __('ui.embed.s2') }}" referrerpolicy="origin"></iframe>`;
let loaded=false,prompt='';const frame=root.querySelector('iframe'),button=root.querySelector('button');
function focus(){frame.contentWindow.postMessage({type:'dadban:open',prompt},url.origin);prompt=''}
function open(q=''){prompt=q;button.hidden=true;frame.hidden=false;if(!frame.src){frame.src=url.origin+'/widget/{{$bot->id}}'}else if(loaded){focus()}}
button.onclick=()=>open();
addEventListener('message',e=>{if(e.source!==frame.contentWindow||e.origin!==url.origin)return;if(e.data==='dadban:ready'){loaded=true;focus()}if(e.data==='dadban:close'){frame.hidden=true;button.hidden=false;button.focus()}});
window.Dadban={open};
})();
