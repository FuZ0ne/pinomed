(function(){
var PM=window.PM;if(!PM||!document.getElementById('st-acct'))return;
var $=PM.$,$$=PM.$$,el=PM.el,tr=PM.tr,CFG=PM.CFG,T=PM.T,S=PM.S;
Object.assign(T.fa,{st_title:'تنظیمات',st_account:'حساب کاربری',st_appear:'ظاهر',st_about:'درباره PinoMed',st_app:'نصب برنامه',app_ready:'PinoMed را مثل یک برنامه روی گوشی یا رایانه نصب کنید؛ تمام‌صفحه و سریع‌تر باز می‌شود.',app_btn:'نصب برنامه',app_done:'برنامه روی این دستگاه نصب شده است.',app_ios:'در Safari دکمهٔ «اشتراک‌گذاری» (Share) را بزنید و «Add to Home Screen» (افزودن به صفحهٔ آغازین) را انتخاب کنید.',app_other:'از منوی مرورگر گزینهٔ «Install app» یا «Add to Home screen» را انتخاب کنید.',off_hint:'اطلاعات عمومی (ترالی‌ها و راهنماها) برای استفادهٔ بدون اینترنت ذخیره شده است. آخرین به‌روزرسانی: %s',off_none:'اطلاعات عمومی هنوز برای استفادهٔ بدون اینترنت ذخیره نشده است. با اینترنت وصل، دکمهٔ زیر را بزنید.',off_btn:'به‌روزرسانی اطلاعات آفلاین',off_busy:'در حال ذخیره…',off_fail:'ذخیره انجام نشد.',off_net:'ذخیره انجام نشد. اتصال اینترنت را بررسی کنید.',off_noreply:'سرویس آفلاین پاسخ نمی‌دهد؛ احتمالاً نسخهٔ قدیمی برنامه هنوز فعال است. برنامه یا همهٔ زبانه‌های مرورگر را کاملاً ببندید، دوباره باز کنید و تلاش کنید.',off_old:'نسخهٔ قدیمی برنامه هنوز فعال است. برنامه یا همهٔ زبانه‌های مرورگر را کاملاً ببندید و دوباره باز کنید.',off_partial:'بخشی از اطلاعات ذخیره شد؛ %s مورد ذخیره نشد.',off_detail:'جزئیات',off_d_https:'مرورگر فقط در HTTPS حالت آفلاین را اجازه می‌دهد؛ سایت را با آدرس https باز کنید.',off_d_file:'سرور فایل سرویس آفلاین را درست تحویل نمی‌دهد. در مدیریت وردپرس: تنظیمات ← «PinoMed app» را باز کنید و خطوط nginx نمایش‌داده‌شده را اضافه کنید.',off_d_regerror:'مرورگر ثبت سرویس آفلاین را رد کرد (جزئیات پایین).',off_d_noreg:'سرویس آفلاین هنوز ثبت نشده است. صفحه را دوباره بارگذاری کنید و چند ثانیه صبر کنید.',off_d_old:'نسخهٔ قدیمی برنامه هنوز فعال است. برنامه یا همهٔ زبانه‌ها را کاملاً ببندید و دوباره باز کنید.',off_d_reload:'سرویس آفلاین ثبت شده ولی هنوز این صفحه را کنترل نمی‌کند. صفحه را دوباره بارگذاری کنید (یا برنامه را ببندید و باز کنید).',off_d_noconfig:'صفحه تنظیمات برنامه را ندارد: فایل‌های PHP افزونه کامل به‌روز نشده‌اند یا یک کش، صفحهٔ قدیمی را نشان می‌دهد. همهٔ فایل‌های افزونه را به‌روز کنید و کش (وردپرس، CDN، مرورگر) را پاک کنید.',off_d_nosupport:'این مرورگر یا حالت مرور (مثلاً مرور خصوصی) از سرویس آفلاین پشتیبانی نمی‌کند.',off_d_noconfig:'The page does not carry the app settings: the plugin\'s PHP files are not fully updated, or a cache is serving an old page. Update all plugin files and clear the caches (WordPress, CDN, browser).',off_d_nosupport:'This browser or browsing mode (for example private browsing) does not support the offline service.',off_d_ok:'',
 g_desc:'با حساب PinoMed می‌توانید چک‌لیست‌های روزانه را ثبت و مرور کنید، نتایج آزمون‌هایتان را نگه دارید و از دستیار هوشمند استفاده کنید. ثبت‌نام پس از تأیید مدیر سامانه فعال می‌شود.',
 reg:'ثبت‌نام',edit:'ویرایش پروفایل',logout:'خروج از حساب',l_role:'نقش',l_hospital:'بیمارستان',l_phone:'تلفن',l_email:'ایمیل',
 th_light:'حالت روشن',th_dark:'حالت تاریک',th_hint:'تم انتخابی برای همه صفحات اعمال می‌شود و روی این دستگاه ذخیره می‌ماند.',
 ab_how:'آموزش استفاده',ab_contact:'ارتباط با ما',ab_about:'درباره ما',ab_privacy:'حریم خصوصی',ver:'نسخه',st_err:'بارگذاری اطلاعات حساب ممکن نشد.'});
Object.assign(T.en,{st_title:'Settings',st_account:'Account',st_appear:'Appearance',st_about:'About PinoMed',st_app:'Install the app',app_ready:'Install PinoMed like an app on your phone or computer: it opens full screen and faster.',app_btn:'Install app',app_done:'The app is installed on this device.',app_ios:'In Safari tap the Share button, then choose “Add to Home Screen”.',app_other:'Open the browser menu and choose “Install app” or “Add to Home screen”.',off_hint:'Public information (trolleys and guides) is saved for use without internet. Last updated: %s',off_none:'Public information is not saved for offline use yet. Connect to the internet and press the button below.',off_btn:'Update offline information',off_busy:'Saving…',off_fail:'Saving failed.',off_net:'Saving failed. Check your internet connection.',off_noreply:'The offline service is not responding; an older version of the app is probably still active. Fully close the app or all browser tabs of the site, open it again and retry.',off_old:'An older version of the app is still active. Fully close the app or all browser tabs of the site and open it again.',off_partial:'Part of the information was saved; %s item(s) could not be saved.',off_detail:'Details',off_d_https:'Browsers allow offline mode only on HTTPS; open the site with an https address.',off_d_file:'The server does not deliver the offline service file correctly. In wp-admin open Settings → “PinoMed app” and add the nginx lines it shows.',off_d_regerror:'The browser refused to register the offline service (details below).',off_d_noreg:'The offline service is not registered yet. Reload the page and wait a few seconds.',off_d_old:'An older version of the app is still active. Fully close the app or all browser tabs and open it again.',off_d_reload:'The offline service is registered but does not control this page yet. Reload the page (or close and reopen the app).',off_d_ok:'',
 g_desc:'With a PinoMed account you can submit and review daily checklists, keep your exam results and use the smart assistant. New accounts are activated after an administrator approves them.',
 reg:'Register',edit:'Edit profile',logout:'Log out',l_role:'Role',l_hospital:'Hospital',l_phone:'Phone',l_email:'Email',
 th_light:'Light Mode',th_dark:'Dark Mode',th_hint:'The selected theme applies to every page and is remembered on this device.',
 ab_how:'How to Use',ab_contact:'Contact Us',ab_about:'About Us',ab_privacy:'Privacy Policy',ver:'Version',st_err:'Could not load your account.'});
var ME=null,ERR=false;
function nonce(){return(window.wpApiSettings&&wpApiSettings.nonce)||''}
function digits(t){return S.lang==='fa'?String(t).replace(/\d/g,function(d){return '۰۱۲۳۴۵۶۷۸۹'[d]}):String(t)}
function account(){
 var a=$('#st-acct');a.textContent='';
 var av=el('div','av');
 if(!PM.logged){
  var t=document.getElementById('art-acct');if(t)av.appendChild(t.content.cloneNode(true));a.appendChild(av);
  a.appendChild(el('h3',0,tr('st_account')));a.appendChild(el('p',0,tr('g_desc')));
  var b=el('div','btns');var l=el('a','btn p',tr('login'));l.href=CFG.pages.login;var r=el('a','btn s',tr('reg'));r.href=CFG.pages.login+'?mode=register';b.appendChild(l);b.appendChild(r);a.appendChild(b);return}
 if(ERR){a.appendChild(el('p','err',tr('st_err')));return}
 if(!ME){a.appendChild(PM.sk('rows',2));return}
 av.textContent=(ME.full_name||ME.username||'?').trim().charAt(0).toUpperCase();a.appendChild(av);
 a.appendChild(el('h3',0,ME.full_name));a.appendChild(el('p',0,ME.username));
 var kv=el('div','kv');[['l_email',ME.email],['l_role',ME.role_label],['l_hospital',ME.hospital],['l_phone',ME.phone]].forEach(function(x){if(!x[1])return;var d=el('div');d.appendChild(el('span',0,tr(x[0])));var v=el('span',0,x[1]);v.dir='auto';d.appendChild(v);kv.appendChild(d)});a.appendChild(kv);
 var b2=el('div','btns');var e=el('a','btn s',tr('edit'));e.href=CFG.pages.profile;var o=el('button','btn p',tr('logout'));o.type='button';
 o.onclick=function(){o.disabled=true;fetch(CFG.api+'/auth/logout',{method:'POST',credentials:'same-origin',headers:{'X-WP-Nonce':nonce()}}).then(function(){try{sessionStorage.removeItem('pm_chat')}catch(x){}location.href=CFG.pages.home}).catch(function(){o.disabled=false})};
 b2.appendChild(e);b2.appendChild(o);a.appendChild(b2)}
function mark(){var dark=PM.isDark();$$('#st-themes .tm').forEach(function(b){var on=(b.dataset.th==='dark')===dark;b.setAttribute('aria-checked',on);b.tabIndex=on?0:-1})}
$$('#st-themes .tm').forEach(function(b){b.onclick=function(){PM.setTheme(b.dataset.th)};
 b.onkeydown=function(e){if(['ArrowLeft','ArrowRight','ArrowUp','ArrowDown'].indexOf(e.key)>-1){e.preventDefault();var o=$$('#st-themes .tm').filter(function(x){return x!==b})[0];PM.setTheme(o.dataset.th);o.focus()}}});
function app(){
 var sec=$('#st-app');if(!sec||!PM.install||!PM.install.supported()){if(sec)sec.hidden=true;return}
 var st=PM.install.state(),b=$('#st-install');sec.hidden=false;b.hidden=st!=='ready';
 $('#st-app-hint').textContent=tr(st==='installed'?'app_done':st==='ready'?'app_ready':st==='ios'?'app_ios':'app_other');
 b.textContent=tr('app_btn');b.onclick=function(){b.disabled=true;PM.install.prompt().then(function(){b.disabled=false;app()})};
 var oh=$('#st-off-hint'),ob=$('#st-offsync'),dt=$('#st-off-detail');
 function stamp(m){return new Date(m.at).toLocaleString(S.lang==='fa'?'fa-IR':'en-GB',{dateStyle:'medium',timeStyle:'short'})}
 function detail(list){dt.textContent=list&&list.length?tr('off_detail')+': '+list.join(' · '):''}
 function why(){PM.offline.diagnose().then(function(d){var k=PM.offline.explain(d),L=[];
  L.push('HTTPS: '+(d.https?'yes':'NO'));L.push('app settings in this page: '+(d.config?'yes':'MISSING'));
  L.push('service worker file: '+(!d.file?'?':d.file.error?d.file.error:'HTTP '+d.file.status+' '+(d.file.type||'?')+(d.file.ok?' (ok)':' (NOT the service worker)')));
  L.push('registration: '+(d.reg?(d.reg.active||(d.reg.installing?'installing':d.reg.waiting?'waiting':'?'))+' '+d.reg.scope:'none'));
  L.push('controls this page: '+(d.controller?'yes':'no'));
  L.push('worker version: '+(d.worker&&d.worker.version||'none')+' (expected '+(CFG.pwa&&CFG.pwa.version||'?')+')');
  if(d.regError)L.push('registration error: '+d.regError);
  var t=tr('off_d_'+k);if(t)oh.textContent=t;detail(L)})}
 function offStatus(){PM.offline.info().then(function(r){ob.hidden=false;ob.textContent=tr('off_btn');dt.textContent='';
  if(!r||!r.ok){oh.textContent=tr(r&&r.reason==='noreply'?'off_noreply':'off_none');why();return}
  if(CFG.pwa&&CFG.pwa.version&&r.version&&r.version!==CFG.pwa.version){oh.textContent=tr('off_old');why();return}
  var m=r.meta;oh.textContent=m&&m.at?tr('off_hint').replace('%s',stamp(m)):tr('off_none');
  if(m&&m.failed){oh.textContent+=' '+tr('off_partial').replace('%s',PM.nf?PM.nf(m.failed):m.failed);detail(m.errors)}})}
 ob.onclick=function(){ob.disabled=true;dt.textContent='';oh.textContent=tr('off_busy');PM.offline.warm(true).then(function(r){ob.disabled=false;
  if(r&&r.ok){offStatus();return}
  if(navigator.onLine===false){oh.textContent=tr('off_net');return}
  oh.textContent=tr(r&&r.reason==='noreply'||r&&r.reason==='noworker'?'off_noreply':'off_fail');if(r&&r.error)detail([r.error]);if(r&&(r.reason==='noreply'||r.reason==='noworker'))why()})};
 offStatus()}
if(PM.install)PM.install.on(app);
PM.themeHooks.push(mark);
PM.hooks.push(function(){account();mark();app();$('#st-ver').textContent=tr('ver')+' '+digits(CFG.version)});
PM.repaint();
if(PM.logged)fetch(CFG.api+'/me',{credentials:'same-origin',headers:{'X-WP-Nonce':nonce()}}).then(function(r){if(!r.ok)throw 0;return r.json()}).then(function(j){ME=j;account()}).catch(function(){ERR=true;account()});
})();
