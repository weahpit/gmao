(() => {
'use strict';
const form = document.querySelector('[data-quick-url]'), dialog = document.getElementById('export-quick-dialog');
if (!form || !dialog) return;
let type, target;
const libelle = document.getElementById('export-quick-libelle'), msg = document.getElementById('export-quick-message'), save = document.getElementById('export-quick-save');

document.addEventListener('click', e => {
  const b = e.target.closest('[data-quick-type]');
  if (!b) return;
  type = b.dataset.quickType;
  target = document.getElementById(b.dataset.quickTarget);
  libelle.value = '';
  msg.textContent = '';
  document.getElementById('export-quick-title').textContent = 'Ajout rapide : ' + type;
  dialog.showModal();
  libelle.focus();
});

document.getElementById('export-quick-cancel').addEventListener('click', () => dialog.close());

function ajouterAuSelect(select, id, texte, proprietaire, bv) {
  let option = Array.from(select.options).find(o => o.value === id);
  if (!option) {
    option = new Option(texte, id);
    select.add(option);
  }
  if (proprietaire) option.dataset.proprietaire = proprietaire;
  if (bv !== undefined) option.dataset.bv = bv ? '1' : '0';
  select.value = id;
  select.dispatchEvent(new Event('change', { bubbles: true }));
}

function ajouterCaseACocher(conteneur, id, texte) {
  const existante = Array.from(conteneur.querySelectorAll('input[type="checkbox"]')).find(i => i.value === id);
  if (existante) {
    existante.checked = true;
    return;
  }
  const label = document.createElement('label');
  const input = document.createElement('input');
  input.type = 'checkbox';
  input.name = 'documents[]';
  input.value = id;
  input.checked = true;
  label.appendChild(input);
  label.appendChild(document.createTextNode(' ' + texte));
  conteneur.appendChild(label);
}

save.addEventListener('click', async () => {
  save.disabled = true;
  try {
    const data = new FormData();
    data.set('_token', form.querySelector('[name=_token]').value);
    data.set('type', type);
    data.set('libelle', libelle.value);
    data.set('proprietaire', document.getElementById('proprietaire')?.value || '');
    const resp = await fetch(form.dataset.quickUrl, {
      method: 'POST',
      body: data,
      credentials: 'same-origin',
      headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
    });
    const d = await resp.json();
    if (!resp.ok) throw Error(d.message || 'Ajout refusé.');
    if (target instanceof HTMLSelectElement) {
      ajouterAuSelect(target, d.id, d.libelle, d.proprietaire, d.bv);
    } else {
      ajouterCaseACocher(target, d.id, d.libelle);
    }
    dialog.close();
  } catch (e) {
    msg.textContent = e.message;
  } finally {
    save.disabled = false;
  }
});
})();
