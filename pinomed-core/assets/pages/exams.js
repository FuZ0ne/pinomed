(function(){
var PM=window.PM;if(!PM||!document.getElementById('v-list'))return;
var $=PM.$,$$=PM.$$,el=PM.el,tr=PM.tr,CFG=PM.CFG,T=PM.T,S=PM.S;
Object.assign(T.fa,{ex_exams:'آزمون‌ها',ex_hist:'نتایج من',ex_back:'بازگشت به آزمون‌ها',submit:'ثبت پاسخ‌ها',start:'شروع آزمون',ex_review_btn:'مرور آزمون',rv_back:'بازگشت به نتایج من',ex_alldone:'امروز همهٔ آزمون‌های موجود را انجام داده‌اید. فردا دوباره می‌توانید شرکت کنید. نتایج و پاسخ‌ها را در «نتایج من» ببینید.',ex_done_today:'این آزمون را امروز انجام داده‌اید. فردا دوباره می‌توانید در آن شرکت کنید.',rv_removed:'برخی سؤال‌ها بعد از این آزمون از آزمون حذف شده‌اند و در این مرور نمایش داده نمی‌شوند.',login_start:'ورود برای شروع آزمون',ex_q:'سؤال',ex_pass:'نمره قبولی',best:'بهترین نتیجه',attempts:'تعداد دفعات',passed:'قبول',failed:'مردود',none:'آزمونی یافت نشد.',no_att:'نتیجه‌ای ثبت نشده است.',answered:'پاسخ داده‌شده',of:'از',res_t:'نتیجه آزمون',res_pass_t:'نمره قبولی',incomplete:'لطفاً به همه سؤال‌ها پاسخ دهید.',ex_err:'عملیات انجام نشد. دوباره تلاش کنید.',ex_nf:'یافت نشد.',rate:'تعداد تلاش‌ها زیاد است. کمی بعد دوباره امتحان کنید.',expired:'نشست آزمون منقضی شد. آزمون را دوباره باز کنید.',no_ep:'مسیر داده تنظیم نشده است.',saving:'در حال ثبت…',mine:'نتایج من',all:'همه کارکنان',prev:'قبلی',next:'بعدی',page:'صفحه',total:'مورد',correct:'درست',wrong:'نادرست',review_t:'مرور پاسخ‌ها',rv_ok:'پاسخ شما درست بود',rv_no:'پاسخ شما نادرست بود',rv_yours:'پاسخ شما',rv_right:'پاسخ درست',expl_t:'توضیح'});
Object.assign(T.en,{ex_exams:'Exams',ex_hist:'My results',ex_back:'Back to exams',submit:'Submit answers',start:'Start exam',ex_review_btn:'Review',rv_back:'Back to my results',ex_alldone:'You have completed all available exams today. You can take them again tomorrow. See your results and answers in “My results”.',ex_done_today:'You already took this exam today. You can take it again tomorrow.',rv_removed:'Some questions were removed from the exam after this attempt and are not shown in this review.',login_start:'Log in to start',ex_q:'questions',ex_pass:'Pass mark',best:'Best result',attempts:'Attempts',passed:'Passed',failed:'Not passed',none:'No exams found.',no_att:'No results yet.',answered:'Answered',of:'of',res_t:'Exam result',res_pass_t:'Pass mark',incomplete:'Please answer every question.',ex_err:'Something went wrong. Please try again.',ex_nf:'Not found.',rate:'Too many attempts. Try again later.',expired:'The exam session expired. Please open the exam again.',no_ep:'The data route is not configured.',saving:'Submitting…',mine:'My results',all:'All staff',prev:'Previous',next:'Next',page:'Page',total:'records',correct:'Correct',wrong:'Incorrect',review_t:'Answer review',rv_ok:'Your answer was correct',rv_no:'Your answer was incorrect',rv_yours:'Your answer',rv_right:'Correct answer',expl_t:'Explanation'});
var qs=new URLSearchParams(location.search),eid=parseInt(qs.get('exam'),10)||0,aid=parseInt(qs.get('attempt'),10)||0,tab=qs.get('tab')||'exams';
if(!PM.logged&&(eid||aid||tab==='history')){location.replace(CFG.pages.login+'?next='+encodeURIComponent(location.pathname+location.search));return}
var view=eid?'take':aid?'review':tab==='history'?'hist':'exams';
var X=null,ans={},result=null,lastLang=null,page=1;
function nonce(){return(window.wpApiSettings&&wpApiSettings.nonce)||''}
function api(u,o){o=o||{};o.credentials='same-origin';o.headers=Object.assign({'X-WP-Nonce':nonce()},o.headers||{});return fetch(u,o).then(function(r){return r.json().catch(function(){return null}).then(function(j){if(!r.ok){var e=new Error('http');e.status=r.status;e.body=j;throw e}return j})})}
function skel(kind,n){state();PM.skShow($('#ex-state'),kind,n)}
function state(k,bad){var s=$('#ex-state');s.textContent=k?tr(k):'';s.className='state msg'+(bad?' err':'')}
function doneToday(){['v-list','v-take','v-hist','v-review'].forEach(function(i){$('#'+i).hidden=true});state();$('#ex-done').hidden=false;$('#ex-done-hist').href=base+'?tab=history'}
function fail(e){var code=e.body&&e.body.code;if(code==='pm_done_today')return doneToday();['v-list','v-take','v-hist','v-review'].forEach(function(i){$('#'+i).hidden=true});state(e.status===404?'ex_nf':e.status===429?'rate':e.status===409?'expired':'ex_err',1)}
function L(){return 'lang='+S.lang}
function when(iso){try{return new Date(iso).toLocaleString(S.lang==='fa'?'fa-IR':'en-US',{dateStyle:'medium',timeStyle:'short'})}catch(e){return iso}}
function nf(n){return S.lang==='fa'?Number(n).toLocaleString('fa-IR'):String(n)}
function pbadge(ok){return el('span','badge '+(ok?'ok':'no'),tr(ok?'passed':'failed'))}
var base=location.pathname;
$('#tab-exams').href=base;$('#tab-hist').href=base+'?tab=history';if(!PM.logged)$('#tab-hist').hidden=true;
var cur=(view==='take'||view==='exams')?'exams':'hist';
['exams','hist'].forEach(function(k){$('#tab-'+k).setAttribute('aria-selected',k===cur)});
$('#v-list').hidden=view!=='exams';$('#v-take').hidden=view!=='take';$('#v-hist').hidden=view!=='hist';$('#v-review').hidden=view!=='review';

/* ===== Exam list: only NEW exams (ones this member has not taken); taken ones are in My results ===== */
function loadList(){
 lastLang=S.lang;if(!CFG.exams)return state('no_ep',1);skel('cards',3);
 api(CFG.exams+'?'+L()).then(function(all){state();var g=$('#ex-grid');g.textContent='';
  var list=all.filter(function(x){return !(PM.logged&&x.done_today)});
  if(!list.length){var p=el('p','state',tr(all.length&&PM.logged?'ex_alldone':'none'));g.appendChild(p);if(all.length&&PM.logged){var h=el('a','btn p',tr('ex_hist'));h.href=base+'?tab=history';h.style.marginTop='12px';g.appendChild(h)}}
  list.forEach(function(x){var c=el('div','card');c.appendChild(el('h3',0,x.title));
   if(x.excerpt)c.appendChild(el('p',0,x.excerpt));
   c.appendChild(el('p','state',nf(x.questions)+' '+tr('ex_q')+' · '+tr('ex_pass')+': '+nf(x.pass_percent)+'%'));
   var a=el('a','btn p',tr(PM.logged?'start':'login_start'));a.href=PM.logged?base+'?exam='+x.id:CFG.pages.login+'?next='+encodeURIComponent(base+'?exam='+x.id);a.style.marginTop='12px';c.appendChild(a);g.appendChild(c)})}).catch(fail)}

/* ===== Take an exam (server shuffles; answers use each option's original index) ===== */
function count(){var n=0;X.questions.forEach(function(q){if(ans[q.id]!==undefined)n++});$('#ex-prog').textContent=tr('answered')+': '+nf(n)+' '+tr('of')+' '+nf(X.questions.length)}
function renderQs(){
 $('#ex-t').textContent=X.title;$('#ex-d').textContent=X.description||'';$('#ex-meta').textContent=nf(X.questions.length)+' '+tr('ex_q')+' · '+tr('ex_pass')+': '+nf(X.pass_percent)+'%';$('#ex-back').href=base;
 var box=$('#ex-qs');box.textContent='';
 X.questions.forEach(function(q,i){
  var f=el('fieldset','q');f.dataset.id=q.id;f.appendChild(el('legend',0,nf(i+1)+'. '+q.text));
  q.options.forEach(function(o){var l=el('label','opt');var r=el('input');r.type='radio';r.name='q_'+q.id;r.value=o.v;r.checked=ans[q.id]===o.v;
   r.onchange=function(){ans[q.id]=o.v;f.classList.remove('bad');count()};l.appendChild(r);l.appendChild(el('span',0,o.t));f.appendChild(l)});
  box.appendChild(f)});count()}
function msg(k,bad){var m=$('#ex-msg');m.textContent=k?tr(k):'';m.className='msg'+(bad?' err':'')}
$('#ex-submit').onclick=function(){
 var first=null;X.questions.forEach(function(q){var bad=ans[q.id]===undefined;var f=document.querySelector('[data-id="'+q.id+'"]');f.classList.toggle('bad',bad);if(bad&&!first)first=f});
 if(first){msg('incomplete',1);first.scrollIntoView({block:'center'});first.querySelector('input').focus();return}
 var b=this;b.disabled=true;msg('saving');
 api(CFG.exams+'/'+eid+'/attempts',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({answers:ans,token:X.token,lang:S.lang})}).then(function(j){result=j;msg();showResult()}).catch(function(e){if(e.body&&e.body.code==='pm_done_today')return doneToday();b.disabled=false;msg(e.status===429?'rate':e.status===422?'incomplete':e.status===409?'expired':'ex_err',1)})};
/* one question of a review: question, every option marked (correct / your answer), explanation */
function reviewList(rv,rows){
 rows.forEach(function(r,i){
  var f=el('div','q rv '+(r.correct?'rv-ok':'rv-no'));f.appendChild(el('strong',0,nf(i+1)+'. '+r.text));
  f.appendChild(el('span','badge '+(r.correct?'ok':'no'),tr(r.correct?'rv_ok':'rv_no')));
  r.options.forEach(function(o){var cls='opt'+(o.v===r.correct_index?' right':o.v===r.selected?' wrong':'');var mark=o.v===r.correct_index?' ✓ '+tr('rv_right'):o.v===r.selected?' ✗ '+tr('rv_yours'):'';f.appendChild(el('div',cls,o.t+mark))});
  if(r.explanation){var ex=el('div','expl');ex.appendChild(el('strong',0,tr('expl_t')+': '));ex.appendChild(el('span','pre',r.explanation));f.appendChild(ex)}
  rv.appendChild(f)})}
function showResult(){
 var j=result;$('#ex-form').hidden=true;$('#ex-res').hidden=false;
 $('#res-score').textContent=nf(j.score)+' / '+nf(j.total)+' ('+nf(j.percent)+'%)';
 var b=$('#res-b');b.className='badge '+(j.passed?'ok':'no');b.textContent=tr(j.passed?'passed':'failed');
 $('#res-pass').textContent=tr('res_pass_t')+': '+nf(j.pass_percent)+'%';$('#res-hist').href=base+'?tab=history';
 var rv=$('#ex-review');rv.textContent='';rv.hidden=!(j.review&&j.review.length);
 if(j.review&&j.review.length){rv.appendChild(el('h2',0,tr('review_t')));
  var rows=[];j.review.forEach(function(r){var q=X.questions.filter(function(x){return x.id===r.id})[0];if(q)rows.push({text:q.text,options:q.options,selected:r.selected,correct_index:r.correct_index,correct:r.correct,explanation:r.explanation})});
  reviewList(rv,rows)}
 window.scrollTo(0,0)}
function loadTake(){
 lastLang=S.lang;if(!CFG.exams)return state('no_ep',1);if(!X)skel('form',3);
 api(CFG.exams+'/'+eid+'?'+L()).then(function(j){X=j;state();renderQs();if(result)showResult()}).catch(fail)}

/* ===== My results ===== */
function loadHist(){
 lastLang=S.lang;if(!CFG.exams)return state('no_ep',1);
 var sc=$('#h-scope'),cs=sc.value;sc.textContent='';[['',tr('mine')],['all',tr('all')]].forEach(function(x){var o=el('option',0,x[1]);o.value=x[0];sc.appendChild(o)});sc.value=cs;
 skel('rows',4);var p=new URLSearchParams({page:page,lang:S.lang});if(sc.value)p.set('scope',sc.value);
 api(CFG.exams+'/attempts?'+p.toString()).then(function(j){state();sc.hidden=!j.can_review;
  $('#h-sum').textContent=nf(j.total)+' '+tr('total');var g=$('#h-list');g.textContent='';if(!j.items.length)g.appendChild(el('p','state',tr('no_att')));
  j.items.forEach(function(r){var c=el('div','card');var h=el('div','hr');h.appendChild(el('h3',0,r.exam));h.appendChild(pbadge(r.passed));c.appendChild(h);
   c.appendChild(el('p',0,nf(r.score)+' / '+nf(r.total)+' ('+nf(r.percent)+'%)'));c.appendChild(el('p','state',when(r.date)+(r.user?' · '+r.user:'')));
   if(!r.user){var rb=el('a','btn s',tr('ex_review_btn'));rb.href=base+'?attempt='+r.id;rb.style.marginTop='10px';c.appendChild(rb)}
   g.appendChild(c)});
  $('#h-pg').textContent=tr('page')+' '+nf(j.page)+' '+tr('of')+' '+nf(Math.max(1,j.pages));$('#h-prev').disabled=j.page<=1;$('#h-next').disabled=j.page>=j.pages}).catch(fail)}
$('#h-scope').onchange=function(){page=1;loadHist()};$('#h-prev').onclick=function(){page--;loadHist()};$('#h-next').onclick=function(){page++;loadHist()};

/* ===== Review of one past attempt (own results only) ===== */
function loadReview(){
 lastLang=S.lang;if(!CFG.exams)return state('no_ep',1);skel('rows',3);
 api(CFG.exams+'/attempts/'+aid+'?'+L()).then(function(j){state();
  $('#rv-back').href=base+'?tab=history';$('#rv-t').textContent=j.exam;
  $('#rv-score').textContent=nf(j.score)+' / '+nf(j.total)+' ('+nf(j.percent)+'%)';
  var b=$('#rv-b');b.className='badge '+(j.passed?'ok':'no');b.textContent=tr(j.passed?'passed':'failed');
  $('#rv-meta').textContent=when(j.date)+' · '+tr('res_pass_t')+': '+nf(j.pass_percent)+'%';
  $('#rv-removed').hidden=!j.removed;var l=$('#rv-list');l.textContent='';reviewList(l,j.items)}).catch(fail)}

function boot(){({exams:loadList,take:loadTake,hist:loadHist,review:loadReview})[view]()}
PM.hooks.push(function(){if(lastLang&&lastLang!==S.lang){if(view==='take'){X=null}boot()}});
PM.repaint();boot();
})();
