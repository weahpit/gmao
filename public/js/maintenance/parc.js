(function () {
    'use strict';

    document.addEventListener('DOMContentLoaded', function () {
        if (window.lucide && typeof window.lucide.createIcons === 'function') {
            window.lucide.createIcons();
        }

        document.querySelectorAll('form[data-confirm]').forEach(function (formulaire) {
            formulaire.addEventListener('submit', function (event) {
                if (!window.confirm(this.dataset.confirm || 'Confirmer cette action ?')) {
                    event.preventDefault();
                }
            });
        });

        document.querySelectorAll('[data-print]').forEach(function (bouton) {
            bouton.addEventListener('click', function () { window.print(); });
        });


        // Organes repliables : masque récursivement les sous-organes.
        const organes = Array.from(document.querySelectorAll('[data-organe-id]'));
        function descendants(id, vus) {
            vus = vus || [];
            organes.forEach(function (organe) {
                if (organe.dataset.organeParent === id && vus.indexOf(organe) === -1) {
                    vus.push(organe);
                    descendants(organe.dataset.organeId, vus);
                }
            });
            return vus;
        }
        document.querySelectorAll('[data-organe-toggle]').forEach(function (bouton) {
            bouton.addEventListener('click', function () {
                const ouvert = bouton.getAttribute('aria-expanded') !== 'false';
                bouton.setAttribute('aria-expanded', ouvert ? 'false' : 'true');
                descendants(bouton.dataset.organeToggle).forEach(function (organe) {
                    organe.classList.toggle('organe-masque', ouvert);
                });
            });
        });

        const site = document.getElementById('site');
        const atelier = document.getElementById('atelier');
        if (site && atelier) {
            const filtrer = function () {
                const choix = site.value;
                let selectionValide = false;
                Array.from(atelier.options).forEach(function (option) {
                    if (!option.value) { return; }
                    const correspond = !choix || option.dataset.site === choix;
                    option.hidden = !correspond;
                    option.disabled = !correspond;
                    if (option.selected && correspond) { selectionValide = true; }
                });
                if (choix && !selectionValide) { atelier.value = ''; }
            };
            site.addEventListener('change', filtrer);
            filtrer();
        }
    });
})();
