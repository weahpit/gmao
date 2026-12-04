(() => {
 'use strict';
 if (window.citracSuiviV77) return;
 window.citracSuiviV77=true;
 document.addEventListener('click',event=>{
  const target=event.target.closest('[data-suivi-tous],[data-suivi-aucun]');
  if (!target) return;
  const region=target.closest('.suivi-v77');
  if (!region) return;
  region.querySelectorAll('input[name="selection[]"]').forEach(input=>{input.checked=target.hasAttribute('data-suivi-tous');});
 });
 document.addEventListener('change',event=>{
  const input=event.target;
  if (!(input instanceof HTMLElement) || input.getAttribute('form')!=='suivi-masse' || input.getAttribute('name')==='selection[]') return;
  const row=input.closest('tr'),selection=row?.querySelector('input[name="selection[]"]');
  if (selection) selection.checked=true;
  if (input instanceof HTMLInputElement && input.type==='file') {
   const flag=row?.querySelector('input[name$="[fichier_attendu]"]');
   if (flag) flag.value=input.files?.length ? '1' : '0';
  }
 });
 document.addEventListener('submit',event=>{
  const form=event.target;
  if (!(form instanceof HTMLFormElement) || form.id!=='suivi-masse') return;
  const selected=[...form.elements].filter(e=>e.name==='selection[]'&&e.checked);
  if (!selected.length || selected.length>100) {
   event.preventDefault();event.stopImmediatePropagation();
   const region=form.closest('.suivi-v77');
   let message=region.querySelector('.v5-status');
   if (!message) {message=document.createElement('p');message.className='v5-status error';message.setAttribute('role','alert');region.prepend(message);}
   message.textContent='Sélectionner entre 1 et 100 lignes par envoi.';
  }
 },true);
})();
