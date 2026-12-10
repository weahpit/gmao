/* Proposition en lecture seule : réservation uniquement côté serveur au POST. */
(() => {
 'use strict';
 document.querySelectorAll('[data-local-inventaire-form]').forEach(form=>{const auto=form.querySelector('[name="local_auto"]'),code=form.querySelector('[name="code"]');if(!auto||!code)return;auto.addEventListener('change',()=>{code.readOnly=auto.checked;});code.readOnly=auto.checked;});
 document.querySelectorAll('[data-inventaire-form]').forEach(form=>{
  const number=form.querySelector('[name="numero_inventaire"]'),category=form.querySelector('[name="categorie"]'),automatic=form.querySelector('[name="inventaire_auto"]'),status=form.querySelector('[data-inventaire-status]');
  if(!number||!category||!automatic)return;let request=0;
  async function refresh(){const current=++request;number.readOnly=automatic.checked;if(!automatic.checked){status.textContent='Numéro saisi manuellement : son unicité sera vérifiée.';return;}
   status.textContent='Recherche du prochain numéro…';
   try{const url=new URL(form.dataset.numerotationUrl,location.href);if(url.origin!==location.origin)throw Error('Adresse non autorisée.');url.searchParams.set('categorie',category.value);const response=await fetch(url,{credentials:'same-origin',headers:{'Accept':'application/json'}});const result=await response.json();if(current!==request||!automatic.checked)return;if(!response.ok||typeof result.numero!=='string')throw Error(result.erreur||'Proposition indisponible.');number.value=result.numero;status.textContent='Proposition non réservée : attribution définitive à l’enregistrement.';}
   catch(e){if(current!==request)return;number.readOnly=false;status.textContent='Proposition indisponible. Laissez le mode automatique coché : le serveur attribuera le numéro à l’enregistrement.';}
  }
  category.addEventListener('change',refresh);automatic.addEventListener('change',refresh);number.readOnly=automatic.checked;
 });
})();
