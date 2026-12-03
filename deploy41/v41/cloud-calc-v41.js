/* GOMARK — калькулятор облачной 1С на главной v41.
   Логика и цены — как в калькуляторе личного кабинета (gm-live.js, cloud.config):
   каждая выбранная программа — отдельная строка «База «…» × N» со счётчиком и ✕,
   при базе КОРП пользователи считаются по цене КОРП, клиент-серверный — за базу.
   Цены по умолчанию — из каталога 1С на 03.12.2026; сервер может подставить
   актуальные через window.GOMARK_CLOUD.config до загрузки файла.
   «К оплате» ведёт в кабинет с выбранным набором (заказ и оплата — там). */
(function(){
 'use strict';
 var root=document.querySelector('[data-g4-calc]'); if(!root) return;
 var D={
  user:{price:1595,korpPrice:1630},
  apps:{
   buh:{name:'1С:Бухгалтерия ПРОФ',price:83},
   buhkorp:{name:'1С:Бухгалтерия 8 КОРП',price:83,korp:true},
   zup:{name:'1С:Зарплата и управление персоналом ПРОФ',price:83},
   unf:{name:'1С:Управление нашей фирмой ПРОФ',price:83},
   ut:{name:'1С:Управление торговлей',price:83},
   retail:{name:'1С:Розница',price:83}
  },
  rdp:{price:500}, conf:{price:500},
  modes:{file:{name:'Файловый',user:0,base:0},cs:{name:'Клиент-серверный',user:0,base:200}},
  maxUsers:100, maxBases:20
 };
 var G=window.GOMARK_CLOUD||{}, cfg=Object.assign({},D,G.config||{});
 var payUrl=G.payUrl||'/personal/#services';
 var QUICK=[['buh','Бухгалтерия'],['zup','ЗУП'],['unf','УНФ']];
 var st={bases:{},users:1,rdp:0,mode:'file',conf:false};
 var $=function(s){return root.querySelector(s)}, $$=function(s){return Array.prototype.slice.call(root.querySelectorAll(s))};
 var rub=function(n){return String(Math.round(n)).replace(/\B(?=(\d{3})+(?!\d))/g,' ')+' ₽'};
 var esc=function(s){return String(s).replace(/[&<>"]/g,function(c){return{'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c]})};
 var nb=function(){return Object.keys(st.bases).reduce(function(s,k){return s+st.bases[k]},0)};
 var korp=function(){return Object.keys(st.bases).some(function(k){return cfg.apps[k]&&cfg.apps[k].korp})};

 var box=$('[data-g4-bases]'), list=$('[data-g4-hint]');
 list.removeAttribute('data-g4-hint'); list.className='gmx-bases'; list.setAttribute('aria-live','polite');
 /* режимы: в разметке v40 клиент-серверный назывался server */
 $$('[data-g4-mode="server"]').forEach(function(b){b.setAttribute('data-g4-mode','cs')});

 function lines(){
  var U=st.users,B=nb(),k=korp(),L=[];
  L.push(['Пользователи ('+(k?'КОРП':'ПРОФ')+') × '+U,(k?cfg.user.korpPrice:cfg.user.price)*U]);
  Object.keys(st.bases).forEach(function(a){L.push(['База «'+cfg.apps[a].name+'» × '+st.bases[a],cfg.apps[a].price*st.bases[a]])});
  if(st.rdp) L.push(['Удалённый рабочий стол × '+st.rdp,cfg.rdp.price*st.rdp]);
  if(st.conf) L.push(['Доступ к конфигуратору',cfg.conf.price]);
  var m=cfg.modes[st.mode];
  if(m&&m.user) L.push([m.name+': пользователи × '+U,m.user*U]);
  if(m&&m.base&&B) L.push([m.name+': базы × '+B,m.base*B]);
  return L;
 }
 function step(key,val,label){
  return '<span class="g4-step"><button type="button" data-gb="'+key+'" data-d="-1" aria-label="'+esc(label)+': меньше">−</button><b>'+val+'</b><button type="button" data-gb="'+key+'" data-d="1" aria-label="'+esc(label)+': больше"'+(nb()>=cfg.maxBases?' disabled':'')+'>+</button></span>';
 }
 function render(){
  var quick=QUICK.filter(function(q){return cfg.apps[q[0]]}).map(function(q){var on=!!st.bases[q[0]];return '<button type="button" class="g4-chip" aria-pressed="'+on+'" data-gq="'+q[0]+'">'+(on?'✓ ':'+ ')+esc(q[1])+'</button>'}).join('');
  var other=Object.keys(cfg.apps).filter(function(k){return !st.bases[k]&&!QUICK.some(function(q){return q[0]===k})});
  if(other.length) quick+='<select class="g4-select" data-go aria-label="Другая программа 1С"><option value="">+ Другая программа 1С…</option>'+other.map(function(k){return '<option value="'+k+'">'+esc(cfg.apps[k].name)+'</option>'}).join('')+'</select>';
  box.innerHTML=quick;
  list.innerHTML=Object.keys(st.bases).map(function(k){var a=cfg.apps[k];return '<div class="gmx-base"><span><b>'+esc(a.name)+'</b><small>'+rub(a.price)+' за базу в месяц</small></span><span class="gmx-base-r">'+step(k,st.bases[k],a.name)+'<button type="button" class="gmx-base-x" data-gr="'+k+'" aria-label="Убрать '+esc(a.name)+'">✕</button></span></div>'}).join('')||'<p class="g4-hint">Выберите программу — кнопкой выше или из списка.</p>';

  $('[data-g4-val="users"]').textContent=st.users;
  $('[data-g4-val="rdp"]').textContent=st.rdp;
  $('[data-g4-dec="users"]').disabled=st.users<=1;
  $('[data-g4-inc="users"]').disabled=st.users>=cfg.maxUsers;
  $('[data-g4-dec="rdp"]').disabled=st.rdp<=0;
  $('[data-g4-inc="rdp"]').disabled=st.rdp>=st.users;
  var up=$('[data-g4-price="users"]'); if(up) up.textContent=rub(korp()?cfg.user.korpPrice:cfg.user.price);
  $$('[data-g4-price="rdp"]').forEach(function(e){e.textContent=rub(cfg.rdp.price)});
  $$('[data-g4-price="conf"]').forEach(function(e){e.textContent=rub(cfg.conf.price)});
  $$('[data-g4-price="server"]').forEach(function(e){e.textContent=rub((cfg.modes.cs||{}).base||0)});
  $$('[data-g4-mode]').forEach(function(b){b.setAttribute('aria-pressed',b.getAttribute('data-g4-mode')===st.mode?'true':'false')});
  var conf=$('[data-g4-conf]'); if('checked' in conf && conf.type==='checkbox'){conf.checked=st.conf;} else {conf.setAttribute('aria-pressed',st.conf?'true':'false'); conf.textContent=st.conf?'✓ Добавлен':'+ Добавить';}

  var L=lines(), total=L.reduce(function(s,l){return s+l[1]},0), n=nb();
  var box2=$('[data-g4-lines]'); box2.innerHTML='';
  L.forEach(function(l){var d=document.createElement('div'),a=document.createElement('span'),b=document.createElement('span');a.textContent=l[0];b.textContent=rub(l[1]);d.appendChild(a);d.appendChild(b);box2.appendChild(d)});
  $('[data-g4-total]').textContent=rub(total);
  var pay=$('[data-g4-pay]');
  $('[data-g4-pay-text]').textContent=n?('К оплате · '+rub(total)+' / мес'):'Выберите программу';
  pay.setAttribute('aria-disabled',n?'false':'true');
  var q=new URLSearchParams({cloud:'1',bases:Object.keys(st.bases).map(function(k){return k+':'+st.bases[k]}).join('|'),users:st.users,rdp:st.rdp,mode:st.mode,conf:st.conf?1:0});
  var u=payUrl.split('#'); pay.href=u[0]+(u[0].indexOf('?')<0?'?':'&')+q.toString()+(u[1]?'#'+u[1]:'');
 }
 function add(k){ if(cfg.apps[k]&&!st.bases[k]&&nb()<cfg.maxBases) st.bases[k]=1; }
 function clamp(){st.users=Math.max(1,Math.min(cfg.maxUsers,st.users)); st.rdp=Math.max(0,Math.min(st.users,st.rdp));}

 root.addEventListener('click',function(e){
  var t=e.target.closest('[data-gq],[data-gb],[data-gr],[data-g4-inc],[data-g4-dec],[data-g4-mode],button[data-g4-conf]'); if(!t||!root.contains(t)) return;
  if(t.hasAttribute('data-gq')){var k=t.getAttribute('data-gq'); if(st.bases[k]) delete st.bases[k]; else add(k);}
  else if(t.hasAttribute('data-gb')){var b=t.getAttribute('data-gb'),v=st.bases[b]+(+t.getAttribute('data-d')); if(v<1) delete st.bases[b]; else if(nb()<cfg.maxBases||v<st.bases[b]) st.bases[b]=v;}
  else if(t.hasAttribute('data-gr')) delete st.bases[t.getAttribute('data-gr')];
  else if(t.hasAttribute('data-g4-inc')) st[t.getAttribute('data-g4-inc')]++;
  else if(t.hasAttribute('data-g4-dec')) st[t.getAttribute('data-g4-dec')]--;
  else if(t.hasAttribute('data-g4-mode')) st.mode=cfg.modes[t.getAttribute('data-g4-mode')]?t.getAttribute('data-g4-mode'):'file';
  else st.conf=!st.conf;
  clamp(); render();
 });
 root.addEventListener('change',function(e){
  if(e.target.matches&&e.target.matches('input[data-g4-conf]')){st.conf=e.target.checked; render(); return;}
  var s=e.target.closest('[data-go]'); if(s&&s.value){add(s.value); render();}
 });
 /* без выбранной программы «К оплате» не ведёт никуда */
 $('[data-g4-pay]').addEventListener('click',function(e){if(!nb()){e.preventDefault(); var f=box.querySelector('button,select'); if(f) f.focus();}});
 render();
})();
