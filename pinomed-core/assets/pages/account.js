(function(){
var PM=window.PM;if(!PM||!document.getElementById('ac-login'))return;
var $=PM.$,$$=PM.$$,el=PM.el,tr=PM.tr,CFG=PM.CFG,T=PM.T,S=PM.S;
var qs=new URLSearchParams(location.search);
function next(){var n=qs.get('next')||'';return(n.charAt(0)==='/'&&n.charAt(1)!=='/'&&n.charAt(1)!=='\\')?n:''}
if(PM.logged){location.replace(next()||CFG.pages.profile);return}
Object.assign(T.fa,{a_login:'ورود',a_register:'ثبت‌نام',f_login:'نام کاربری یا ایمیل',f_password:'رمز عبور',f_password2:'تکرار رمز عبور',f_remember:'مرا به خاطر بسپار',f_hospital:'نام بیمارستان (اختیاری)',f_username:'نام کاربری',f_email:'ایمیل',
 a_pending_note:'پس از ثبت‌نام، درخواست شما توسط مدیر سامانه بررسی می‌شود و تا زمان تأیید نمی‌توانید وارد شوید.',done_t:'درخواست شما ثبت شد',done_d:'مدیر سامانه درخواست را بررسی می‌کند. پس از تأیید می‌توانید وارد شوید (در صورت فعال بودن ایمیل، نتیجه برایتان ارسال می‌شود).',e_hospital_long:'حداکثر ۱۰۰ کاراکتر.',m_pending:'حساب شما هنوز در انتظار تأیید مدیر سامانه است.',m_rejected:'درخواست ثبت‌نام شما تأیید نشده است. با مدیر سامانه تماس بگیرید.',e_required:'این فیلد الزامی است.',e_username_invalid:'نام کاربری باید ۱ تا ۳۰ کاراکتر و فقط شامل حروف انگلیسی، عدد و . _ - باشد.',e_username_taken:'این نام کاربری قبلاً ثبت شده است.',e_email_invalid:'ایمیل معتبر نیست.',e_email_taken:'این ایمیل قبلاً ثبت شده است.',e_password_short:'رمز عبور باید حداقل ۴ کاراکتر باشد.',e_password_mismatch:'رمزهای عبور یکسان نیستند.',e_phone_invalid:'شماره تلفن معتبر نیست.',
 m_bad:'نام کاربری یا رمز عبور اشتباه است.',m_rate:'تعداد تلاش‌ها زیاد است. کمی بعد دوباره امتحان کنید.',m_closed:'ثبت‌نام در حال حاضر غیرفعال است.',m_err:'خطایی رخ داد. دوباره تلاش کنید.',m_fix:'لطفاً فیلدهای مشخص‌شده را اصلاح کنید.',m_wait:'لطفاً صبر کنید…'});
Object.assign(T.en,{a_login:'Log in',a_register:'Register',f_login:'Username or email',f_password:'Password',f_password2:'Confirm password',f_remember:'Remember me',f_hospital:'Hospital name (optional)',f_username:'Username',f_email:'Email',
 a_pending_note:'After you register, an administrator reviews your request. You cannot log in until it is approved.',done_t:'Your request was submitted',done_d:'An administrator will review it. You can log in once it is approved (if email is configured, you will be notified).',e_hospital_long:'Maximum 100 characters.',m_pending:'Your account is still awaiting administrator approval.',m_rejected:'Your registration request was not approved. Please contact your administrator.',e_required:'This field is required.',e_username_invalid:'Username must be 1–30 characters: English letters, digits and . _ - only.',e_username_taken:'This username is already taken.',e_email_invalid:'Enter a valid email address.',e_email_taken:'This email is already registered.',e_password_short:'Password must be at least 4 characters.',e_password_mismatch:'Passwords do not match.',e_phone_invalid:'Enter a valid phone number.',
 m_bad:'Incorrect username or password.',m_rate:'Too many attempts. Please try again later.',m_closed:'Registration is currently closed.',m_err:'Something went wrong. Please try again.',m_fix:'Please correct the highlighted fields.',m_wait:'Please wait…'});
var mode=qs.get('mode')==='register'?'up':'in',regMode='off';
function post(p,b){return fetch(CFG.api+''+p,{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/json'},body:JSON.stringify(b)}).then(function(r){return r.json().catch(function(){return null}).then(function(j){if(!r.ok){var e=new Error('http');e.status=r.status;e.body=j;throw e}return j})})}
function msg(k,bad){var m=$('#a-msg');m.textContent=k?tr(k):'';m.className='msg'+(bad?' err':'')}
function errs(form,map){var first=null;$$('#'+form+' [data-err]').forEach(function(s){var c=map&&map[s.dataset.err];s.textContent=c?tr('e_'+c):'';var i=s.parentNode.querySelector('input');i.setAttribute('aria-invalid',!!c);i.setAttribute('aria-describedby','');if(c&&!first)first=i});if(first)first.focus();return !!first}
function view(){
 $('#ac-login').hidden=mode!=='in';$('#ac-reg').hidden=mode!=='up';
 $('#tab-in').setAttribute('aria-selected',mode==='in');$('#tab-up').setAttribute('aria-selected',mode==='up');
 $('#tab-up').hidden=regMode==='off';msg()}
$('#tab-in').onclick=function(){mode='in';view()};$('#tab-up').onclick=function(){mode='up';view()};
function done(){location.href=next()||CFG.pages.profile}
function httpMsg(e){var c=e.body&&e.body.code;if(c==='pm_pending')return 'm_pending';if(c==='pm_rejected')return 'm_rejected';return e.status===401?'m_bad':e.status===429?'m_rate':e.status===403?'m_closed':e.status===422?'m_fix':'m_err'}
$('#ac-login').onsubmit=function(ev){ev.preventDefault();var l=$('#l-login').value.trim(),p=$('#l-pass').value,m={};
 if(!l)m.login='required';if(!p)m.password='required';if(errs('ac-login',m)){msg('m_fix',1);return}
 var b=$('#l-go');b.disabled=true;msg('m_wait');
 post('/auth/login',{login:l,password:p,remember:$('#l-rem').checked}).then(done).catch(function(e){b.disabled=false;msg(httpMsg(e),1)})};
$('#ac-reg').onsubmit=function(ev){ev.preventDefault();
 var v={username:$('#r-user').value.trim(),email:$('#r-email').value.trim(),hospital:$('#r-job').value.trim(),password:$('#r-pass').value,website:$('#r-hp').value},m={};
 if(!/^[A-Za-z0-9._-]{1,30}$/.test(v.username))m.username='username_invalid';
 if(!/^[^@\s]+@[^@\s]+\.[^@\s]+$/.test(v.email))m.email='email_invalid';
 if(v.hospital.length>100)m.hospital='hospital_long';
 if(v.password.length<4)m.password='password_short';else if(v.password!==$('#r-pass2').value)m.password2='password_mismatch';
 if(errs('ac-reg',m)){msg('m_fix',1);return}
 var b=$('#r-go');b.disabled=true;msg('m_wait');
 post('/auth/register',v).then(function(){$('#ac-reg').hidden=true;$('.tabs2').hidden=true;$('#a-done').hidden=false;msg()}).catch(function(e){b.disabled=false;var d=e.body&&e.body.data&&e.body.data.errors;if(d){errs('ac-reg',d)}msg(httpMsg(e),1)})};
fetch(CFG.api+'/auth/config',{credentials:'same-origin'}).then(function(r){return r.json()}).then(function(j){regMode=j.registration||'off';if(regMode==='off'&&mode==='up')mode='in';view()}).catch(function(){view()});
PM.hooks.push(function(){view()});
PM.repaint();view();
})();
