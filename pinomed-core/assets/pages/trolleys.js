(function(){
var PM=window.PM;if(!PM||!document.getElementById('tl-grid'))return;
var $=PM.$,$$=PM.$$,el=PM.el,tr=PM.tr,CFG=PM.CFG,T=PM.T;
Object.assign(T.fa,{tl_title:'ترالی‌های بیمارستانی',tl_q:'جستجوی ترالی یا تجهیزات…',all_depts:'همه بخش‌ها',details:'مشاهده جزئیات',tl_back:'بازگشت به فهرست',tl_instr:'دستورالعمل بازرسی',tl_comp:'کشوها و تجهیزات',qty:'تعداد مورد نیاز',no_cfg:'پیکربندی تأییدشده‌ای برای این ترالی ثبت نشده است.',none:'ترالی یا تجهیزاتی با این مشخصات یافت نشد.',sh1:'طبقه',shN:'طبقه',it1:'تجهیز',itN:'تجهیز',tl_found:'یافت‌شده در این ترالی',tl_more:'مورد دیگر',tl_res:'ترالی',login_req:'برای مشاهده ترالی‌ها وارد شوید.',tl_err:'بارگذاری انجام نشد. دوباره تلاش کنید.',tl_blocked:'دسترسی به اطلاعات ترالی‌ها مسدود شده است. ممکن است یک افزونه امنیتی یا تنظیم سایت، REST API را برای بازدیدکنندگان محدود کرده باشد. موضوع را به مدیر سایت اطلاع دهید.',tl_nf:'این ترالی یافت نشد.',close:'بستن',pick:'یک کشو را انتخاب کنید.',no_items:'تجهیزاتی برای این کشو ثبت نشده است.',no_ep:'مسیر داده ترالی‌ها تنظیم نشده است (CFG.trolleys).',zoom:'بزرگ‌نمایی تصویر',hint:'روی هر طبقه بزنید تا تجهیزات آن نمایش داده شود.',no_desc:'توضیحی برای این تجهیز ثبت نشده است.',sec_intro:'معرفی',sec_usage:'کاربرد',sec_types:'انواع',sec_effects:'عوارض',sec_nursing:'مراقبت پرستاری'});
Object.assign(T.en,{tl_title:'Hospital Trolleys',tl_q:'Search trolleys or items…',all_depts:'All departments',details:'View details',tl_back:'Back to list',tl_instr:'Inspection instructions',tl_comp:'Compartments and equipment',qty:'Required quantity',no_cfg:'No approved configuration has been entered for this trolley.',none:'No trolleys or items match your search.',sh1:'shelf',shN:'shelves',it1:'item',itN:'items',tl_found:'Found in this trolley',tl_more:'more',tl_res:'trolleys',login_req:'Log in to view trolleys.',tl_err:'Could not load. Please try again.',tl_blocked:'Access to the trolley data is blocked. A security plugin or site setting may be restricting the REST API for visitors. Please tell the site administrator.',tl_nf:'Trolley not found.',close:'Close',pick:'Select a compartment.',no_items:'No equipment is configured for this compartment.',no_ep:'The trolley data route is not configured (CFG.trolleys).',zoom:'Enlarge image',hint:'Tap a shelf to see the equipment on it.',no_desc:'No description has been entered for this item.',sec_intro:'Introduction',sec_usage:'Usage',sec_types:'Types',sec_effects:'Side effects',sec_nursing:'Nursing care'});
var qs=new URLSearchParams(location.search),LIST=null,D=null,sel=0,loadedLang=null;
function get(u){return fetch(u,{credentials:'same-origin',headers:{'X-WP-Nonce':(window.wpApiSettings&&wpApiSettings.nonce)||''}}).then(function(r){if(r.status===401||r.status===403)throw 'blocked';if(r.status===404)throw 'nf';if(!r.ok)throw 'err';return r.json()})}
function state(k,login){var s=$('#tl-state');s.textContent=k?tr(k):'';if(login){s.appendChild(document.createTextNode(' '));var a=el('a',0,tr('login'));a.href=CFG.pages.login;a.style.textDecoration='underline';s.appendChild(a)}}
function fail(e){$('#tl-list').hidden=true;$('#tl-detail').hidden=true;state(e==='blocked'?'tl_blocked':e==='nf'?'tl_nf':'tl_err')}
function load(){
 loadedLang=PM.S.lang;var id=parseInt(qs.get('trolley'),10)||0;
 $('#tl-list').hidden=!!id;$('#tl-detail').hidden=!id;
 if(!CFG.trolleys){$('#tl-list').hidden=true;$('#tl-detail').hidden=true;return state('no_ep')}
 var sk=$('#tl-state');PM.skShow(sk,id?'detail':'cards',6);var l='lang='+PM.S.lang;
 if(id){get(CFG.trolleys+'/'+id+'?'+l).then(function(j){D=j;sel=0;state();renderDetail()}).catch(fail)}
 else{get(CFG.trolleys+'?'+l).then(function(j){LIST=j;state();renderList()}).catch(fail)}
}
function norm(x){return String(x==null?'':x).toLowerCase().replace(/ي/g,'ی').replace(/ك/g,'ک').replace(/ۀ/g,'ه').replace(/\u200c/g,' ').replace(/[٠-٩]/g,function(d){return d.charCodeAt(0)-1632}).replace(/[۰-۹]/g,function(d){return d.charCodeAt(0)-1776})}
function toks(q){return norm(q).split(/\s+/).filter(Boolean)}
function hit(text,tk){var n=norm(text);return tk.some(function(t){return n.indexOf(t)>-1})}
function hl(text,tk){
 var n=norm(text),r=[];
 tk.forEach(function(t){var i=n.indexOf(t);while(i>-1){r.push([i,i+t.length]);i=n.indexOf(t,i+t.length)}});
 if(!r.length)return document.createTextNode(text);
 r.sort(function(x,y){return x[0]-y[0]});var m=[r[0]];
 for(var k=1;k<r.length;k++){var l=m[m.length-1];if(r[k][0]<=l[1])l[1]=Math.max(l[1],r[k][1]);else m.push(r[k])}
 var f=document.createDocumentFragment(),p=0;
 m.forEach(function(x){if(x[0]>p)f.appendChild(document.createTextNode(text.slice(p,x[0])));f.appendChild(el('mark',0,text.slice(x[0],x[1])));p=x[1]});
 if(p<text.length)f.appendChild(document.createTextNode(text.slice(p)));return f}
function hay(t){return norm([t.title,t.department,t.excerpt].concat(t.shelves||[],(t.items||[]).map(function(i){return i.n})).join(' \n '))}
function cnt(n,one,many){return n===1?'1 '+one:n+' '+many}
function cartIcon(){var s=sv('svg',{viewBox:'0 0 64 64','aria-hidden':'true',focusable:'false'});
 s.appendChild(sv('rect',{x:14,y:10,width:36,height:36,rx:5,fill:'none',stroke:'currentColor','stroke-width':3}));
 [20,29,38].forEach(function(y){s.appendChild(sv('rect',{x:19,y:y-4,width:26,height:6,rx:2,fill:'currentColor',opacity:.85}))});
 s.appendChild(sv('path',{d:'M8 10h6',stroke:'currentColor','stroke-width':3,'stroke-linecap':'round'}));
 [22,42].forEach(function(x){s.appendChild(sv('circle',{cx:x,cy:53,r:4,fill:'currentColor'}))});return s}
function renderList(){
 if($('#tl-list').hidden||!LIST)return;
 var q=$('#tl-q'),dp=$('#tl-dept'),cur=dp.value||qs.get('dept')||'';
 q.placeholder=tr('tl_q');q.setAttribute('aria-label',tr('tl_q'));
 dp.textContent='';var o=el('option',0,tr('all_depts'));o.value='';dp.appendChild(o);
 var seen={};LIST.forEach(function(t){if(t.department&&!seen[t.department]){seen[t.department]=1;var x=el('option',0,t.department);x.value=t.department;dp.appendChild(x)}});
 dp.value=cur;if(dp.value!==cur)dp.value='';
 var tk=toks(q.value),g=$('#tl-grid'),cn=$('#tl-count');g.textContent='';
 var rows=LIST.filter(function(t){if(dp.value&&t.department!==dp.value)return false;if(!tk.length)return true;var h=hay(t);return tk.every(function(x){return h.indexOf(x)>-1})});
 cn.textContent=tk.length&&rows.length?rows.length+' '+tr('tl_res'):'';
 if(!rows.length){g.appendChild(el('p','state',tr('none')));return}
 rows.forEach(function(t,ix){
  var c=el('a','card tc');c.href='?trolley='+t.id;c.style.setProperty('--d',Math.min(ix,12)*35+'ms');
  var md=el('div','media');
  if(t.image){var i=el('img');i.src=t.image;i.alt='';i.loading='lazy';md.appendChild(i)}else md.appendChild(cartIcon());
  if(t.department){var b=el('span','dp');b.appendChild(tk.length?hl(t.department,tk):document.createTextNode(t.department));md.appendChild(b)}
  c.appendChild(md);
  var bd=el('div','tb'),h=el('h3');h.appendChild(tk.length?hl(t.title,tk):document.createTextNode(t.title));bd.appendChild(h);
  if(t.excerpt){var ex=el('p','ex');ex.appendChild(tk.length?hl(t.excerpt,tk):document.createTextNode(t.excerpt));bd.appendChild(ex)}
  var ns=(t.shelves||[]).length,ni=(t.items||[]).length;
  if(ns||ni){var mt=el('div','mt');if(ns)mt.appendChild(el('span','pill',cnt(ns,tr('sh1'),tr('shN'))));if(ni)mt.appendChild(el('span','pill',cnt(ni,tr('it1'),tr('itN'))));bd.appendChild(mt)}
  if(tk.length){
   var ms=(t.items||[]).filter(function(i){return hit(i.n,tk)});
   if(ms.length){var bx=el('div','fnd');bx.appendChild(el('p','fh',tr('tl_found')));var ul=el('ul');
    ms.slice(0,4).forEach(function(i){var li=el('li'),a=el('span','fn');a.appendChild(hl(i.n,tk));li.appendChild(a);if(i.c)li.appendChild(el('small',0,i.c));ul.appendChild(li)});
    bx.appendChild(ul);if(ms.length>4)bx.appendChild(el('p','fm','+'+(ms.length-4)+' '+tr('tl_more')));bd.appendChild(bx)}
  }
  var go=el('span','go',tr('details'));go.appendChild(sv('svg',{viewBox:'0 0 24 24','aria-hidden':'true'})).appendChild(sv('path',{d:'M9 6l6 6-6 6',fill:'none',stroke:'currentColor','stroke-width':2.4,'stroke-linecap':'round','stroke-linejoin':'round'}));bd.appendChild(go);
  c.appendChild(bd);g.appendChild(c)});
}
var NS='http://www.w3.org/2000/svg';
function sv(tag,at){var e=document.createElementNS(NS,tag);for(var k in at)e.setAttribute(k,at[k]);return e}
function mark(){$$('#d-svg .dr').forEach(function(g,i){var on=i===sel;g.classList.toggle('on',on);g.setAttribute('aria-pressed',on)})}
function pick(i){sel=i;mark();renderItems()}
function buildCart(){
 var cs=D.compartments||[],n=cs.length,svg=$('#d-svg');svg.textContent='';svg.parentNode.hidden=!n;if(!n)return;
 var dh=Math.max(26,Math.min(46,Math.floor(230/n)-8)),bh=n*(dh+8)+8,H=26+bh+52;
 svg.setAttribute('viewBox','0 0 260 '+H);
 svg.appendChild(sv('rect',{'class':'body',x:30,y:26,width:200,height:bh,rx:10}));
 svg.appendChild(sv('path',{'class':'body',d:'M20 26v-14h44'}));
 cs.forEach(function(c,i){var y=34+i*(dh+8),g=sv('g',{'class':'dr',tabindex:0,role:'button','aria-label':c.name});
  g.appendChild(sv('rect',{'class':'f',x:42,y:y,width:176,height:dh,rx:6}));
  g.appendChild(sv('rect',{'class':'h',x:108,y:y+dh/2-4,width:44,height:8,rx:4}));
  var t=sv('text',{x:62,y:y+dh/2+5});t.textContent=String(i+1);g.appendChild(t);
  g.onclick=function(){pick(i)};g.onkeydown=function(e){if(e.key==='Enter'||e.key===' '){e.preventDefault();pick(i)}};svg.appendChild(g)});
 [62,198].forEach(function(x){svg.appendChild(sv('circle',{'class':'body',cx:x,cy:26+bh+24,r:14}))});
 $('#d-hint').textContent=tr('hint');mark()}
function renderItems(){
 var cs=D.compartments||[],items=$('#d-items');items.textContent='';
 if(!cs.length){$('#d-ct').textContent='';items.appendChild(el('p','state',tr('no_cfg')));return}
 var c=cs[sel]||cs[0];$('#d-ct').textContent=(sel+1)+'. '+c.name;
 if(!c.items||!c.items.length){items.appendChild(el('p','state',tr('no_items')));return}
 c.items.forEach(function(it){var r=el('button','irow');r.type='button';var lf=el('span','il');if(it.image&&it.image.thumb){var th=el('img','th');th.src=it.image.thumb;th.alt='';th.loading='lazy';lf.appendChild(th)}lf.appendChild(el('span',0,it.name));r.appendChild(lf);if(it.qty!==undefined&&it.qty!==null)r.appendChild(el('span','state',tr('qty')+': '+it.qty));r.onclick=function(){openItem(it)};items.appendChild(r)})}
function renderDetail(){
 if($('#tl-detail').hidden||!D)return;
 $('#d-title').textContent=D.title;$('#d-dept').textContent=D.department||'';$('#d-desc').textContent=D.description||'';
 var im=$('#d-img');if(D.image){im.src=D.image;im.hidden=false}else im.hidden=true;
 $('#d-instr').hidden=!D.instructions;$('#d-instr-t').textContent=D.instructions||'';
 $('#tl-back').href=location.pathname;
 if(sel>=(D.compartments||[]).length)sel=0;
 buildCart();renderItems()}
var LB=null;
function openItem(it){
 $('#dlg-t').textContent=it.name;$('#dlg-q').textContent=(it.qty!=null?tr('qty')+': '+it.qty:'');var secs=it.sections||[],sb=$('#dlg-secs');sb.textContent='';
 $('#dlg-d').textContent=it.details||(secs.length?'':tr('no_desc'));$('#dlg-d').hidden=!it.details&&!!secs.length;
 secs.forEach(function(s){var w=el('section','dsec');w.appendChild(el('h4',0,tr('sec_'+s.k)));w.appendChild(el('p','pre',s.text));sb.appendChild(w)});
 var fig=$('#dlg-fig'),im=$('#dlg-img');
 if(it.image){im.src=it.image.url;if(it.image.srcset){im.srcset=it.image.srcset;im.sizes='(max-width:480px) 90vw, 440px'}else im.removeAttribute('srcset');im.alt=it.name;if(it.image.w){im.width=it.image.w;im.height=it.image.h}fig.hidden=false;LB=it.image;$('#dlg-zoom').setAttribute('aria-label',tr('zoom'))}
 else{fig.hidden=true;LB=null}
 var d=$('#dlg');if(d.showModal)d.showModal();else d.setAttribute('open','')}
function openLB(){var l=$('#lb'),i=$('#lb-img');i.src=LB.full||LB.url;i.alt=$('#dlg-t').textContent;$('#lb-x').setAttribute('aria-label',tr('close'));if(l.showModal)l.showModal();else l.setAttribute('open','');requestAnimationFrame(function(){l.classList.add('in')})}
function closeLB(){var l=$('#lb');l.classList.remove('in');var f=function(){if(l.close)l.close();else l.removeAttribute('open')};if(matchMedia('(prefers-reduced-motion:reduce)').matches)f();else setTimeout(f,220)}
$('#dlg-zoom').onclick=function(){if(LB)openLB()};
$('#lb-x').onclick=closeLB;$('#lb').addEventListener('click',function(e){if(e.target===this)closeLB()});$('#lb').addEventListener('cancel',function(e){e.preventDefault();closeLB()});
$('#dlg-x').onclick=function(){var d=$('#dlg');if(d.close)d.close();else d.removeAttribute('open')};
$('#tl-q').oninput=renderList;
$('#tl-dept').onchange=function(){var u=new URL(location.href);if(this.value)u.searchParams.set('dept',this.value);else u.searchParams.delete('dept');history.replaceState(null,'',u);qs=u.searchParams;renderList()};
PM.hooks.push(function(){if(loadedLang&&loadedLang!==PM.S.lang)load();else{renderList();renderDetail()}});
PM.repaint();load();
})();
