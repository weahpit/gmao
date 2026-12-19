/* CITRAC PROCESS — App JS */

/**
 * Replace an <i data-lucide="name"> placeholder with an inline SVG
 * that references the project's Lucide sprite sheet.
 */
let URL_APP = window.location.origin + '/'

function lucideReplace(el, size) {
    if (!window.lucide || typeof window.lucide.createElement !== 'function' || !window.lucide.icons) {
        return;
    }
    size = size || el.getAttribute('width') || 18;
    var name = el.getAttribute('data-lucide') || '';
    if (!name) { return; }
    var pascal = name.split('-').map(function (part) {
        return part.charAt(0).toUpperCase() + part.slice(1);
    }).join('');
    var node = window.lucide.icons[pascal] || window.lucide.icons[name];
    if (!node) { return; }
    var extraClass = el.className || '';
    var svg = window.lucide.createElement(node, {
        width: String(size),
        height: String(size),
        'stroke-width': el.getAttribute('stroke-width') || '2',
        class: 'lucide lucide-' + name + (extraClass ? ' ' + extraClass : '')
    });
    el.replaceWith(svg);
}

/**
 * Walk the entire DOM and render every <i data-lucide> into SVG.
 */
function lucideRenderAll(root) {
    root = root || document;

    if (typeof window.CitracRenderIcons === 'function') {
        window.CitracRenderIcons(root);
        return;
    }

    root.querySelectorAll('i[data-lucide]').forEach(function(el) {
        lucideReplace(el);
    });
}

function initLucideIcons() {
    lucideRenderAll(document);
}

document.addEventListener('DOMContentLoaded', () => {

    /* --- Initial Lucide icon render ---
       Le bundle CDN est chargé en defer. La promesse couvre aussi le cas
       où le CDN principal échoue et où un CDN de secours est utilisé. */
    if (window.CitracLucideReady && typeof window.CitracLucideReady.then === 'function') {
        window.CitracLucideReady.then(initLucideIcons);
    } else {
        initLucideIcons();
    }

    /* --- Références barre latérale --- */
    const sidebarToggle = document.querySelector('#sidebarToggle');
    const sidebar = document.querySelector('#sidebar');
    const mainWrapper = document.querySelector('#main-wrapper');
    const bannerToggle = document.querySelector('#bannerToggle');

    /* Mode mobile = la barre est en overlay (CSS : translateX(-100%) sauf .open) */
    const MOBILE_BREAKPOINT = 1024;
    const isMobile = () => window.innerWidth <= MOBILE_BREAKPOINT;

    /* --- Overlay mobile : toujours créé (masqué par défaut) --- */
    let overlay = document.querySelector('.sidebar-overlay');
    if (!overlay) {
        overlay = document.createElement('div');
        overlay.className = 'sidebar-overlay';
        overlay.style.cssText = 'position:fixed;inset:0;background:rgba(0,0,0,.4);z-index:99;display:none;';
        document.body.appendChild(overlay);
    }

    function openSidebarMobile() {
        sidebar.classList.add('open');
        overlay.style.display = 'block';
    }
    function closeSidebarMobile() {
        sidebar.classList.remove('open');
        overlay.style.display = 'none';
    }

    /* --- Bouton « rabattre » (sidebarToggle) --- */
    if (sidebarToggle && sidebar) {
        sidebarToggle.addEventListener('click', () => {
            if (isMobile()) {
                closeSidebarMobile();
            } else {
                sidebar.classList.add('collapsed');
                if (mainWrapper) mainWrapper.classList.add('expanded');
            }
        });
    }

    /* --- Bouton « ouvrir » (bannerToggle) --- */
    if (bannerToggle && sidebar) {
        bannerToggle.addEventListener('click', () => {
            if (isMobile()) {
                openSidebarMobile();
            } else {
                sidebar.classList.remove('collapsed');
                if (mainWrapper) mainWrapper.classList.remove('expanded');
            }
        });
    }

    /* --- Fermer en cliquant sur l'overlay --- */
    overlay.addEventListener('click', closeSidebarMobile);

    /* --- Fermer après un clic sur un lien de navigation (mobile) --- */
    if (sidebar) {
        sidebar.querySelectorAll('.sidebar-nav a[href]').forEach((lien) => {
            lien.addEventListener('click', () => { if (isMobile()) closeSidebarMobile(); });
        });
    }

    /* --- Repasser en desktop : nettoyer l'état overlay --- */
    window.addEventListener('resize', () => {
        if (!isMobile()) closeSidebarMobile();
    });

    /* --- ⌘K / Ctrl+K Search Shortcut --- */
    const searchInput = document.getElementById('search-input');
    document.addEventListener('keydown', (e) => {
        if ((e.metaKey || e.ctrlKey) && e.key === 'k') {
            e.preventDefault();
            if (searchInput) searchInput.focus();
        }
        if (e.key === 'Escape' && searchInput) {
            searchInput.blur();
        }
    });

    /* --- Auto-dismiss flash messages --- */
    document.querySelectorAll('.flash-success, .flash-error, .flash-warning, .flash-info').forEach(el => {
        setTimeout(() => {
            el.style.transition = 'opacity .4s ease';
            el.style.opacity = '0';
            setTimeout(() => el.remove(), 400);
        }, 5000);
    });

    /* --- Confirm delete / dangerous actions --- */
    document.querySelectorAll('[data-confirm]').forEach(el => {
        el.addEventListener('click', (e) => {
            const msg = el.dataset.confirm || 'Confirmer cette action ?';
            if (!confirm(msg)) e.preventDefault();
        });
    });

    /* --- Re-run Lucide sprite replacement after dynamic content --- */
    const observer = new MutationObserver(() => {
        if (document.querySelector('i[data-lucide]')) {
            initLucideIcons();
        }
    });
    observer.observe(document.body, { childList: true, subtree: true });
});
