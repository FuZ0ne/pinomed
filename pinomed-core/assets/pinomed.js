
(function(){
document.body.classList.add('pm-on');
var P=window.PINOMED||{},API=P.api||'/wp-json/pinomed/v1';
var CFG={
 pages:Object.assign({home:'/',trolleys:'/trolleys/',checklists:'/checklists/',exams:'/exams/',login:'/account/',lost:'/wp-login.php?action=lostpassword',profile:'/profile/',howto:'/how-to-use/',privacy:'/privacy-policy/',settings:'/settings/',contact:'/contact-us/',about:'/about-us/'},P.pages||{}),
 api:API,trolleys:API+'/trolleys',checklists:API+'/checklists',exams:API+'/exams',progress:API+'/progress',chats:API+'/chats',chatStream:API+'/chat/stream',activity:API+'/activity',chat:API+'/chat',
 version:P.version||'1.9.6',contact:P.contact||{},
 pwa:P.pwa||null
};
if(P.pages&&P.pages.account)CFG.pages.login=P.pages.account;
var T={fa:{n_home:'خانه',n_ai:'دستیار',n_trolleys:'ترالی‌ها',n_checklists:'چک‌لیست‌ها',n_exams:'آزمون‌ها',settings:'تنظیمات',
 hero_t:'به سامانه PinoMed خوش آمدید',hero_d:'مدیریت تجهیزات بیمارستانی و آزمون‌های آموزشی: بازرسی روزانه ترالی‌ها، مستندات تأییدشده و دستیار هوشمند.',btn_how:'آموزش استفاده',
 h_tools:'ابزارها',c1t:'چک‌لیست روزانه',c1d:'تعداد تجهیزات را ثبت کنید، وضعیت آن‌ها را بررسی کنید و موارد کسری یا منقضی را گزارش دهید.',
 c2t:'آزمون‌ها',c2d:'آزمون‌های تصادفی از بانک سؤال، همراه با پاسخ و توضیح.',
 c3t:'دستیار هوشمند',c3d:'درباره مستندات پزشکی تأییدشده سؤال بپرسید و پاسخ‌های مرجع‌دار دریافت کنید.',
 c4t:'ترالی‌ها',c4d:'کشوها، تجهیزات، داروها و اقلام اورژانسی ترالی‌های پزشکی را مرور کنید.',
 h_act:'فعالیت‌های من',loading:'در حال بارگذاری…',act_login:'برای دیدن فعالیت‌های خود وارد شوید.',act_none:'هنوز فعالیتی ثبت نشده است.',act_err:'بارگذاری فعالیت‌ها ممکن نشد.',login:'ورود',
 privacy:'حریم خصوصی',version:'نسخه',support:'پشتیبانی',support_none:'پشتیبانی: با مدیر سامانه تماس بگیرید',
 acct:'حساب کاربری',theme:'حالت تیره',lang_btn:'English',lang_aria:'Switch to English',
 ai_title:'دستیار PinoMed',ai_send:'ارسال',ai_clear:'گفتگوی جدید',ai_hist:'تاریخچه',ai_del:'حذف',ai_delall:'حذف همه گفتگوها',ai_confirm:'این گفتگو برای همیشه حذف شود؟',ai_confirm_all:'همه گفتگوهای ذخیره‌شده شما برای همیشه حذف شوند؟',ai_hist_none:'هنوز گفتگویی ذخیره نشده است.',ai_hist_t:'گفتگوهای ذخیره‌شده',ai_close:'بستن',ai_ph:'پیام خود را بنویسید…',ai_open:'باز کردن دستیار هوشمند',ai_disc:'پاسخ‌ها جایگزین سیاست‌های رسمی بیمارستان نیستند. گفتگوهای شما در تاریخچهٔ حساب شما ذخیره می‌شوند و می‌توانید آن‌ها را حذف کنید.',
 ai_err:'ارتباط با دستیار برقرار نشد. اتصال را بررسی کنید و دوباره تلاش کنید.',ai_retry:'تلاش مجدد',ai_fb:'آیا این پاسخ مفید بود؟',off_bar:'حالت آفلاین: فقط اطلاعات عمومی ذخیره‌شده نمایش داده می‌شود و ممکن است قدیمی باشد. ورود و بخش‌هایی که به حساب نیاز دارند به اینترنت نیاز دارند.',off_saved:'آخرین ذخیره:',ai_up:'مفید بود',ai_down:'مفید نبود',ai_rate:'تعداد پیام‌ها زیاد است. کمی صبر کنید و دوباره تلاش کنید.',ai_slow:'پاسخ‌گویی بیش از حد طول کشید. سؤال را کوتاه‌تر بپرسید یا دوباره تلاش کنید.',ai_wait:'در حال پاسخ‌دهی…',ai_src:'منابع',ai_login:'برای استفاده از دستیار وارد شوید.'},
en:{n_home:'Home',n_ai:'Assistant',n_trolleys:'Trolleys',n_checklists:'Checklists',n_exams:'Exams',settings:'Settings',
 hero_t:'Welcome to PinoMed',hero_d:'Hospital equipment management and training exams: daily trolley inspections, approved documentation and an AI assistant.',btn_how:'How to Use',
 h_tools:'Tools',c1t:'Daily Checklist',c1d:'Track equipment quantities, inspect their condition, and report missing or expired items.',
 c2t:'Exams',c2d:'Random quizzes from a question bank, with answers and explanations.',
 c3t:'Smart AI Assistant',c3d:'Ask questions about verified medical documents and receive reliable, reference-based answers.',
 c4t:'Medical Trolleys',c4d:'Explore medical trolley drawers, equipment, medications, and emergency supplies.',
 h_act:'My activity',loading:'Loading…',act_login:'Log in to see your activity.',act_none:'No activity recorded yet.',act_err:'Could not load activity.',login:'Log in',
 privacy:'Privacy Policy',version:'Version',support:'Support',support_none:'Support: contact your PinoMed administrator',
 acct:'Account',theme:'Dark mode',lang_btn:'فارسی',lang_aria:'تغییر به فارسی',
 ai_title:'PinoMed Assistant',ai_send:'Send',ai_clear:'New chat',ai_hist:'History',ai_del:'Delete',ai_delall:'Delete all chats',ai_confirm:'Delete this chat permanently?',ai_confirm_all:'Permanently delete all your saved chats?',ai_hist_none:'No saved chats yet.',ai_hist_t:'Saved chats',ai_close:'Close',ai_ph:'Type your message…',ai_open:'Open AI assistant',ai_disc:'Answers do not replace official hospital policy. Your chats are saved in your account history and you can delete them.',
 ai_err:'Could not reach the assistant. Check the connection and try again.',ai_retry:'Retry',ai_fb:'Was this answer helpful?',off_bar:'Offline mode: only saved public information is shown and it may be out of date. Logging in and parts that need your account require internet.',off_saved:'Last saved:',ai_up:'Helpful',ai_down:'Not helpful',ai_rate:'Too many messages. Please wait a moment and try again.',ai_slow:'The assistant took too long. Try a shorter question or try again.',ai_wait:'Thinking…',ai_src:'Sources',ai_login:'Log in to use the assistant.'}};
var $=function(s){return document.querySelector(s)},$$=function(s){return [].slice.call(document.querySelectorAll(s))};
var S={lang:'fa',theme:null},root=document.documentElement,mq=matchMedia('(prefers-color-scheme: dark)');
try{S.lang=localStorage.getItem('pm_lang')==='en'?'en':'fa';S.theme=localStorage.getItem('pm_theme')}catch(e){}
function tr(k){var o=(P.texts||{})[S.lang];return o&&o[k]?o[k]:T[S.lang][k]}
function isDark(){return S.theme?S.theme==='dark':mq.matches}
function paintTheme(){root.setAttribute('data-pm-theme',isDark()?'dark':'light');(PM.themeHooks||[]).forEach(function(f){f()})}
function setTheme(m){S.theme=m==='dark'?'dark':'light';try{localStorage.setItem('pm_theme',S.theme)}catch(e){}paintTheme()}
mq.addEventListener('change',function(){if(!S.theme)paintTheme()});
var logged=document.body.classList.contains('logged-in');
function path(u){return u.replace(/\/+$/,'')||'/'}
function paintLang(){
 root.lang=S.lang;root.dir=S.lang==='en'?'ltr':'rtl';
 $$('[data-i18n]').forEach(function(e){e.textContent=tr(e.getAttribute('data-i18n'))});
 $('#lang').textContent=tr('lang_btn');$('#lang').setAttribute('aria-label',tr('lang_aria'));
 $('#gear').setAttribute('aria-label',tr('settings'));$('#gear').title=tr('settings');
 $('#ct').textContent=tr('ai_title');$('#snd').textContent=tr('ai_send');$('#clr').textContent=tr('ai_clear');$('#hst').textContent=tr('ai_hist');$('#cls').textContent=tr('ai_close');
 $('#inp').placeholder=tr('ai_ph');$('#inp').setAttribute('aria-label',tr('ai_ph'));$('#fab').setAttribute('aria-label',tr('ai_open'));$('#disc').textContent=tr('ai_disc');
 paintTheme();renderChat();(PM.hooks||[]).forEach(function(f){f()});
}
$('#lang').onclick=function(){S.lang=S.lang==='fa'?'en':'fa';try{localStorage.setItem('pm_lang',S.lang)}catch(e){}paintLang()};
$$('[data-go]').forEach(function(a){var u=CFG.pages[a.dataset.go];a.href=u||'#';if(path(u||'')===path(location.pathname)&&(a.closest('nav')||a.id==='gear'))a.setAttribute('aria-current','page')});
$$('[data-open-chat]').forEach(function(b){b.onclick=function(e){if(e)e.preventDefault();toggleChat(true)}});

function el(t,c,x){var e=document.createElement(t);if(c)e.className=c;if(x!==undefined)e.textContent=x;return e}
function getJSON(u){return fetch(u,{credentials:'same-origin',headers:{'X-WP-Nonce':(window.wpApiSettings&&wpApiSettings.nonce)||''}}).then(function(r){if(!r.ok)throw 0;return r.json()})}

/* ===== AI chat: real backend only ===== */
var msgs=[],convId=null,last=null;
try{var sv=JSON.parse(sessionStorage.getItem('pm_chat')||'null');if(sv&&logged){msgs=sv.m||[];convId=sv.c||null}}catch(e){}
var busy=false,pending=null,rev=null,reduce=window.matchMedia?matchMedia('(prefers-reduced-motion: reduce)'):{matches:false};
function save(){try{sessionStorage.setItem('pm_chat',JSON.stringify({m:msgs.filter(function(m){return m.r!=='e'}),c:convId}))}catch(e){}}
function nearEnd(b,px){return b.scrollHeight-b.scrollTop-b.clientHeight<(px||90)}
function toEnd(b,smooth){if(smooth&&!reduce.matches&&b.scrollTo)b.scrollTo({top:b.scrollHeight,behavior:'smooth'});else b.scrollTop=b.scrollHeight}
function srcNote(src,anim){
 var d=el('div','note src'+(anim?' in':''));d.appendChild(document.createTextNode(tr('ai_src')+': '));
 src.forEach(function(s,i){
  if(i)d.appendChild(document.createTextNode(', '));
  var label=(s.title||'')+(s.reference?' ('+s.reference+')':'')||s.reference||'';
  if(s.trolley_id&&CFG.pages&&CFG.pages.trolleys){var a=el('a',0,label);a.href=CFG.pages.trolleys+'?trolley='+encodeURIComponent(s.trolley_id);d.appendChild(a)}
  else d.appendChild(document.createTextNode(label))});
 return d}
function bubble(m,animate){
 var d=el('div','m '+(m.r==='u'?'u':m.r==='e'?'e':'a')+(animate?' in':''));d.appendChild(document.createTextNode(m.t));
 if(m.r==='a'&&m.src&&m.src.length)d.appendChild(srcNote(m.src,false));
 if(m.r==='a'&&m.id)d.appendChild(fbEl(m));
 if(m.r==='e'){var b=el('button','chip',tr('ai_retry'));b.type='button';b.onclick=function(){send(last,true)};d.appendChild(b)}
 return d}
function dots(){var d=el('div','m t in');d.setAttribute('role','status');d.appendChild(el('span','sr',tr('ai_wait')));for(var i=0;i<3;i++)d.appendChild(el('i'));return d}
/* Full rebuild (no animation): used when the whole conversation is replaced (history, clear, language change). */
function renderChat(){
 if(rev){cancelAnimationFrame(rev.id);rev=null}
 var box=$('#msgs');box.textContent='';
 msgs.forEach(function(m){box.appendChild(bubble(m,false))});
 if(busy&&pending)box.appendChild(pending);
 toEnd(box);save()}
/* Adds one message with an entrance animation, without touching the others. */
function addMsg(m){var box=$('#msgs'),stick=nearEnd(box);msgs.push(m);var d=bubble(m,true);box.appendChild(d);if(stick)toEnd(box,true);save();return d}
function think(on){
 busy=on;$('#snd').disabled=on;$('#cf').setAttribute('aria-busy',on?'true':'false');var box=$('#msgs');
 if(on){pending=dots();var st=nearEnd(box);box.appendChild(pending);if(st)toEnd(box,true)}
 else{if(pending&&pending.parentNode)pending.parentNode.removeChild(pending);pending=null}}
/* Shows a received answer word by word, fast (about 0.4 to 1.4 s whatever the length). Tap the bubble to skip. */
function reveal(d,m){
 var box=$('#msgs'),tn=document.createTextNode(''),toks=m.t.split(/(\s+)/),n=toks.length,k0=-1;
 d.textContent='';d.appendChild(tn);
 var finish=function(){tn.data=m.t;d.classList.remove('typing');d.onclick=null;
  if(m.src&&m.src.length)d.appendChild(srcNote(m.src,true));
  if(m.id)d.appendChild(fbEl(m));
  if(nearEnd(box,160))toEnd(box,true);
  if(rev&&rev.d===d)rev=null};
 if(reduce.matches||n<6){finish();return}
 var dur=Math.min(1400,Math.max(360,m.t.length*6)),t0=performance.now(),pin=true;
 d.classList.add('typing');
 var r=rev={d:d,done:finish,id:0};
 function step(now){
  var t=Math.min(1,(now-t0)/dur),p=1-Math.pow(1-t,2.4),k=Math.max(1,Math.floor(p*n));
  if(k0>0&&!nearEnd(box,150))pin=false;
  if(k!==k0){k0=k;tn.data=toks.slice(0,k).join('')}
  if(pin)box.scrollTop=box.scrollHeight;
  if(t<1)r.id=requestAnimationFrame(step);else finish()}
 d.onclick=function(){if(rev&&rev.d===d){cancelAnimationFrame(rev.id);finish()}};
 r.id=requestAnimationFrame(step)}
/* ----- thumbs up / down on an answer (saved with the member's own chat; admins only see totals per document) ----- */
var SVGNS='http://www.w3.org/2000/svg',ICON_UP='M14 9V5a3 3 0 0 0-3-3l-4 9v11h11.28a2 2 0 0 0 2-1.7l1.38-9a2 2 0 0 0-2-2.3zM7 22H4a2 2 0 0 1-2-2v-7a2 2 0 0 1 2-2h3',ICON_DOWN='M10 15v4a3 3 0 0 0 3 3l4-9V2H5.72a2 2 0 0 0-2 1.7l-1.38 9a2 2 0 0 0 2 2.3zm7-13h2.67A2.31 2.31 0 0 1 22 4v7a2.31 2.31 0 0 1-2.33 2H17';
function icon(path){var v=document.createElementNS(SVGNS,'svg'),p=document.createElementNS(SVGNS,'path');v.setAttribute('viewBox','0 0 24 24');v.setAttribute('aria-hidden','true');p.setAttribute('d',path);v.appendChild(p);return v}
function nonce(){return (window.wpApiSettings&&wpApiSettings.nonce)||''}
function jpost(u,o){return fetch(u,{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/json','X-WP-Nonce':nonce()},body:JSON.stringify(o)}).then(function(r){if(!r.ok)throw 0;return r.json()})}
function fbEl(m){
 var w=el('div','fb'),bs=[];w.setAttribute('role','group');w.setAttribute('aria-label',tr('ai_fb'));
 function paint(){bs.forEach(function(x){x[0].setAttribute('aria-pressed',m.rating===x[1]?'true':'false')})}
 [[1,'ai_up',ICON_UP],[-1,'ai_down',ICON_DOWN]].forEach(function(o){
  var b=el('button','fbb');b.type='button';b.title=tr(o[1]);b.setAttribute('aria-label',tr(o[1]));b.appendChild(icon(o[2]));bs.push([b,o[0]]);
  b.onclick=function(){var v=m.rating===o[0]?0:o[0],old=m.rating||0;m.rating=v;paint();save();jpost(CFG.chats+'/messages/'+m.id+'/rating',{value:v}).catch(function(){m.rating=old;paint();save()})};
  w.appendChild(b)});
 paint();return w}
function aiErr(e){var c=e&&e.code;return tr(!logged?'ai_login':c==='pm_rate'?'ai_rate':c==='pm_ai_timeout'?'ai_slow':'ai_err')}
/* ----- streamed answer: words appear as the model writes them. Falls back to the normal route if streaming is unavailable ----- */
function stream(payload,hdr,fail,plain){
 var box=$('#msgs'),d=null,tn=null,m=null,text='',buf='',finished=false,pin=true,sched=false,painted=false;
 function release(){busy=false;pending=null;$('#snd').disabled=false;$('#cf').setAttribute('aria-busy','false')}
 function begin(){
  d=pending&&pending.parentNode?pending:null;if(!d){d=el('div','m a');box.appendChild(d)}
  pending=null;d.className='m a typing';d.removeAttribute('role');d.textContent='';tn=document.createTextNode('');d.appendChild(tn);
  m={r:'a',t:'',src:[]};msgs.push(m)}
 function paint(){sched=false;if(!d)return;tn.data=text;if(painted&&!nearEnd(box,160))pin=false;painted=true;if(pin)box.scrollTop=box.scrollHeight}
 function onDelta(t){if(!d)begin();text+=t;if(!sched){sched=true;requestAnimationFrame(paint)}}
 function onDone(j){
  if(finished)return;finished=true;
  if(!d){think(false);addMsg({r:'e',t:aiErr({})});return}
  tn.data=text;d.classList.remove('typing');m.t=text;m.src=j.sources||[];m.id=j.answer_id||0;convId=j.conversation_id||convId;
  release();
  if(!d.parentNode){renderChat();return}
  if(m.src.length)d.appendChild(srcNote(m.src,true));
  if(m.id)d.appendChild(fbEl(m));
  save();if(pin||nearEnd(box,200))toEnd(box,true)}
 function onErr(j){
  if(finished)return;finished=true;
  if(d){tn.data=text;d.classList.remove('typing');m.t=text;release();save()}else think(false);   /* a partial answer stays visible */
  addMsg({r:'e',t:aiErr(j)})}
 function event(raw){
  var ev='',data='';raw.split('\n').forEach(function(l){if(l.indexOf('event:')===0)ev=l.slice(6).trim();else if(l.indexOf('data:')===0)data+=l.slice(5).trim()});
  var j;try{j=JSON.parse(data)}catch(e){return}
  if(ev==='delta')onDelta(j.t||'');else if(ev==='done')onDone(j);else if(ev==='error')onErr(j)}
 function drain(){var i;while((i=buf.indexOf('\n\n'))>-1){var raw=buf.slice(0,i);buf=buf.slice(i+2);event(raw)}}
 return fetch(CFG.chatStream,{method:'POST',credentials:'same-origin',headers:hdr,body:payload}).then(function(r){
  if((r.headers.get('Content-Type')||'').indexOf('text/event-stream')<0){
   if(r.ok||r.status===404||r.status===501)return plain();                      /* streaming not available on this site: use the normal route */
   return r.json().then(function(e){throw e},function(){throw 0})}               /* a normal JSON error such as "too many messages" */
  var rd=r.body.getReader(),dec=new TextDecoder('utf-8');
  function pump(){return rd.read().then(function(x){
   if(x.value){buf+=dec.decode(x.value,{stream:true});drain()}
   if(x.done){drain();if(!finished)onErr({});return}
   return pump()})}
  return pump()
 }).catch(function(e){if(finished)return;if(d)onErr(e&&e.code?e:{});else{finished=true;fail(e)}})}
function send(text,retry){
 if(!text||busy)return;last=text;
 if(rev){cancelAnimationFrame(rev.id);rev.done()}
 var box=$('#msgs');
 if(retry){msgs=msgs.filter(function(m){return m.r!=='e'});[].slice.call(box.querySelectorAll('.m.e')).forEach(function(x){x.parentNode.removeChild(x)})}
 else addMsg({r:'u',t:text});
 var fail=function(e){think(false);addMsg({r:'e',t:aiErr(e)})};
 if(!CFG.chat||!logged)return fail();
 think(true);
 var hdr={'Content-Type':'application/json','X-WP-Nonce':nonce()},
  payload=JSON.stringify({message:text,language:S.lang,conversation_id:convId,context:{page:location.pathname,trolley_id:parseInt(new URLSearchParams(location.search).get('trolley'),10)||undefined}});
 function plain(){
  return fetch(CFG.chat,{method:'POST',credentials:'same-origin',headers:hdr,body:payload})
  .then(function(r){if(!r.ok)return r.json().then(function(e){throw e},function(){throw 0});return r.json()})
  .then(function(j){
   convId=j.conversation_id||convId;var m={r:'a',t:j.answer,src:j.sources,id:j.answer_id||0};msgs.push(m);save();
   var d=pending;busy=false;pending=null;$('#snd').disabled=false;$('#cf').setAttribute('aria-busy','false');
   if(!d||!d.parentNode){renderChat();return}
   d.className='m a';d.removeAttribute('role');reveal(d,m)})
  .catch(fail)}
 if(CFG.chatStream&&window.ReadableStream&&window.TextDecoder)return stream(payload,hdr,fail,plain);
 return plain()}
/* ----- saved chats (history): own data only, deleted by the member ----- */
function jf(u,m){return fetch(u,{method:m||'GET',credentials:'same-origin',headers:{'X-WP-Nonce':(window.wpApiSettings&&wpApiSettings.nonce)||''}}).then(function(r){if(!r.ok)throw 0;return r.json()})}
function setView(h){var hv=!!h;$('#hl').hidden=!hv;$('#msgs').hidden=hv;$('#cf').hidden=hv;$('#disc').hidden=hv;$('#hst').setAttribute('aria-pressed',hv?'true':'false');var fx=hv?$('#hl'):$('#msgs');fx.classList.remove('fadein');void fx.offsetWidth;fx.classList.add('fadein');if(hv)loadHist();else $('#inp').focus()}
function loadHist(){var b=$('#hl');PM.skShow(b,'rows',4);
 jf(CFG.chats).then(function(list){b.textContent='';b.appendChild(el('strong',0,tr('ai_hist_t')));
  if(!list.length){b.appendChild(el('p','note',tr('ai_hist_none')));return}
  list.forEach(function(c){var row=el('div','hi'),o=el('button','hit'),dt=new Date(c.updated);o.type='button';
   o.appendChild(el('span',0,c.title||'…'));o.appendChild(el('small',0,dt.toLocaleDateString(S.lang==='fa'?'fa-IR':'en-GB')));
   o.onclick=function(){openChat(c.id)};
   var d=el('button','chip',tr('ai_del'));d.type='button';d.onclick=function(){if(confirm(tr('ai_confirm')))delChat(c.id).then(loadHist).catch(function(){})};
   row.appendChild(o);row.appendChild(d);b.appendChild(row)});
  var all=el('button','chip',tr('ai_delall'));all.type='button';all.onclick=function(){if(confirm(tr('ai_confirm_all')))jf(CFG.chats,'DELETE').then(function(){msgs=[];convId=null;renderChat();loadHist()}).catch(function(){})};b.appendChild(all)})
 .catch(function(){b.textContent='';b.appendChild(el('p','note',tr('ai_err')))})}
function openChat(id){return jf(CFG.chats+'/'+id).then(function(j){msgs=(j.messages||[]).map(function(m){return{r:m.r,t:m.t,src:m.src,id:m.id,rating:m.rating}});convId=j.conv_id||null;setView(false);renderChat();toggleChat(true)}).catch(function(){})}
function delChat(id){return jf(CFG.chats+'/'+id,'DELETE').then(function(j){if(j&&j.conv_id&&j.conv_id===convId){msgs=[];convId=null;renderChat()}})}
function toggleChat(o){var c=$('#chat'),open=o===undefined?!c.classList.contains('open'):o;c.classList.toggle('open',open);$('#fab').setAttribute('aria-expanded',open);if(open){toEnd($('#msgs'));if(!$('#cf').hidden)$('#inp').focus({preventScroll:true})}}
$('#fab').onclick=function(){toggleChat()};$('#cls').onclick=function(){toggleChat(false)};$('#clr').onclick=function(){msgs=[];convId=null;setView(false);renderChat()};$('#hst').hidden=!logged||!CFG.chats;$('#hst').onclick=function(){setView($('#hl').hidden)};
document.addEventListener('keydown',function(e){if(e.key==='Escape'&&$('#chat').classList.contains('open')){toggleChat(false);$('#fab').focus()}});
$('#cf').onsubmit=function(e){e.preventDefault();var v=$('#inp').value.trim();$('#inp').value='';send(v)};
var PM=window.PM={openChat:openChat,delChat:delChat,pd:function(n,D){var o=(window.PINOMED_PD||{})[n];if(o)['fa','en'].forEach(function(l){if(o[l])D[l]=o[l]});return D},T:T,tr:tr,el:el,getJSON:getJSON,S:S,CFG:CFG,logged:logged,$:$,$$:$$,hooks:[],themeHooks:[],setTheme:setTheme,isDark:isDark,repaint:function(){paintLang()}};
paintLang();

/* ----- skeleton placeholders: PM.sk(kind, n) builds one, PM.skShow(container, kind, n) puts it in a container. kinds: cards, rows, form, detail, text ----- */
function skb(cls,w){var e=el('i','sk '+cls);if(w)e.style.width=w;return e}
PM.sk=function(kind,n){
 var w=el('div','sk-wrap'),b=el('div','sk-body'),i;n=n||3;
 w.setAttribute('role','status');w.setAttribute('aria-busy','true');w.appendChild(el('span','srt',tr('loading')));b.setAttribute('aria-hidden','true');
 if(kind==='cards'){b.className='sk-body sk-cards';for(i=0;i<n;i++){var c=el('div','card sk-card');c.appendChild(skb('sk-title'));c.appendChild(skb('sk-line'));c.appendChild(skb('sk-line','78%'));c.appendChild(skb('sk-btn'));b.appendChild(c)}}
 else if(kind==='form'){b.appendChild(skb('sk-title','45%'));for(i=0;i<n;i++){b.appendChild(skb('sk-line','30%'));b.appendChild(skb('sk-input'))}b.appendChild(skb('sk-btn'))}
 else if(kind==='detail'){b.appendChild(skb('sk-img'));b.appendChild(skb('sk-title','50%'));b.appendChild(skb('sk-line'));b.appendChild(skb('sk-line','85%'));b.appendChild(skb('sk-line','60%'))}
 else if(kind==='text'){for(i=0;i<n;i++){b.appendChild(skb('sk-title',i?'40%':'55%'));b.appendChild(skb('sk-line'));b.appendChild(skb('sk-line','88%'));b.appendChild(skb('sk-line','70%'))}}
 else{for(i=0;i<n;i++){var r=el('div','sk-row');r.appendChild(skb('sk-line','62%'));r.appendChild(skb('sk-line','38%'));b.appendChild(r)}}
 w.appendChild(b);return w};
PM.skShow=function(c,kind,n){c.textContent='';c.appendChild(PM.sk(kind,n));return c};

/* ----- app (PWA): service worker for static files only, and an install helper used by the Settings page ----- */
var INST={evt:null,cbs:[]};
function instFire(){INST.cbs.forEach(function(f){try{f()}catch(e){}})}
window.addEventListener('beforeinstallprompt',function(e){e.preventDefault();INST.evt=e;instFire()});
window.addEventListener('appinstalled',function(){INST.evt=null;instFire()});
function standalone(){return !!((window.matchMedia&&matchMedia('(display-mode: standalone)').matches)||navigator.standalone===true)}
PM.install={
 supported:function(){return !!(window.isSecureContext&&'serviceWorker' in navigator)},
 state:function(){return standalone()?'installed':INST.evt?'ready':/iphone|ipad|ipod/i.test(navigator.userAgent)||(navigator.platform==='MacIntel'&&navigator.maxTouchPoints>1)?'ios':'other'},
 prompt:function(){var e=INST.evt;if(!e)return Promise.resolve(false);INST.evt=null;e.prompt();return e.userChoice.then(function(c){instFire();return c&&c.outcome==='accepted'}).catch(function(){return false})},
 on:function(f){INST.cbs.push(f)}};
/* ----- offline mode for the public pages: the service worker keeps a copy; here we only ask it for status / ask it to refresh ----- */
function swWorker(){return navigator.serviceWorker.ready.then(function(reg){return navigator.serviceWorker.controller||reg.active})}
PM.offline={
 supported:function(){return PM.install.supported()&&!!(CFG.pwa&&CFG.pwa.sw)},
 /* asks the service worker; always resolves with an object: the worker's reply, or {ok:false,reason:'noworker'|'noreply'} */
 ask:function(msg){
  if(!PM.offline.supported())return Promise.resolve({ok:false,reason:'noworker'});
  var wait=new Promise(function(res){setTimeout(function(){res({ok:false,reason:'noreply'})},msg.type==='warm'?120000:4000)});
  var go=swWorker().then(function(w){return new Promise(function(res){if(!w)return res({ok:false,reason:'noworker'});var ch=new MessageChannel();ch.port1.onmessage=function(e){res(e.data)};w.postMessage(msg,[ch.port2])})}).catch(function(){return {ok:false,reason:'noworker'}});
  return Promise.race([go,wait])},
 info:function(){return PM.offline.ask({type:'status'})},
 status:function(){return PM.offline.info().then(function(r){return r&&r.ok&&r.meta||null})},
 warm:function(force){return PM.offline.ask({type:'warm',force:!!force})}};
PM.offline.reg={tried:false,error:null};
/* a plain-language check of why the offline service does not answer: the file, the registration, the worker version */
PM.offline.diagnose=function(){
 var out={https:!!window.isSecureContext,api:!!navigator.serviceWorker,config:!!(CFG.pwa&&CFG.pwa.sw),controller:!!(navigator.serviceWorker&&navigator.serviceWorker.controller),regError:PM.offline.reg.error,file:null,reg:null,worker:null};
 if(!out.https||!out.api||!out.config)return Promise.resolve(out);
 var p1=navigator.serviceWorker.getRegistration(CFG.pwa.scope||'/').then(function(r){if(r)out.reg={scope:r.scope,active:r.active?r.active.state:null,waiting:!!r.waiting,installing:!!r.installing}}).catch(function(){});
 var p2=fetch(CFG.pwa.sw,{cache:'no-store',credentials:'omit'}).then(function(res){return res.text().then(function(t){out.file={status:res.status,type:(res.headers.get('Content-Type')||'').split(';')[0],ok:t.indexOf('PinoMed service worker')>-1}})}).catch(function(e){out.file={error:String(e&&e.message||e)}});
 var p3=PM.offline.info().then(function(r){out.worker=r}).catch(function(){});
 return Promise.all([p1,p2,p3]).then(function(){return out})};
PM.offline.explain=function(d){
 if(!d.https)return 'https';
 if(!d.api)return 'nosupport';
 if(!d.config)return 'noconfig';   /* the page does not carry the app settings: old PHP files, or a cached old page */
 if(!d.file||d.file.error||d.file.status!==200||!d.file.ok)return 'file';
 if(d.regError)return 'regerror';
 if(!d.reg)return 'noreg';
 if(d.worker&&d.worker.ok&&d.worker.version&&CFG.pwa&&CFG.pwa.version&&d.worker.version!==CFG.pwa.version)return 'old';
 if(!d.controller||!d.worker||!d.worker.ok)return 'reload';
 return 'ok'};
var obar=null;
function offlineBar(){
 var off=!!window.__PM_OFFLINE__||navigator.onLine===false;
 if(!off){if(obar&&obar.parentNode)obar.parentNode.removeChild(obar);return}
 if(!obar){obar=el('div','offbar');obar.id='pm-offline';obar.setAttribute('role','status')}
 if(!obar.parentNode)document.body.insertBefore(obar,document.body.firstChild);
 obar.textContent=tr('off_bar');
 PM.offline.status().then(function(m){if(m&&m.at&&obar)obar.textContent=tr('off_bar')+' '+tr('off_saved')+' '+new Date(m.at).toLocaleString(S.lang==='fa'?'fa-IR':'en-GB',{dateStyle:'medium',timeStyle:'short'})})}
window.addEventListener('offline',offlineBar);
window.addEventListener('online',function(){offlineBar();PM.offline.warm(false)});
PM.hooks.push(offlineBar);offlineBar();
if(PM.install.supported()&&CFG.pwa&&CFG.pwa.sw)window.addEventListener('load',function(){navigator.serviceWorker.register(CFG.pwa.sw,{scope:CFG.pwa.scope||'/'}).then(function(reg){if(reg&&reg.update)reg.update().catch(function(){});if(navigator.onLine&&!window.__PM_OFFLINE__)setTimeout(function(){PM.offline.warm(false)},2500)}).catch(function(e){PM.offline.reg.error=String((e&&e.name?e.name+': ':'')+(e&&e.message||e)).slice(0,160)})});
})();
