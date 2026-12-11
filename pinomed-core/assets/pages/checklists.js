(function(){
var PM=window.PM;if(!PM||!document.getElementById('v-new'))return;
if(!PM.logged){location.replace(PM.CFG.pages.login+'?next='+encodeURIComponent(location.pathname+location.search));return}
var $=PM.$,el=PM.el,tr=PM.tr,CFG=PM.CFG,T=PM.T,S=PM.S;
Object.assign(T.fa,{ck_new:'چک‌لیست جدید',ck_hist:'تاریخچه',ck_pick:'یک ترالی انتخاب کنید',ck_start:'شروع چک‌لیست',notes:'یادداشت',save_draft:'ذخیره پیش‌نویس',submit:'ثبت نهایی',observed:'تعداد مشاهده‌شده',expected:'مورد نیاز',status:'وضعیت',choose:'انتخاب کنید',note:'یادداشت',s_ok:'سالم',s_missing:'کسری',s_damaged:'آسیب‌دیده',s_expired:'منقضی',draft_saved:'پیش‌نویس ذخیره شد.',done_t:'چک‌لیست ثبت شد',out_ok:'همه موارد سالم ثبت شد',out_attention:'نیازمند پیگیری',esc_def:'طبق سیاست بیمارستان موضوع را به مسئول مربوطه گزارش دهید.',not_proof:'ثبت چک‌لیست به معنای تأیید ایمنی بالینی ترالی نیست.',back_tr:'ترالی‌ها',incomplete:'برای ثبت نهایی، تعداد و وضعیت همه موارد را وارد کنید.',login_req:'برای استفاده از چک‌لیست وارد شوید.',no_perm:'شما اجازه ثبت چک‌لیست ندارید.',ck_err:'عملیات انجام نشد. دوباره تلاش کنید.',ck_nf:'یافت نشد.',no_cfg:'پیکربندی تأییدشده‌ای برای این ترالی ثبت نشده است.',no_ep:'مسیر داده تنظیم نشده است.',saving:'در حال ذخیره…',
 h_q:'جستجو در یادداشت‌ها و ترالی‌ها',all_tr:'همه ترالی‌ها',all_st:'همه وضعیت‌ها',st_draft:'پیش‌نویس',from:'از',to:'تا',mine:'سوابق من',all:'همه کارکنان',export:'خروجی CSV',prev:'قبلی',next:'بعدی',none:'سابقه‌ای یافت نشد.',view:'مشاهده',close:'بستن',user:'کاربر',trolley:'ترالی',item:'تجهیز',issues:'مورد نیازمند پیگیری',of:'از',page:'صفحه',total:'مورد',escalation:'اقدام لازم'});
Object.assign(T.en,{ck_new:'New checklist',ck_hist:'History',ck_pick:'Select a trolley',ck_start:'Start checklist',notes:'Notes',save_draft:'Save draft',submit:'Submit',observed:'Observed',expected:'Required',status:'Status',choose:'Select…',note:'Note',s_ok:'OK',s_missing:'Missing',s_damaged:'Damaged',s_expired:'Expired',draft_saved:'Draft saved.',done_t:'Checklist submitted',out_ok:'All items recorded as OK',out_attention:'Needs follow-up',esc_def:'Report this to the responsible person according to hospital policy.',not_proof:'A completed checklist is not proof that the trolley is clinically safe.',back_tr:'Trolleys',incomplete:'To submit, enter a quantity and status for every item.',login_req:'Log in to use checklists.',no_perm:'You do not have permission to submit checklists.',ck_err:'Something went wrong. Please try again.',ck_nf:'Not found.',no_cfg:'No approved configuration has been entered for this trolley.',no_ep:'The data route is not configured.',saving:'Saving…',
 h_q:'Search notes and trolleys',all_tr:'All trolleys',all_st:'All statuses',st_draft:'Draft',from:'From',to:'To',mine:'My records',all:'All staff',export:'Export CSV',prev:'Previous',next:'Next',none:'No records found.',view:'View',close:'Close',user:'User',trolley:'Trolley',item:'Item',issues:'items need follow-up',of:'of',page:'Page',total:'records',escalation:'Required action'});
var qs=new URLSearchParams(location.search),tid=parseInt(qs.get('trolley'),10)||0,hist=qs.get('view')==='history';
var D=null,draft=null,draftId=0,vals={},gnotes='',lastLang=null,page=1,timer=null;
function nonce(){return(window.wpApiSettings&&wpApiSettings.nonce)||''}
function api(u,o){o=o||{};o.credentials='same-origin';o.headers=Object.assign({'X-WP-Nonce':nonce()},o.headers||{});return fetch(u,o).then(function(r){return r.json().catch(function(){return null}).then(function(j){if(!r.ok){var e=new Error('http');e.status=r.status;e.body=j;throw e}return j})})}
function loginLink(s){s.appendChild(document.createTextNode(' '));var a=el('a',0,tr('login'));a.href=CFG.pages.login;a.style.textDecoration='underline';s.appendChild(a)}
function skel(kind,n){state();PM.skShow($('#ck-state'),kind,n)}
function state(k,bad){var s=$('#ck-state');s.textContent=k?tr(k):'';s.className='state msg'+(bad?' err':'');if(k==='login_req')loginLink(s)}
function fail(e){var k=e.status===401||!PM.logged?'login_req':e.status===403?'no_perm':e.status===404?'ck_nf':'ck_err';['pick','ck-form','ck-done'].forEach(function(i){$('#'+i).hidden=true});state(k,1)}
function L(){return 'lang='+S.lang}
function when(iso){try{return new Date(iso).toLocaleString(S.lang==='fa'?'fa-IR':'en-US',{dateStyle:'medium',timeStyle:'short'})}catch(e){return iso}}
function badge(r){var b=el('span','badge');if(r.status==='draft'){b.textContent=tr('st_draft')}else{b.className+=' '+r.outcome;b.textContent=tr('out_'+r.outcome)}return b}

/* tabs */
$('#tab-new').href=location.pathname;$('#tab-hist').href='?view=history';
$('#tab-new').setAttribute('aria-selected',!hist);$('#tab-hist').setAttribute('aria-selected',hist);
$('#v-new').hidden=hist;$('#v-hist').hidden=!hist;

/* ===== New checklist ===== */
function collect(){
 $('#ck-comps').querySelectorAll('.ir').forEach(function(r){vals[r.dataset.key]={observed:r.querySelector('input[type=number]').value,status:r.querySelector('select').value,note:r.querySelector('input[type=text]').value}});
 gnotes=$('#ck-notes').value}
function field(t,c){var l=el('label');l.appendChild(el('span',0,t));l.appendChild(c);return l}
function renderForm(){
 $('#ck-t').textContent=D.title;$('#ck-d').textContent=D.department||'';
 var box=$('#ck-comps');box.textContent='';
 (D.compartments||[]).forEach(function(c){
  box.appendChild(el('h2',0,c.name));
  c.items.forEach(function(it){
   var v=vals[it.key]||{};var r=el('div','ir');r.dataset.key=it.key;r.dataset.qty=it.qty;
   var h=el('div','ih');h.appendChild(el('strong',0,it.name));h.appendChild(el('span','state',tr('expected')+': '+it.qty));r.appendChild(h);
   var f=el('div','if');
   var n=el('input');n.type='number';n.min=0;n.max=100000;n.step=1;n.inputMode='numeric';n.value=v.observed==null?'':v.observed;
   var s=el('select');var o0=el('option',0,tr('choose'));o0.value='';s.appendChild(o0);['ok','missing','damaged','expired'].forEach(function(k){var o=el('option',0,tr('s_'+k));o.value=k;s.appendChild(o)});s.value=v.status||'';
   var t=el('input');t.type='text';t.maxLength=500;t.value=v.note||'';
   f.appendChild(field(tr('observed'),n));f.appendChild(field(tr('status'),s));f.appendChild(field(tr('note'),t));r.appendChild(f);box.appendChild(r)})});
 $('#ck-notes').value=gnotes||''}
function payload(status){collect();var items=Object.keys(vals).map(function(k){var v=vals[k];return{key:k,observed:v.observed===''?null:Number(v.observed),status:v.status,note:v.note}});
 return{id:draftId||undefined,trolley_id:tid,status:status,items:items,notes:gnotes,lang:S.lang}}
function post(status){return api(CFG.checklists,{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify(payload(status))})}
function msg(k,bad){var m=$('#ck-msg');m.textContent=k?tr(k):'';m.className='msg'+(bad?' err':'')}
$('#ck-draft').onclick=function(){msg('saving');post('draft').then(function(j){draftId=j.id;msg('draft_saved')}).catch(function(e){msg(e.status===403?'no_perm':'ck_err',1)})};
$('#ck-submit').onclick=function(){
 collect();var first=null;
 $('#ck-comps').querySelectorAll('.ir').forEach(function(r){var v=vals[r.dataset.key]||{};var n=r.querySelector('input[type=number]'),s=r.querySelector('select');
  var a=v.observed===''||v.observed==null,b=!v.status;n.setAttribute('aria-invalid',a);s.setAttribute('aria-invalid',b);r.classList.toggle('bad',a||b);if((a||b)&&!first)first=r});
 if(first){msg('incomplete',1);first.scrollIntoView({block:'center'});first.querySelector('[aria-invalid=true]').focus();return}
 msg('saving');var btn=this;btn.disabled=true;
 post('submitted').then(function(j){
  $('#ck-form').hidden=true;$('#ck-done').hidden=false;
  var b=$('#done-b');b.className='badge '+j.outcome;b.textContent=tr('out_'+j.outcome);
  $('#done-esc').textContent=j.outcome==='attention'?(j.escalation||tr('esc_def')):'';
  $('#done-h').href='?view=history';$('#done-t').href=CFG.pages.trolleys;window.scrollTo(0,0);
 }).catch(function(e){btn.disabled=false;msg(e.status===422?'incomplete':e.status===403?'no_perm':'ck_err',1)})};
function loadNew(){
 lastLang=S.lang;
 if(!CFG.trolleys||!CFG.checklists)return state('no_ep',1);
 if(!PM.logged)return fail({status:401});
 skel(tid?'form':'rows',3);
 if(!tid){api(CFG.trolleys+'?'+L()).then(function(list){state();$('#pick').hidden=false;var s=$('#pick-sel');s.textContent='';list.forEach(function(t){var o=el('option',0,t.title+(t.department?' — '+t.department:''));o.value=t.id;s.appendChild(o)});s.setAttribute('aria-label',tr('ck_pick'))}).catch(fail);return}
 var pd=draft?Promise.resolve(draft):api(CFG.checklists+'/draft?trolley_id='+tid);
 Promise.all([api(CFG.trolleys+'/'+tid+'?'+L()),pd]).then(function(r){
  D=r[0];
  if(!draft){draft=r[1];draftId=draft.id;(draft.items||[]).forEach(function(i){vals[i.key]={observed:i.observed,status:i.status,note:i.note}});gnotes=draft.notes||''}
  if(!(D.compartments||[]).some(function(c){return c.items&&c.items.length}))return state('no_cfg',1);
  state();$('#ck-form').hidden=false;renderForm()}).catch(fail)}
$('#pick-go').onclick=function(){var v=$('#pick-sel').value;if(v)location.search='?trolley='+encodeURIComponent(v)};

/* ===== History ===== */
function params(extra){var p=new URLSearchParams();[['q','h-q'],['trolley_id','h-tr'],['status','h-st'],['from','h-from'],['to','h-to'],['scope','h-scope']].forEach(function(x){var v=$('#'+x[1]).value;if(v)p.set(x[0],v)});p.set('lang',S.lang);for(var k in extra)p.set(k,extra[k]);return p.toString()}
function initFilters(){
 $('#h-q').placeholder=tr('h_q');$('#h-q').setAttribute('aria-label',tr('h_q'));
 var st=$('#h-st'),cv=st.value;st.textContent='';[['',tr('all_st')],['draft',tr('st_draft')],['ok',tr('out_ok')],['attention',tr('out_attention')]].forEach(function(x){var o=el('option',0,x[1]);o.value=x[0];st.appendChild(o)});st.value=cv;
 var sc=$('#h-scope'),cs=sc.value;sc.textContent='';[['',tr('mine')],['all',tr('all')]].forEach(function(x){var o=el('option',0,x[1]);o.value=x[0];sc.appendChild(o)});sc.value=cs}
function loadTrolleyFilter(){api(CFG.trolleys+'?'+L()).then(function(list){var s=$('#h-tr'),c=s.value;s.textContent='';var o=el('option',0,tr('all_tr'));o.value='';s.appendChild(o);list.forEach(function(t){var x=el('option',0,t.title);x.value=t.id;s.appendChild(x)});s.value=c}).catch(function(){})}
function loadHist(){
 lastLang=S.lang;initFilters();
 if(!CFG.checklists)return state('no_ep',1);if(!PM.logged)return fail({status:401});
 skel('rows',4);
 api(CFG.checklists+'?'+params({page:page})).then(function(j){
  state();var showAll=j.can_review;$('#h-scope').hidden=!showAll;$('#h-exp').hidden=!showAll;
  var g=$('#h-list');g.textContent='';$('#h-sum').textContent=j.total+' '+tr('total');
  if(!j.items.length)g.appendChild(el('p','state',tr('none')));
  j.items.forEach(function(r){var c=el('div','card');var top=el('div','hr');top.appendChild(el('h3',0,r.trolley));top.appendChild(badge(r));c.appendChild(top);
   c.appendChild(el('p',0,when(r.date)+(r.user?' · '+r.user:'')));
   if(r.status==='submitted')c.appendChild(el('p','state',r.issues+' '+tr('issues')+' ('+r.items+')'));
   var b=el('button','chip',tr('view'));b.type='button';b.style.marginTop='10px';b.onclick=function(){openDetail(r.id)};c.appendChild(b);g.appendChild(c)});
  $('#h-pg').textContent=tr('page')+' '+j.page+' '+tr('of')+' '+Math.max(1,j.pages);$('#h-prev').disabled=j.page<=1;$('#h-next').disabled=j.page>=j.pages;
 }).catch(fail)}
function openDetail(id){
 api(CFG.checklists+'/'+id+'?'+L()).then(function(j){
  var b=$('#hd-b');b.textContent='';var top=el('div','hr');top.appendChild(el('h3',0,j.trolley));top.appendChild(badge(j));b.appendChild(top);
  b.appendChild(el('p',0,when(j.date)+(j.user?' · '+j.user:'')));
  if(j.escalation){var e=el('div','card');e.appendChild(el('strong',0,tr('escalation')));e.appendChild(el('p','pre',j.escalation));b.appendChild(e)}
  if(j.notes)b.appendChild(el('p','pre',j.notes));
  var w=el('div','scr'),t=el('table','it'),hd=el('tr');[tr('item'),tr('expected'),tr('observed'),tr('status'),tr('note')].forEach(function(x){hd.appendChild(el('th',0,x))});t.appendChild(hd);
  j.items.forEach(function(i){var r=el('tr');[i.name,i.expected,i.observed==null?'':i.observed,i.status?tr('s_'+i.status):'',i.note].forEach(function(x){r.appendChild(el('td',0,String(x)))});t.appendChild(r)});
  w.appendChild(t);b.appendChild(w);b.appendChild(el('p','state',tr('not_proof')));
  var d=$('#hd');if(d.showModal)d.showModal();else d.setAttribute('open','')}).catch(fail)}
$('#hd-x').onclick=function(){var d=$('#hd');if(d.close)d.close();else d.removeAttribute('open')};
function again(){page=1;loadHist()}
['h-tr','h-st','h-from','h-to','h-scope'].forEach(function(i){$('#'+i).onchange=again});
$('#h-q').oninput=function(){clearTimeout(timer);timer=setTimeout(again,300)};
$('#h-prev').onclick=function(){page--;loadHist()};$('#h-next').onclick=function(){page++;loadHist()};
$('#h-exp').onclick=function(){var b=this;b.disabled=true;
 fetch(CFG.checklists+'/export?'+params({scope:'all'}),{credentials:'same-origin',headers:{'X-WP-Nonce':nonce()}}).then(function(r){if(!r.ok)throw 0;return r.blob()}).then(function(bl){var a=document.createElement('a');a.href=URL.createObjectURL(bl);a.download='pinomed-checklists.csv';document.body.appendChild(a);a.click();a.remove();setTimeout(function(){URL.revokeObjectURL(a.href)},2000)}).catch(function(){state('ck_err',1)}).then(function(){b.disabled=false})};

PM.hooks.push(function(){if(lastLang&&lastLang!==S.lang){if(hist){loadTrolleyFilter();loadHist()}else{if(!$('#ck-form').hidden)collect();loadNew()}}});
PM.repaint();
if(hist){initFilters();if(PM.logged&&CFG.trolleys)loadTrolleyFilter();loadHist()}else loadNew();
})();
