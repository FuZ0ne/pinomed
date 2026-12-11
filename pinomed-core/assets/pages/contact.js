(function(){
var PM=window.PM;if(!PM||!document.getElementById('ct-list'))return;
var $=PM.$,el=PM.el,S=PM.S,T=PM.T,CFG=PM.CFG;
var DATA=PM.pd('contact',{"fa": {"title": "ارتباط با ما", "lead": "برای پرسش، پیشنهاد یا گزارش مشکل با ما در ارتباط باشید.", "email": "ایمیل رسمی", "ph_email": "[ایمیل رسمی PinoMed]", "note": "اطلاعات تماس رسمی توسط مدیر سامانه تنظیم می‌شود. تا آن زمان، به‌جای هر اطلاعات واقعی، جانگهدار نمایش داده می‌شود.", "warn": "برای گزارش مشکل فنی یا درخواست‌های مربوط به حساب کاربری، از همین راه‌ها استفاده کنید. اطلاعات بیماران را از طریق ایمیل یا تلفن ارسال نکنید."}, "en": {"title": "Contact Us", "lead": "Get in touch with questions, suggestions or to report a problem.", "email": "Official email", "ph_email": "[official PinoMed email]", "note": "Official contact details are set by the site administrator. Until then, placeholders are shown instead of real information.", "warn": "Use these channels for technical problems or account requests. Do not send patient information by email or phone."}});
Object.assign(T.fa,{ct_title:DATA.fa.title});Object.assign(T.en,{ct_title:DATA.en.title});
var EMAIL_ICON='<rect width="20" height="16" x="2" y="4" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/>';
function render(){
 var d=DATA[S.lang],c=CFG.contact||{};$('#ct-lead').textContent=d.lead;$('#ct-note').textContent=d.note;$('#ct-warn').textContent=d.warn;
 var l=$('#ct-list');l.textContent='';
 var v=(c.email||'').trim(),row=el(v?'a':'div','crow');
 if(v)row.href='mailto:'+v;
 var ic=el('span','ci');ic.innerHTML='<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'+EMAIL_ICON+'</svg>';row.appendChild(ic);
 var tx=el('span','ct');tx.appendChild(el('small','state',d.email));
 var val=el(v?'strong':'mark',0,v||d.ph_email);val.dir='auto';tx.appendChild(val);row.appendChild(tx);l.appendChild(row)}
PM.hooks.push(render);PM.repaint();
})();
