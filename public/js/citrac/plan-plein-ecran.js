/* V98 — Plan CITRAC : affichage plein écran (API Fullscreen, repli CSS si indisponible, ex. iPhone). */
(function () {
    'use strict';
    function init() {
        document.querySelectorAll('[data-plan-fs]').forEach(function (bouton) {
            var cible = document.getElementById(bouton.getAttribute('data-plan-fs'));
            if (!cible) return;
            var libelle = bouton.querySelector('[data-plan-fs-label]') || bouton;
            var pseudo = false;
            function natif() { return document.fullscreenElement || document.webkitFullscreenElement || null; }
            function actif() { return pseudo || natif() === cible; }
            function maj() {
                var on = actif();
                bouton.setAttribute('aria-pressed', on ? 'true' : 'false');
                libelle.textContent = on ? '✕ Quitter le plein écran' : '⛶ Plein écran';
                window.dispatchEvent(new Event('resize'));
            }
            function quitterPseudo() { pseudo = false; cible.classList.remove('is-pseudo-fs'); document.body.classList.remove('it-plan-pseudo-fs'); }
            function entrer() {
                var demande = cible.requestFullscreen || cible.webkitRequestFullscreen;
                if (demande) {
                    var p; try { p = demande.call(cible); } catch (e) { p = Promise.reject(e); }
                    if (p && p.catch) p.catch(function () { pseudo = true; cible.classList.add('is-pseudo-fs'); document.body.classList.add('it-plan-pseudo-fs'); maj(); });
                } else { pseudo = true; cible.classList.add('is-pseudo-fs'); document.body.classList.add('it-plan-pseudo-fs'); }
                maj();
            }
            function sortir() {
                if (pseudo) quitterPseudo();
                if (natif()) { try { var exit = document.exitFullscreen || document.webkitExitFullscreen; if (exit) { var result = exit.call(document); if (result && result.catch) result.catch(maj); } } catch (e) { maj(); } }
                maj();
            }
            bouton.addEventListener('click', function () { if (actif()) sortir(); else entrer(); });
            document.addEventListener('fullscreenchange', maj);
            document.addEventListener('webkitfullscreenchange', maj);
            document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && pseudo) sortir(); });
            // En plein écran, un clic sur un local affiche ses détails au lieu de recharger la page (ce qui quitterait le plein écran).
            cible.addEventListener('click', function (e) {
                var local = e.target.closest && e.target.closest('.v88-room');
                if (local && actif()) { e.preventDefault(); local.focus(); }
            });
        });
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init); else init();
})();
