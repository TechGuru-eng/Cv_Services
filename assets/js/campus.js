/* HireMe Campus page logic: no personal data is sent to analytics. */
(function(){
'use strict';
var $=function(s,r){return (r||document).querySelector(s)};
var $$=function(s,r){return Array.prototype.slice.call((r||document).querySelectorAll(s))};
var money=function(n){return String(Math.round(n)).replace(/\B(?=(\d{3})+(?!\d))/g,' ')};
var esc=function(s){return String(s).replace(/[&<>"']/g,function(c){return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]})};
function track(name,params){try{if(typeof window.fbq==='function')window.fbq('trackCustom',name,params||{});if(typeof window.gtag==='function')window.gtag('event',name,params||{});}catch(e){}}
var ATTR=(function(){var a={};try{var k='hm_campus_attr';var s=sessionStorage.getItem(k);if(s){a=JSON.parse(s)||{}}else{var p=new URLSearchParams(location.search);['utm_source','utm_medium','utm_campaign'].forEach(function(n){var v=p.get(n);if(v)a[n]=String(v).slice(0,60)});if(document.referrer){try{var h=new URL(document.referrer).hostname;if(h&&h!==location.hostname)a.ref=h.slice(0,60)}catch(e){}}sessionStorage.setItem(k,JSON.stringify(a))}}catch(e){}return a})();
try{if(window.fbq)window.fbq('track','ViewContent',{content_name:'campus_page'})}catch(e){}
var P=window.CAMPUS_PRICES||{essentiel:400000,campus:500000,institution:700000};

/* reveal + counters */
var io=('IntersectionObserver' in window)?new IntersectionObserver(function(es){es.forEach(function(e){if(e.isIntersecting){e.target.classList.add('in');io.unobserve(e.target);}})},{threshold:.12}):null;
$$('.reveal').forEach(function(el){if(io)io.observe(el);else el.classList.add('in');});
var reduce=window.matchMedia&&window.matchMedia('(prefers-reduced-motion: reduce)').matches;
var cio=('IntersectionObserver' in window)?new IntersectionObserver(function(es){es.forEach(function(e){if(!e.isIntersecting)return;cio.unobserve(e.target);var el=e.target,end=parseInt(el.getAttribute('data-count'),10),suf=el.getAttribute('data-suffix')||'';if(reduce){el.textContent=money(end)+suf;return;}var t0=null;function step(t){if(!t0)t0=t;var p=Math.min(1,(t-t0)/1400);el.textContent=money(end*(1-Math.pow(1-p,3)))+suf;if(p<1)requestAnimationFrame(step);}requestAnimationFrame(step);});},{threshold:.5}):null;
$$('[data-count]').forEach(function(el){var end=parseInt(el.getAttribute('data-count'),10);el.textContent=money(end)+(el.getAttribute('data-suffix')||'');if(cio&&!reduce){el.textContent='0'+(el.getAttribute('data-suffix')||'');cio.observe(el);}});

/* pricing rules: display only, the server recomputes everything */
var DELIV={
 essentiel:['CV professionnels et personnalisés','Formats Word et PDF','Collecte centralisée des informations','Contrôle qualité','Coordination institutionnelle du projet'],
 campus:['600 CV professionnels personnalisés','Formats Word et PDF','Coordination centralisée du projet','Collecte des informations','Contrôle qualité'],
 institution:['CV personnalisés pour toute la promotion','Formats Word et PDF','Gestion de projet à grande échelle','Collecte centralisée des informations','Contrôle qualité'],
 sur_mesure:['Offre adaptée à votre volume ou à vos besoins','Chiffrage personnalisé après échange avec notre équipe']};
function pkg(n){
 if(n>=400&&n<=599)return {key:'essentiel',label:'Pack Essentiel',price:P.essentiel};
 if(n===600)return {key:'campus',label:'Pack Campus',price:P.campus};
 if(n>=601&&n<=1000)return {key:'institution',label:'Pack Institution',price:P.institution};
 return {key:'sur_mesure',label:'Offre sur mesure',price:null};
}
var state={students:null,key:null};
function setPick(n){
 var el=$('#pick');if(!el)return;
 if(!n){el.textContent='Indiquez le nombre d’étudiants dans le calculateur pour préremplir votre demande (facultatif).';return;}
 var p=pkg(n);state.students=n;state.key=p.key;
 el.textContent=n+' CV · '+p.label+' · '+(p.price===null?'Sur devis personnalisé':'estimation '+money(p.price)+' FCFA (indicative, le devis final fait foi)');
 var inp=$('#f-students');if(inp&&!inp.dataset.touched)inp.value=n;
}

/* calculator */
var num=$('#calc-n'),rng=$('#calc-r');
function calc(from){
 if(!num)return;
 var v=parseInt(from==='r'?rng.value:num.value,10);
 if(isNaN(v)||v<1)v=0;
 if(v>100000)v=100000;
 if(from==='r')num.value=v;else rng.value=Math.min(Math.max(v,0),1200);
 var p=pkg(v||0);
 $('#calc-cvs').textContent=v?money(v):'-';
 $('#calc-pkg').textContent=v?p.label:'-';
 $('#calc-total').textContent=!v?'-':(p.price===null?'Sur devis':money(p.price)+' FCFA');
 $('#calc-avg').textContent=(!v||p.price===null)?(v?'Selon devis':'-'):'≈ '+money(p.price/v)+' FCFA';
 var ul=$('#calc-del');ul.innerHTML='';
 if(v){DELIV[p.key].forEach(function(t){var li=document.createElement('li');li.textContent=t;ul.appendChild(li);});}
 $('#calc-go').disabled=!v;
 $('#calc-hint').textContent=(v&&v<400)?'En dessous de 400 CV, nous établissons un devis adapté à votre effectif.':((v>1000)?'Au-delà de 1 000 CV, nous établissons un devis adapté à votre volume.':'');
 window.__calc={n:v,key:p.key};
}
if(num){num.addEventListener('input',function(){calc('n');});rng.addEventListener('input',function(){calc('r');});
 var used=false;[num,rng].forEach(function(e){e.addEventListener('change',function(){var n=window.__calc&&window.__calc.n;if(n)track('CampusCalculator',{students:n,package:window.__calc.key});});});
 calc('n');
 $('#calc-go').addEventListener('click',function(){var c=window.__calc||{};if(!c.n)return;var f=$('#f-students');if(f){f.value=c.n;f.dataset.touched='1';}setPick(c.n);track('CampusPackageSelect',{package:c.key,source:'calculator'});$('#devis').scrollIntoView({behavior:reduce?'auto':'smooth'});setTimeout(function(){var f1=$('#f-institution_name');if(f1)f1.focus({preventScroll:true});},500);});
}
$$('[data-choose]').forEach(function(b){b.addEventListener('click',function(e){var k=b.getAttribute('data-choose'),n=parseInt(b.getAttribute('data-n')||'0',10);if(n){var f=$('#f-students');if(f){f.value=n;f.dataset.touched='';}setPick(n);}else{state.key=k;var el=$('#pick');if(el)el.textContent=(k==='sur_mesure'?'Offre sur mesure · devis personnalisé':'');}track('CampusPackageSelect',{package:k,source:'pricing'});});});

/* quote form */
var form=$('#quote-form');
if(form){
 var started=false,busy=false,CSRF=(document.querySelector('meta[name=campus-csrf]')||{}).content||'';
 var F=function(n){return $('#f-'+n)};
 var rules={
  institution_name:function(v){return v.trim().length>=2||'Indiquez le nom de votre établissement.'},
  institution_type:function(v){return !!v||'Choisissez le type d’établissement.'},
  city:function(v){return v.trim().length>=2||'Indiquez la ville.'},
  contact_name:function(v){return (v.trim().length>=3&&v.trim().indexOf(' ')>0)||'Indiquez votre nom et votre prénom.'},
  contact_role:function(v){return v.trim().length>=2||'Indiquez votre fonction.'},
  email:function(v){return /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(v.trim())||'Adresse e-mail invalide.'},
  phone:function(v){var d=v.replace(/\D/g,'');return (/^\+?[0-9 ().-]{8,22}$/.test(v.trim())&&d.length>=8&&d.length<=15)||'Numéro de téléphone ou WhatsApp invalide (ex. +237 6XX XXX XXX).'},
  students:function(v){var n=parseInt(v,10);return (/^\d{1,6}$/.test(v.trim())&&n>=1&&n<=100000)||'Indiquez le nombre d’étudiants (entre 1 et 100 000).'}
 };
 function mark(name,msg){var el=F(name);if(!el)return;var box=el.closest('.fld');if(!box)return;var er=box.querySelector('.err');if(msg){box.classList.add('bad');if(er)er.textContent=msg;el.setAttribute('aria-invalid','true');}else{box.classList.remove('bad');el.removeAttribute('aria-invalid');}}
 Object.keys(rules).forEach(function(k){var el=F(k);if(!el)return;el.addEventListener('blur',function(){var r=rules[k](el.value);mark(k,r===true?'':r);});el.addEventListener('input',function(){if(k==='students')el.dataset.touched='1';if(el.closest('.fld').classList.contains('bad')){var r=rules[k](el.value);if(r===true)mark(k,'');}});});
 form.addEventListener('focusin',function(){if(!started){started=true;track('CampusQuoteStart',{});}});
 function msg(kind,html){var m=$('#form-msg');m.className='formmsg show '+kind;m.innerHTML=html;m.setAttribute('role',kind==='ok'?'status':'alert');m.scrollIntoView({block:'nearest',behavior:reduce?'auto':'smooth'});}
 form.addEventListener('submit',function(e){
  e.preventDefault();if(busy)return;
  var bad=null;Object.keys(rules).forEach(function(k){var r=rules[k](F(k).value);mark(k,r===true?'':r);if(r!==true&&!bad)bad=F(k);});
  var cons=$('#f-consent');var cbox=cons.closest('.consent');var cerr=$('#err-consent');
  if(!cons.checked){cerr.style.display='block';if(!bad)bad=cons;}else cerr.style.display='none';
  if(bad){bad.focus();msg('ko','Veuillez corriger les champs signalés.');return;}
  var extras=$$('input[name=extras]:checked',form).map(function(x){return x.value});
  var body={institution_name:F('institution_name').value,institution_type:F('institution_type').value,city:F('city').value,contact_name:F('contact_name').value,contact_role:F('contact_role').value,email:F('email').value,phone:F('phone').value,students:parseInt(F('students').value,10),website:F('website').value,programs:F('programs').value,cv_language:F('cv_language').value,deadline:F('deadline').value,extras:extras,message:F('message').value,consent:true,company_site:($('#f-company_site')||{}).value||'',attr:ATTR};
  busy=true;var btn=$('#f-submit');btn.disabled=true;$('#form-msg').className='formmsg';
  fetch('/cv-ecoles-universites/api/',{method:'POST',redirect:'error',credentials:'same-origin',headers:{'Content-Type':'application/json','Accept':'application/json','X-Campus-CSRF':CSRF},body:JSON.stringify(body)})
  .then(function(r){return r.text().then(function(t){var d;try{d=JSON.parse(t)}catch(x){d=null}return {s:r.status,d:d}})})
  .then(function(x){
    if(x.d&&x.d.ok&&x.d.reference){
      var wa='https://wa.me/237654250688?text='+encodeURIComponent('Bonjour HireMe, je viens d’envoyer la demande de devis '+x.d.reference+'.');
      var est=(x.d.price===null||x.d.price===undefined)?'Offre sur mesure, devis personnalisé':(esc(x.d.package)+' · estimation indicative '+money(x.d.price)+' FCFA');
      msg('ok','<strong>Demande enregistrée.</strong> Votre référence : <strong>'+esc(x.d.reference)+'</strong>.<br>'+est+'. Notre équipe vous répond rapidement.'+(x.d.duplicate?'<br>Cette demande avait déjà été reçue aujourd’hui : aucun doublon n’a été créé.':'')+'<br><a href="'+wa+'" target="_blank" rel="noopener">Poursuivre sur WhatsApp</a>');
      track('CampusQuoteSubmit',{package:x.d.package||'',students:body.students});
      try{var pv=(x.d&&typeof x.d.price==='number')?x.d.price:0;if(window.fbq)window.fbq('track','Lead',{content_name:'campus_quote',content_category:x.d.package||'',value:pv,currency:'XAF'});if(typeof window.gtag==='function')window.gtag('event','generate_lead',{currency:'XAF',value:pv,package:x.d.package||''})}catch(e){}
      form.reset();started=false;
    }else{
      if(x.d&&x.d.fields){Object.keys(x.d.fields).forEach(function(k){mark(k,x.d.fields[k]);});if(x.d.fields.consent)$('#err-consent').style.display='block';}
      msg('ko',esc((x.d&&x.d.error)||'Service momentanément indisponible. Votre demande n’a pas été enregistrée : écrivez-nous sur WhatsApp au +237 654 250 688.'));
    }
  }).catch(function(){msg('ko','Connexion impossible. Votre demande n’a pas été enregistrée : réessayez ou écrivez-nous sur WhatsApp au +237 654 250 688.');})
  .then(function(){busy=false;btn.disabled=false;});
 });
}
$$('a[href^="https://wa.me/"]').forEach(function(a){a.addEventListener('click',function(){track('CampusWhatsAppClick',{});});});
setPick(null);
document.addEventListener('click',function(e){var a=e.target&&e.target.closest?e.target.closest('a[href]'):null;if(!a)return;var h=a.getAttribute('href')||'';var ch=h.indexOf('wa.me')>-1?'whatsapp':(h.indexOf('tel:')===0?'phone':(h.indexOf('mailto:')===0?'email':''));if(ch){track('CampusContact',{channel:ch});try{if(window.fbq)window.fbq('track','Contact',{content_name:'campus_'+ch})}catch(x){}}});
})();
