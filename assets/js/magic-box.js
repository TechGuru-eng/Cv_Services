(() => {
  const csrf = document.querySelector('meta[name="csrf-token"]')?.content;
  async function api(body) {
    const response = await fetch('/magic-box/api/', {method:'POST',redirect:'error',headers:{'Content-Type':'application/json','Accept':'application/json','X-CSRF-Token':csrf},body:JSON.stringify(body)});
    if (response.headers && !(response.headers.get('content-type') || '').includes('application/json')) {
      throw new Error('Le service de commande est indisponible (HTTP '+response.status+'). Réessayez plus tard ou contactez HireMe.');
    }
    let data;
    try { data = await response.json(); }
    catch { throw new Error('Réponse du service de commande invalide. Réessayez plus tard ou contactez HireMe.'); }
    if (!response.ok) throw new Error(data.error || 'Service indisponible. Réessayez plus tard.');
    return data;
  }
  const event = name => api({action:'event',event:name}).catch(() => {});
  const dialog = document.querySelector('#lead-dialog');
  document.querySelectorAll('[data-buy]').forEach(button => button.addEventListener('click', () => {event('cta_clicked');dialog.showModal();event('form_opened');try{if(window.fbq)fbq('track','AddToCart',{content_name:'HireMe Magic Box',value:window.MB_PRICE||5000,currency:'XAF'});}catch(_){}}));
  dialog?.querySelector('.close').addEventListener('click', () => dialog.close());
  dialog?.addEventListener('click', e => {if(e.target === dialog){const r=dialog.getBoundingClientRect();if(e.clientX<r.left||e.clientX>r.right||e.clientY<r.top||e.clientY>r.bottom)dialog.close();}});
  document.querySelector('#lead-form')?.addEventListener('submit', async e => {
    e.preventDefault(); const form=e.currentTarget, button=form.querySelector('[type=submit]'), error=document.querySelector('#form-error');
    if(!form.reportValidity())return;
    try{if(window.fbq)fbq('track','InitiateCheckout',{content_name:'HireMe Magic Box',content_type:'product',value:window.MB_PRICE||5000,currency:'XAF',num_items:1});}catch(_){}
    button.disabled=true;button.textContent='Enregistrement de votre commande…';error.textContent='';
    try {const data=await api({action:'checkout',name:form.elements.name.value,email:form.elements.email.value,phone:form.elements.phone.value,country:form.elements.country.value,consent:form.elements.consent.checked,marketing:form.elements.marketing.checked});setTimeout(()=>location.assign(data.url),250);}
    catch(err){error.textContent=err.message;button.disabled=false;button.textContent='Continuer vers le paiement ↗';}
  });
  document.querySelector('#verify-payment')?.addEventListener('click', async e => {e.currentTarget.disabled=true;try{const data=await api({action:'status'});if(data.status==='paid')location.reload();else document.querySelector('#payment-state').textContent='Votre paiement n’est pas encore confirmé. Réessayez dans quelques instants.';}catch(err){document.querySelector('#form-error').textContent=err.message;}finally{e.target.disabled=false;}});
  document.querySelector('#whatsapp-button')?.addEventListener('click', async e => {e.currentTarget.disabled=true;try{const data=await api({action:'whatsapp'});location.assign(data.url);}catch(err){document.querySelector('#form-error').textContent=err.message;}finally{e.target.disabled=false;}});
  if(dialog)event('landing_view');
  const products=document.querySelector('#contenu');
  if('IntersectionObserver' in window && !matchMedia('(prefers-reduced-motion: reduce)').matches){const reveal=new IntersectionObserver(entries=>entries.forEach(entry=>{if(entry.isIntersecting){entry.target.classList.add('is-visible');reveal.unobserve(entry.target);}}),{threshold:.08});document.querySelectorAll('.reveal').forEach(el=>{el.classList.add('will-reveal');reveal.observe(el);});}
  if(products && 'IntersectionObserver' in window){const observer=new IntersectionObserver(entries=>{if(entries.some(e=>e.isIntersecting)){event('products_view');observer.disconnect();}});observer.observe(products);}
  const scene=document.querySelector('#magic-scene');
  if(scene){let started=false;const start=()=>{if(started)return;started=true;import('/assets/js/magic-box-scene.js?v=20261103-2').then(m=>m.mountScene(scene,document.querySelector('#open-box'))).catch(()=>{document.querySelector('#open-box').textContent='Découvrir les 11 ressources ↓';document.querySelector('#open-box').onclick=()=>products.scrollIntoView();});};if('IntersectionObserver' in window){const o=new IntersectionObserver(entries=>{if(entries.some(e=>e.isIntersecting)){o.disconnect();start();}});o.observe(scene);}else start();}
})();
