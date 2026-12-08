/* CITRAC V88.1 : chargement manuel seulement, sans polling ni timers automatiques. */
(function () {
    'use strict';
    if (window.CitracV88) return;
    let active = 0, nativeBusy = false, timer = null, overlay = null;
    let userIntent = null, intentReset = null;
    function ensureOverlay() {
        if (overlay || !document.body) return;
        overlay = document.createElement('div'); overlay.className = 'v88-loading'; overlay.hidden = true;
        overlay.setAttribute('role', 'status'); overlay.setAttribute('aria-live', 'polite');
        const card = document.createElement('div'); card.className = 'v88-loading-card';
        const spinner = document.createElement('span'); spinner.className = 'v88-spinner'; spinner.setAttribute('aria-hidden', 'true');
        const title = document.createElement('strong'); title.textContent = 'Enregistrement en cours…';
        const text = document.createElement('p'); text.textContent = 'Veuillez patienter. Ne fermez pas cette page pendant le traitement.';
        card.append(spinner, title, text); overlay.append(card); document.body.append(overlay);
    }
    function sync() {
        ensureOverlay();
        if (!overlay) return;
        if (active > 0 || nativeBusy) {
            if (!timer && overlay.hidden) timer = setTimeout(function () { timer = null; if (active > 0 || nativeBusy) overlay.hidden = false; }, 120);
        } else { clearTimeout(timer); timer = null; overlay.hidden = true; }
    }
    function start(label) { ensureOverlay(); if (overlay) overlay.querySelector('strong').textContent = label || 'Enregistrement en cours…'; active++; sync(); let done = false; return function () { if (!done) { done = true; active = Math.max(0, active - 1); sync(); } }; }
    function writing(method) { return !['GET', 'HEAD', 'OPTIONS'].includes(String(method || 'GET').toUpperCase()); }
    // Le contexte doit venir d'un bouton de sauvegarde/rafraîchissement ou d'un formulaire.
    // Une requête POST seule n'est JAMAIS une preuve d'action utilisateur.
    function intent(kind) {
        userIntent = kind;
        clearTimeout(intentReset);
        intentReset = setTimeout(function () { userIntent = null; intentReset = null; }, 0);
    }
    function label(kind) { return kind === 'refresh' ? 'Actualisation en cours…' : 'Enregistrement en cours…'; }
    function eligible(element) {
        if (!element || element.closest('[data-loading="off"]')) return null;
        const explicit = element.getAttribute('data-loading');
        if (explicit === 'save' || explicit === 'refresh') return explicit;
        if (element.form && element.type === 'submit' && writing(element.form.method)
            && (!element.form.target || element.form.target === '_self')) return 'save';
        const name = [element.id, element.getAttribute('name'), element.getAttribute('aria-label'), element.getAttribute('title'), element.textContent].filter(Boolean).join(' ')
            .normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase();
        if (/refresh|rafraich|actualis|recharg/.test(name)) return 'refresh';
        if (/save|enregistr|sauvegard/.test(name)) return 'save';
        return null;
    }
    document.addEventListener('click', function (event) {
        if (!event.isTrusted) return;
        const element = event.target.closest('button,input[type="submit"],input[type="button"],a,[data-loading]');
        if (!element || element.disabled) return;
        const kind = eligible(element);
        if (!kind) return;
        if (element.form && element.type === 'submit' && !element.form.noValidate && !element.form.checkValidity()) return;
        intent(kind);
    }, true);
    document.addEventListener('keydown', function (event) {
        if (!event.isTrusted) return;
        if (event.key === 'F5' || ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 'r')) {
            nativeBusy = true; ensureOverlay(); if (overlay) { overlay.querySelector('strong').textContent = label('refresh'); overlay.hidden = false; }
            return;
        }
        const form = event.target.closest('form');
        if (event.key === 'Enter' && form && event.target.tagName !== 'TEXTAREA'
            && writing(form.method) && form.dataset.loading !== 'off' && form.checkValidity()) intent('save');
    }, true);
    // Même pendant une action manuelle, les callbacks d'intervalles restent hors contexte.
    const originalInterval = window.setInterval;
    window.setInterval = function (callback, delay) {
        if (typeof callback !== 'function') return originalInterval.apply(this, arguments);
        const args = Array.prototype.slice.call(arguments, 2);
        return originalInterval.call(this, function () {
            const previous = userIntent; userIntent = null;
            try { return callback.apply(this, args); } finally { userIntent = previous; }
        }, delay);
    };
    const originalFetch = window.fetch;
    if (originalFetch) window.fetch = function (input, options) {
        const method = options && options.method || input && input.method || 'GET';
        const kind = userIntent;
        if (!kind || (kind !== 'refresh' && !writing(method))) return originalFetch.apply(this, arguments);
        const finish = start(label(kind));
        try { return originalFetch.apply(this, arguments).finally(finish); } catch (error) { finish(); throw error; }
    };
    const originalOpen = XMLHttpRequest.prototype.open, originalSend = XMLHttpRequest.prototype.send;
    XMLHttpRequest.prototype.open = function (method) { this.v88Writing = writing(method); return originalOpen.apply(this, arguments); };
    XMLHttpRequest.prototype.send = function () {
        const kind = userIntent;
        if (!kind || (kind !== 'refresh' && !this.v88Writing)) return originalSend.apply(this, arguments);
        const finish = start(label(kind)); this.addEventListener('loadend', finish, { once: true });
        try { return originalSend.apply(this, arguments); } catch (error) { finish(); throw error; }
    };
    document.addEventListener('submit', function (event) {
        const form = event.target;
        if (!userIntent || !(form instanceof HTMLFormElement) || !writing(form.method)
            || (form.target && form.target !== '_self') || form.dataset.loading === 'off') return;
        if (nativeBusy) { event.preventDefault(); return; }
        // Vérifier l'annulation par tous les gestionnaires avant d'afficher le chargement natif.
        setTimeout(function () { if (!event.defaultPrevented) { nativeBusy = true; sync(); } }, 0);
    }, true);
    // Lors d'un vrai rechargement du navigateur, aucune requête de polling n'est concernée.
    function reloadLoading() {
        const navigation = window.performance && performance.getEntriesByType('navigation')[0];
        if (!navigation || navigation.type !== 'reload' || document.readyState === 'complete') return;
        nativeBusy = true; ensureOverlay(); if (overlay) { overlay.querySelector('strong').textContent = label('refresh'); overlay.hidden = false; }
    }
    reloadLoading();
    if (!document.body) document.addEventListener('DOMContentLoaded', reloadLoading, { once: true });
    function reset() { active = 0; nativeBusy = false; userIntent = null; clearTimeout(intentReset); sync(); }
    window.addEventListener('load', reset);
    window.addEventListener('pageshow', reset);
    // Pour les sauvegardes après await/confirmation, l'écran peut utiliser withLoading.
    // L'appel est volontaire ; jamais de détection par URL ni par contenu du formulaire.
    window.CitracV88 = {
        start: start,
        withLoading: function (action, kind) {
            const finish = start(label(kind));
            try { return Promise.resolve(action()).finally(finish); } catch (error) { finish(); throw error; }
        }
    };

    function paginationNumbers(total, current) {
        total = Math.max(1, Number(total)); current = Math.max(1, Math.min(total, Number(current)));
        const numbers = [];
        for (let p = 1; p <= total; p++) if (total <= 9 || p <= 3 || p > total - 3 || Math.abs(p - current) <= 1) numbers.push(p);
        return numbers;
    }
    window.CitracV88.paginationNumbers = paginationNumbers;
    function compactPagination() {
        const marker = document.querySelector('[data-v88-compact-pagination]'); const scope = marker && marker.parentElement; if (!scope) return;
        scope.querySelectorAll('.table-pagination, .pagination, [class*="pagination"]').forEach(function (nav) {
            const candidates = Array.from(nav.querySelectorAll('a,button,span.page-link,span.table-pagination__bouton'))
                .filter(function (el) { return /^\d+$/.test(el.textContent.trim()); });
            if (candidates.length <= 9) return;
            const currentItem = candidates.find(function (el) { return el.getAttribute('aria-current') === 'page' || el.classList.contains('is-active') || el.classList.contains('active') || el.closest('li.active'); });
            const current = currentItem ? Number(currentItem.textContent.trim()) : 1;
            const total = Math.max.apply(null, candidates.map(function (el) { return Number(el.textContent.trim()); }));
            const keep = new Set(paginationNumbers(total, current));
            // Ne jamais modifier les handlers, liens ou états de la pagination existante.
            nav.querySelectorAll('.v88-page-gap').forEach(function (el) { el.remove(); });
            let last = 0;
            candidates.forEach(function (el) {
                const number = Number(el.textContent.trim()); const node = el.parentElement.tagName === 'LI' ? el.parentElement : el;
                if (!keep.has(number)) { node.setAttribute('data-v88-page-hidden', ''); return; }
                node.removeAttribute('data-v88-page-hidden');
                if (last && number > last + 1) { const gap = document.createElement(node.tagName === 'LI' ? 'li' : 'span'); gap.className = 'v88-page-gap table-pagination__points'; gap.textContent = '…'; gap.setAttribute('aria-hidden', 'true'); node.before(gap); }
                last = number;
            });
        });
    }
    function init() {
        ensureOverlay();
        let selectedRoom = null, tooltip = null, hideTimer = null;
        function hide() { if (tooltip) tooltip.hidden = true; tooltip = null; selectedRoom = null; }
        function show(room) {
            clearTimeout(hideTimer); hide(); selectedRoom = room;
            tooltip = document.getElementById(room.getAttribute('aria-describedby')); if (!tooltip) return;
            tooltip.hidden = false;
            tooltip.style.borderTopColor = room.classList.contains('v88-room-equipped') ? '#15803d' : '#2563eb';
            const r = room.getBoundingClientRect(), box = tooltip.getBoundingClientRect();
            const left = Math.max(12, Math.min(r.left + r.width / 2 - box.width / 2, window.innerWidth - box.width - 12));
            let top = r.bottom + 10; if (top + box.height > window.innerHeight - 12) top = Math.max(12, r.top - box.height - 10);
            tooltip.style.left = left + 'px'; tooltip.style.top = top + 'px';
        }
        document.querySelectorAll('.v88-room').forEach(function (room) {
            room.addEventListener('mouseenter', function () { show(room); }); room.addEventListener('focus', function () { show(room); });
            room.addEventListener('mouseleave', function () { hideTimer = setTimeout(hide, 160); });
            room.addEventListener('blur', function () { hideTimer = setTimeout(hide, 160); });
            // Adapter uniquement la typographie au rectangle réel, ne jamais remplacer le nom par un numéro.
            const fit = function () {
                const name = room.querySelector('.v88-room-name'), count = room.querySelector('.v88-room-count'); if (!name) return;
                if (count) count.hidden = room.clientHeight < 42 || room.clientWidth < 46;
                name.style.setProperty('font-size', '11px', 'important');
                for (let size = 10; size >= 8 && (name.scrollHeight > name.clientHeight || name.scrollWidth > name.clientWidth); size--) name.style.setProperty('font-size', size + 'px', 'important');
            };
            fit(); if (window.ResizeObserver) new ResizeObserver(fit).observe(room);
        });
        document.querySelectorAll('.v88-room-popover').forEach(function (el) {
            el.addEventListener('mouseenter', function () { clearTimeout(hideTimer); }); el.addEventListener('mouseleave', function () { hideTimer = setTimeout(hide, 160); });
        });
        document.addEventListener('keydown', function (e) { if (e.key === 'Escape') hide(); });
        window.addEventListener('resize', hide); document.addEventListener('scroll', function (e) { if (tooltip && !tooltip.contains(e.target)) hide(); }, true);
        const marker = document.querySelector('[data-v88-compact-pagination]'); const scope = marker && marker.parentElement;
        if (scope) {
            let scheduled = false;
            const observer = new MutationObserver(function () { if (!scheduled) { scheduled = true; requestAnimationFrame(function () { scheduled = false; observer.disconnect(); compactPagination(); observer.observe(scope, { childList: true, subtree: true, attributes: true, attributeFilter: ['class', 'aria-current'] }); }); } });
            compactPagination(); observer.observe(scope, { childList: true, subtree: true, attributes: true, attributeFilter: ['class', 'aria-current'] });
        }
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init); else init();
})();
