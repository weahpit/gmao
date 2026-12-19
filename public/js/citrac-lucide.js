/* ============================================================
   CITRAC PROCESS — initialisation des icônes Lucide
   ------------------------------------------------------------
   Le bundle principal est chargé depuis jsDelivr dans le layout.
   Ce fichier :
     - expose window.CitracRenderIcons(root) pour rendre les icônes ;
     - expose window.CitracLucideReady (Promise) pour les scripts qui
       doivent attendre le chargement ;
     - bascule sur unpkg, puis sur le bundle local, puis sur le sprite
       local si les CDN sont indisponibles.
   ============================================================ */
(function (w, d) {
    'use strict';

    var script = d.currentScript;
    var localUrl = script && script.getAttribute('data-local');
    var spriteUrl = script && script.getAttribute('data-sprite');
    var finished = false;
    var resolveReady;

    w.CitracLucideReady = new Promise(function (resolve) {
        resolveReady = resolve;
    });

    function toPascal(name) {
        return name.split('-').map(function (part) {
            return part.charAt(0).toUpperCase() + part.slice(1);
        }).join('');
    }

    /** Remplace un <i data-lucide="..."> par son SVG. */
    function replaceOne(el) {
        var name = el.getAttribute('data-lucide') || '';
        if (!name) {
            return;
        }

        var node = w.lucide.icons[toPascal(name)] || w.lucide.icons[name];
        if (!node) {
            if (w.console) {
                w.console.warn('[Lucide] icône inconnue : ' + name);
            }
            return;
        }

        var size = el.getAttribute('width') || '18';
        var extraClass = el.getAttribute('class') || '';
        var svg = w.lucide.createElement(node, {
            width: String(size),
            height: String(size),
            'stroke-width': el.getAttribute('stroke-width') || '2',
            class: ('lucide lucide-' + name + (extraClass ? ' ' + extraClass : '')).trim()
        });

        if (el.id) {
            svg.setAttribute('id', el.id);
        }

        el.replaceWith(svg);
    }

    /** Remplace les <i data-lucide="..."> en SVG dans root. */
    function render(root) {
        root = root || d;

        var nodes = root.querySelectorAll('i[data-lucide]');
        if (!nodes.length) {
            return false;
        }

        if (w.lucide && typeof w.lucide.createElement === 'function' && w.lucide.icons) {
            Array.prototype.forEach.call(nodes, replaceOne);
            return true;
        }

        if (typeof w.lucideRender === 'function') {
            w.lucideRender(root);
            return true;
        }

        return false;
    }

    w.CitracRenderIcons = render;

    function finish(source) {
        if (finished) {
            return;
        }
        finished = true;
        w.CitracLucideSource = source || null;

        if (resolveReady) {
            resolveReady(!!source);
        }

        if (d.readyState === 'loading') {
            d.addEventListener('DOMContentLoaded', function () {
                render(d);
            });
        } else {
            render(d);
        }
    }

    function loadScript(url, onload, onerror) {
        var el = d.createElement('script');
        el.src = url;
        el.async = false;
        el.crossOrigin = 'anonymous';
        el.onload = onload;
        el.onerror = onerror;
        d.head.appendChild(el);
    }

    function loadLocalSprite() {
        if (!spriteUrl) {
            finish(null);
            return;
        }

        loadScript(
            spriteUrl,
            function () {
                finish(typeof w.lucideRender === 'function' ? 'local-sprite' : null);
            },
            function () {
                finish(null);
            }
        );
    }

    function loadLocalBundle() {
        if (!localUrl) {
            loadLocalSprite();
            return;
        }

        loadScript(
            localUrl,
            function () {
                if (w.lucide && typeof w.lucide.createElement === 'function' && w.lucide.icons) {
                    finish('local-bundle');
                } else {
                    loadLocalSprite();
                }
            },
            loadLocalSprite
        );
    }

    function loadFallbackCdn() {
        loadScript(
            'https://unpkg.com/lucide@1.94.0/dist/umd/lucide.min.js',
            function () {
                if (w.lucide && typeof w.lucide.createElement === 'function' && w.lucide.icons) {
                    finish('unpkg');
                } else {
                    loadLocalBundle();
                }
            },
            loadLocalBundle
        );
    }

    // Le script principal (jsDelivr) est chargé en defer juste avant
    // celui-ci : il est donc déjà exécuté au moment où on arrive ici.
    if (w.lucide && typeof w.lucide.createElement === 'function' && w.lucide.icons) {
        finish('jsdelivr');
        return;
    }

    loadFallbackCdn();
})(window, document);
