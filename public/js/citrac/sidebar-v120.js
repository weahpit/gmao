/* V120 — menus latéraux fiables : un seul gestionnaire délégué, clavier, état mémorisé.
   Aucun autre script ne doit ouvrir/fermer .nav-group : deux gestionnaires s’annulaient. */
(() => {
  'use strict';
  if (window.__citracSidebarV120) return;
  window.__citracSidebarV120 = true;
  const STORE = 'citrac.sidebar.v120';

  const submenuOf = (group) => group ? group.querySelector('.nav-submenu') : null;
  const buttonOf = (group) => group ? group.querySelector('.nav-item.has-submenu') : null;

  function stored() { try { return JSON.parse(sessionStorage.getItem(STORE) || '{}') || {}; } catch (e) { return {}; } }
  function remember(group, open) {
    const btn = buttonOf(group); if (!btn) return;
    const key = (btn.dataset.navKey || btn.textContent || '').trim().slice(0, 80); if (!key) return;
    const state = stored(); state[key] = open;
    try { sessionStorage.setItem(STORE, JSON.stringify(state)); } catch (e) {}
  }
  function apply(group, open) {
    const btn = buttonOf(group), sub = submenuOf(group); if (!group || !btn || !sub) return;
    group.classList.toggle('open', open);
    btn.classList.toggle('has-active', open || !!sub.querySelector('.nav-subitem.active'));
    btn.setAttribute('aria-expanded', open ? 'true' : 'false');
    btn.setAttribute('aria-controls', sub.id);
  }
  function groups() {
    return Array.from(document.querySelectorAll('#sidebar .nav-group')).filter(g => buttonOf(g) && submenuOf(g));
  }
  function init() {
    groups().forEach(function (group, index) {
      const btn = buttonOf(group), sub = submenuOf(group);
      if (!sub.id) sub.id = 'citrac-nav-submenu-' + index;
      if (!btn.dataset.navKey) btn.dataset.navKey = (btn.textContent || '').trim().slice(0, 80) || ('groupe-' + index);
      btn.setAttribute('type', 'button');
      if (btn.dataset.navReady === '1') return;
      btn.dataset.navReady = '1';
      btn.removeAttribute('data-bs-toggle');
      const active = !!sub.querySelector('.nav-subitem.active');
      const state = stored();
      const key = btn.dataset.navKey;
      const open = active || state[key] === true;
      apply(group, open);
    });
  }
  document.addEventListener('click', function (event) {
    const btn = event.target.closest('#sidebar .nav-item.has-submenu');
    if (!btn) return;
    const group = btn.closest('.nav-group'); if (!group) return;
    event.preventDefault();
    event.stopPropagation();
    const open = !group.classList.contains('open');
    if (open) groups().forEach(function (other) { if (other !== group && other.classList.contains('open')) { apply(other, false); remember(other, false); } });
    apply(group, open); remember(group, open);
  }, true);
  document.addEventListener('keydown', function (event) {
    if (event.key !== 'Enter' && event.key !== ' ') return;
    const btn = event.target.closest('#sidebar .nav-item.has-submenu'); if (!btn) return;
    event.preventDefault(); btn.click();
  });
  function start() { init(); }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start, { once: true }); else start();
  document.addEventListener('turbo:load', start);
  document.addEventListener('turbo:before-cache', function () { groups().forEach(function (g) { if (g.classList.contains('open')) remember(g, true); }); });
})();
