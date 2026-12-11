/* Recherche serveur : jamais de préchargement des données non autorisées. */
(() => {
 'use strict';
 const init = () => {
  const box = document.querySelector('[data-recherche-url]');
  const input = document.getElementById('search-input');
  const panel = document.getElementById('recherche-resultats-v109');
  const live = document.getElementById('recherche-statut-v109');
  if (!box || !input || !panel) return;
  let timer, controller, serial = 0, links = [], current = -1;
  const close = () => { panel.hidden = true; input.setAttribute('aria-expanded', 'false'); input.removeAttribute('aria-activedescendant'); current = -1; };
  const open = () => { panel.hidden = false; input.setAttribute('aria-expanded', 'true'); };
  const text = (message) => { panel.replaceChildren(); const p = document.createElement('p'); p.className = 'recherche-message-v109'; p.textContent = message; panel.append(p); links = []; if(live)live.textContent = message; open(); };
  const select = (index) => {
   if (!links.length) return;
   current = (index + links.length) % links.length;
   links.forEach((link, i) => { link.classList.toggle('selectionne', i === current); link.setAttribute('aria-selected', String(i === current)); });
   input.setAttribute('aria-activedescendant', links[current].id);
   links[current].scrollIntoView({block:'nearest'});
  };
  const safeUrl = (value) => { try { const url = new URL(value, window.location.href); return url.origin === window.location.origin && /^https?:$/.test(url.protocol) ? url.pathname + url.search + url.hash : null; } catch { return null; } };
  const run = async (version, q) => {
   text('Recherche en cours…');
   controller = new AbortController();
   try {
    const url = new URL(box.dataset.rechercheUrl, window.location.href); url.searchParams.set('q',q);
    const response = await fetch(url.pathname+url.search,{signal:controller.signal,credentials:'same-origin',headers:{Accept:'application/json'},cache:'no-store'});
    if (!response.ok) throw new Error('indisponible');
    const data = await response.json();
    if (version !== serial) return;
    panel.replaceChildren(); links = []; current = -1;
    const results = Array.isArray(data.resultats) ? data.resultats : [];
    const groups = new Map();
    results.forEach(result => { const url = safeUrl(result.url); if (!url) return; const group = String(result.module || 'Autres'); if (!groups.has(group)) groups.set(group,[]); groups.get(group).push({...result,url}); });
    groups.forEach((items, module) => {
     const heading = document.createElement('p'); heading.className = 'recherche-module-v109'; heading.textContent = module+' · '+items.length; heading.setAttribute('role','presentation'); panel.append(heading);
     items.forEach(result => {
      const a = document.createElement('a'); a.href = result.url; a.className = 'recherche-lien-v109'; a.id = 'recherche-option-'+links.length; a.setAttribute('role','option'); a.setAttribute('aria-selected','false');
      const strong = document.createElement('strong'); strong.textContent = String(result.titre || 'Consulter la fiche');
      const span = document.createElement('span'); span.textContent = String(result.detail || 'Ouvrir les détails');
      const action = document.createElement('small'); action.textContent = 'Ouvrir le module →'; a.append(strong,span,action); panel.append(a); links.push(a);
     });
    });
    if (!links.length) { const p = document.createElement('p'); p.className = 'recherche-message-v109'; p.textContent = 'Aucun résultat dans vos modules autorisés.'; panel.append(p); }
    if (data.limite) { const p = document.createElement('p'); p.className = 'recherche-message-v109'; p.textContent = 'Premiers résultats par catégorie : précisez votre recherche pour affiner.'; panel.append(p); }
    if (Array.isArray(data.indisponibles) && data.indisponibles.length) { const p = document.createElement('p'); p.className = 'recherche-message-v109'; p.textContent = 'Certaines sources sont temporairement indisponibles : '+data.indisponibles.join(', '); panel.append(p); }
    if(live)live.textContent = links.length+' résultat(s) dans les modules autorisés.';
    open();
   } catch (error) { if (error.name !== 'AbortError' && version === serial) text('Recherche indisponible. Vérifiez votre connexion ou reconnectez-vous.'); }
  };
  input.addEventListener('input', () => {
   clearTimeout(timer); serial++; if (controller) controller.abort();
   const q = input.value.trim(); if (q.length < 2) { links=[]; text('Saisissez au moins 2 caractères.'); return; }
   const version = serial; timer = setTimeout(() => run(version,q),250);
  });
  input.addEventListener('focus', () => { if (panel.childNodes.length) open(); });
  input.addEventListener('keydown',event => {
   if (event.key === 'Escape') { event.preventDefault(); serial++; clearTimeout(timer); if(controller)controller.abort(); close(); }
   if (event.key === 'ArrowDown' || event.key === 'ArrowUp') { event.preventDefault(); open(); select(current + (event.key === 'ArrowDown' ? 1 : -1)); }
   if (event.key === 'Enter') { event.preventDefault(); if(current >= 0 && links[current]) links[current].click(); else if(links.length) links[0].click(); }
  });
  document.addEventListener('click',event => { if(!box.contains(event.target))close(); });
  document.addEventListener('focusin',event => { if(!box.contains(event.target))close(); });
 };
 if(document.readyState === 'loading')document.addEventListener('DOMContentLoaded',init);else init();
})();
