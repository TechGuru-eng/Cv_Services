document.addEventListener('submit', async event => {
  const button=event.submitter;
  if(button?.name!=='action' || button.value!=='verify')return;
  event.preventDefault();
  const form=event.target;
  let result=form.querySelector('[data-verification-result]');
  if(!result){result=document.createElement('p');result.dataset.verificationResult='';result.setAttribute('role','status');result.style.cssText='max-width:340px;color:#ffe27e;white-space:normal';button.after(result);}
  button.disabled=true;button.textContent='Vérification en cours…';result.textContent='Connexion à Chariow…';
  try {
    const response=await fetch('/admin/magic-box-verify/',{method:'POST',body:new FormData(form),headers:{Accept:'application/json'},redirect:'error'});
    if(!(response.headers.get('content-type')||'').includes('application/json'))throw new Error('Le serveur n’a pas renvoyé le résultat attendu. Actualisez la page, vérifiez votre connexion administrateur et les fichiers téléversés.');
    const data=await response.json();
    if(!response.ok)throw new Error(data.error||'Vérification indisponible.');
    result.textContent=data.message;
    const row=form.closest('tr');
    const state=row?.querySelector('[data-payment-status]');if(state)state.textContent=data.status;
    const provider=row?.querySelector('[data-provider-status]');if(provider)provider.textContent=data.provider_state||'non vérifié';
    const checked=row?.querySelector('[data-checked-at]');if(checked)checked.textContent=data.checked_at||'—';
    if(data.status==='paid'){
      const reload=document.createElement('a');reload.href=location.pathname+location.search+'#'+row.id;reload.textContent='Actualiser pour gérer la livraison';reload.style.display='block';reload.addEventListener('click',e=>{e.preventDefault();location.reload();});result.after(reload);
    }
  }catch(error){result.textContent=error instanceof TypeError?'Connexion interrompue ou session expirée. Actualisez la page et réessayez.':error.message;}
  finally{button.disabled=false;button.textContent='Vérifier avec Chariow';}
});

document.addEventListener('click',async event=>{
  const button=event.target.closest('[data-whatsapp-intent]');if(!button)return;
  const form=button.closest('form');
  let result=form.querySelector('[data-whatsapp-result]');
  if(!result){result=document.createElement('p');result.dataset.whatsappResult='';result.setAttribute('role','status');result.style.cssText='max-width:340px;color:#ffe27e';button.after(result);}
  const popup=window.open('about:blank','_blank');if(popup)popup.opener=null;
  const data=new FormData(form);data.set('intent',button.dataset.whatsappIntent);
  button.disabled=true;result.textContent=button.dataset.whatsappIntent==='followup'?'Vérification du paiement avant relance…':'Préparation du message…';
  try{
    const response=await fetch('/admin/magic-box-verify/',{method:'POST',body:data,headers:{Accept:'application/json'},redirect:'error'});
    if(!(response.headers.get('content-type')||'').includes('application/json'))throw new Error('Actualisez la page et vérifiez votre session administrateur.');
    const payload=await response.json();if(!response.ok)throw new Error(payload.error||'Action indisponible.');
    const destination=new URL(payload.url);if(destination.origin!=='https://wa.me')throw new Error('Destination WhatsApp invalide.');
    result.textContent='Message prêt à relire dans WhatsApp. Aucun message n’a été envoyé automatiquement.';
    if(popup)popup.location.href=destination.href;else location.assign(destination.href);
  }catch(error){if(popup)popup.close();result.textContent=error.message||'Impossible de préparer WhatsApp.';}
  finally{button.disabled=false;}
});
