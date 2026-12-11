(function(){
var PM=window.PM;if(!PM||!document.getElementById('activity'))return;
var $=PM.$,el=PM.el,tr=PM.tr,CFG=PM.CFG,T=PM.T,S=PM.S;
Object.assign(T.fa,{act_chat:'گفتگو با دستیار',act_checklist:'چک‌لیست',act_exam:'آزمون',o_ok:'همه موارد سالم',o_attention:'نیازمند پیگیری',o_draft:'پیش‌نویس',passed:'قبول',failed:'مردود'});
Object.assign(T.en,{act_chat:'Assistant chat',act_checklist:'Checklist',act_exam:'Exam',o_ok:'All OK',o_attention:'Needs follow-up',o_draft:'Draft',passed:'Passed',failed:'Not passed'});
var ACT=null,ERR=false,last=null;
function nf(n){return S.lang==='fa'?Number(n).toLocaleString('fa-IR'):String(n)}
function day(iso){try{return new Date(iso).toLocaleDateString(S.lang==='fa'?'fa-IR':'en-US',{dateStyle:'medium'})}catch(e){return iso}}
function detail(x){
 if(x.type==='checklist')return x.status==='draft'?tr('o_draft'):tr('o_'+(x.outcome||'ok'));
 if(x.type==='exam')return nf(x.percent)+'% · '+tr(x.passed?'passed':'failed');
 return ''}
function render(){
 var a=$('#activity');a.textContent='';
 if(!PM.logged){var r=el('div','row');r.appendChild(el('span',0,tr('act_login')));var l=el('a','btn p',tr('login'));l.href=CFG.pages.login;r.appendChild(l);a.appendChild(r);return}
 if(ERR)return a.appendChild(el('p','state',tr('act_err')));
 if(ACT===null)return a.appendChild(PM.sk('rows',3));
 if(!ACT.length)return a.appendChild(el('p','state',tr('act_none')));
 var u=el('ul','act');
 ACT.forEach(function(x){var li=el('li');var left=el('span');
  if(x.type==='chat'){var o=el('button','linkish',x.title||'…');o.type='button';o.onclick=function(){PM.openChat(x.id)};left.appendChild(o)}else left.appendChild(el('strong',0,x.title));
  left.appendChild(el('small','state',' · '+tr('act_'+x.type)));li.appendChild(left);
  var dt=detail(x),right=el('span','state',(dt?dt+' · ':'')+day(x.date));
  if(x.type==='chat'){var dl=el('button','chip',tr('ai_del'));dl.type='button';dl.onclick=function(){if(confirm(tr('ai_confirm')))PM.delChat(x.id).then(load).catch(function(){})};right.appendChild(document.createTextNode(' '));right.appendChild(dl)}
  li.appendChild(right);u.appendChild(li)});
 a.appendChild(u)}
function load(){
 last=S.lang;if(!PM.logged||!CFG.activity)return(ACT=[],render());
 fetch(CFG.activity+'?lang='+S.lang,{credentials:'same-origin',headers:{'X-WP-Nonce':(window.wpApiSettings&&wpApiSettings.nonce)||''}}).then(function(r){if(!r.ok)throw 0;return r.json()}).then(function(j){ACT=j;render()}).catch(function(){ERR=true;render()})}
PM.hooks.push(function(){if(last&&last!==S.lang)load();else render()});
PM.repaint();load();
})();
