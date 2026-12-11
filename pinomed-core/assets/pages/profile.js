(function(){
var PM=window.PM;if(!PM||!document.getElementById('pf'))return;
var $=PM.$,$$=PM.$$,tr=PM.tr,CFG=PM.CFG,T=PM.T;
if(!PM.logged){location.replace(CFG.pages.login+'?next='+encodeURIComponent(location.pathname));return}
Object.assign(T.fa,{p_title:'پروفایل من',p_info:'اطلاعات شخصی',f_username:'نام کاربری',f_fullname:'نام و نام خانوادگی',f_hospital:'نام بیمارستان',e_hospital_long:'حداکثر ۱۰۰ کاراکتر.',f_email:'ایمیل',f_phone2:'شماره تلفن',f_cur_email:'رمز عبور فعلی (برای تغییر ایمیل)',f_cur:'رمز عبور فعلی',f_new:'رمز عبور جدید',f_password2:'تکرار رمز عبور جدید',save:'ذخیره تغییرات',p_pw:'تغییر رمز عبور',p_pw_btn:'تغییر رمز عبور',p_sess:'نشست‌ها',p_sess_d:'از همه دستگاه‌های دیگر خارج می‌شوید؛ این دستگاه وارد می‌ماند.',p_others:'خروج از سایر دستگاه‌ها',p_logout:'خروج از حساب',
 e_required:'این فیلد الزامی است.',e_email_invalid:'ایمیل معتبر نیست.',e_email_taken:'این ایمیل قبلاً ثبت شده است.',e_password_short:'رمز عبور باید حداقل ۴ کاراکتر و متفاوت از رمز فعلی باشد.',e_password_wrong:'رمز عبور فعلی نادرست است.',e_password_mismatch:'رمزهای عبور یکسان نیستند.',e_phone_invalid:'شماره تلفن معتبر نیست.',
 m_saved:'تغییرات ذخیره شد.',m_pw_ok:'رمز عبور تغییر کرد.',m_others_ok:'از سایر دستگاه‌ها خارج شدید.',m_err:'خطایی رخ داد. دوباره تلاش کنید.',m_fix:'لطفاً فیلدهای مشخص‌شده را اصلاح کنید.',m_rate:'تعداد تلاش‌ها زیاد است. کمی بعد دوباره امتحان کنید.',m_wait:'لطفاً صبر کنید…'});
Object.assign(T.en,{p_title:'My profile',p_info:'Personal information',f_username:'Username',f_fullname:'Full name',f_hospital:'Hospital name',e_hospital_long:'Maximum 100 characters.',f_email:'Email',f_phone2:'Phone number',f_cur_email:'Current password (required to change email)',f_cur:'Current password',f_new:'New password',f_password2:'Confirm new password',save:'Save changes',p_pw:'Change password',p_pw_btn:'Change password',p_sess:'Sessions',p_sess_d:'Signs you out everywhere else; this device stays logged in.',p_others:'Log out other devices',p_logout:'Log out',
 e_required:'This field is required.',e_email_invalid:'Enter a valid email address.',e_email_taken:'This email is already registered.',e_password_short:'Password must be at least 4 characters and differ from the current one.',e_password_wrong:'The current password is incorrect.',e_password_mismatch:'Passwords do not match.',e_phone_invalid:'Enter a valid phone number.',
 m_saved:'Changes saved.',m_pw_ok:'Password changed.',m_others_ok:'Other devices were logged out.',m_err:'Something went wrong. Please try again.',m_fix:'Please correct the highlighted fields.',m_rate:'Too many attempts. Please try again later.',m_wait:'Please wait…'});
var ME=null;
function nonce(){return(window.wpApiSettings&&wpApiSettings.nonce)||''}
function api(p,b){var o={credentials:'same-origin',headers:{'X-WP-Nonce':nonce()}};if(b!==undefined){o.method='POST';o.headers['Content-Type']='application/json';o.body=JSON.stringify(b)}
 return fetch(CFG.api+''+p,o).then(function(r){return r.json().catch(function(){return null}).then(function(j){if(!r.ok){var e=new Error('http');e.status=r.status;e.body=j;throw e}return j})})}
function msg(k,bad){var m=$('#p-msg');m.textContent=k?tr(k):'';m.className='msg'+(bad?' err':'')}
function errs(form,map){var first=null;$$('#'+form+' [data-err]').forEach(function(s){var c=map&&map[s.dataset.err];s.textContent=c?tr('e_'+c):'';var i=s.parentNode.querySelector('input');i.setAttribute('aria-invalid',!!c);if(c&&!first)first=i});if(first)first.focus();return !!first}
function bad(e){return e.status===422?'m_fix':e.status===429?'m_rate':'m_err'}
function fill(){if(!ME)return;$('#p-user').value=ME.username;$('#p-name').value=ME.full_name;$('#p-email').value=ME.email;$('#p-job').value=ME.hospital;$('#p-phone').value=ME.phone;$('#p-role').textContent=ME.role_label;$('#p-curw').hidden=true}
$('#p-email').oninput=function(){$('#p-curw').hidden=ME&&this.value.trim().toLowerCase()===ME.email.toLowerCase()};
$('#pf').onsubmit=function(ev){ev.preventDefault();errs('pf',null);msg('m_wait');var b=$('#p-save');b.disabled=true;
 api('/me',{full_name:$('#p-name').value,email:$('#p-email').value,hospital:$('#p-job').value,phone:$('#p-phone').value,current_password:$('#p-cur').value}).then(function(j){ME=j;fill();$('#p-cur').value='';msg('m_saved')}).catch(function(e){var d=e.body&&e.body.data&&e.body.data.errors;if(d)errs('pf',d);msg(bad(e),1)}).then(function(){b.disabled=false})};
$('#pw').onsubmit=function(ev){ev.preventDefault();var m={};var n=$('#w-new').value;if(n.length<4)m.new_password='password_short';else if(n!==$('#w-new2').value)m.new2='password_mismatch';if(!$('#w-cur').value)m.current_password='required';
 if(errs('pw',m)){msg('m_fix',1);return}
 msg('m_wait');var b=$('#w-save');b.disabled=true;
 api('/me/password',{current_password:$('#w-cur').value,new_password:n}).then(function(){$('#pw').reset();msg('m_pw_ok');setTimeout(function(){location.reload()},1200)}).catch(function(e){var d=e.body&&e.body.data&&e.body.data.errors;if(d)errs('pw',d);msg(bad(e),1)}).then(function(){b.disabled=false})};
$('#p-others').onclick=function(){api('/me/sessions',{}).then(function(){msg('m_others_ok')}).catch(function(){msg('m_err',1)})};
$('#p-logout').onclick=function(){this.disabled=true;api('/auth/logout',{}).then(function(){try{sessionStorage.removeItem('pm_chat')}catch(e){}location.href=CFG.pages.login}).catch(function(){msg('m_err',1);$('#p-logout').disabled=false})};
PM.hooks.push(fill);
PM.repaint();
function ready(){var k=$('#p-sk');if(k)k.hidden=true;$('#pf').hidden=false;if($('#pw'))$('#pw').hidden=false}
if($('#pw'))$('#pw').hidden=true;
api('/me').then(function(j){ME=j;ready();fill()}).catch(function(e){var k=$('#p-sk');if(k)k.hidden=true;if(e.status===401)location.replace(CFG.pages.login+'?next='+encodeURIComponent(location.pathname));else msg('m_err',1)});
})();
