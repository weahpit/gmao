(function () {
    'use strict';

    function initialiser() {
        if (window.lucide && typeof window.lucide.createIcons === 'function') {
            window.lucide.createIcons();
        }

        var site = document.getElementById('site');
        var atelier = document.getElementById('atelier');
        if (site && atelier && !site.dataset.parcFiltre) {
            site.dataset.parcFiltre = '1';
            var filtrer = function () {
                var choix = site.value;
                var selectionValide = false;
                Array.from(atelier.options).forEach(function (option) {
                    if (!option.value) { return; }
                    var correspond = !choix || option.dataset.site === choix;
                    option.hidden = !correspond;
                    option.disabled = !correspond;
                    if (option.selected && correspond) { selectionValide = true; }
                });
                if (choix && !selectionValide) { atelier.value = ''; }
            };
            site.addEventListener('change', filtrer);
            filtrer();
        }
    }

    // Confirmation des formulaires classiques. Les formulaires AJAX gèrent
    // eux-mêmes leur confirmation pour éviter une double boîte de dialogue.
    document.addEventListener('submit', function (event) {
        var formulaire = event.target.closest('form[data-confirm]:not([data-ajax])');
        if (!formulaire) { return; }
        if (!window.confirm(formulaire.dataset.confirm || 'Confirmer cette action ?')) {
            event.preventDefault();
        }
    });

    document.addEventListener('click', function (event) {
        var impression = event.target.closest('[data-print]');
        if (impression) { window.print(); return; }

        var bouton = event.target.closest('[data-organe-toggle]');
        if (!bouton) { return; }

        var organes = Array.from(document.querySelectorAll('[data-organe-id]'));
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

        var ouvert = bouton.getAttribute('aria-expanded') !== 'false';
        bouton.setAttribute('aria-expanded', ouvert ? 'false' : 'true');
        descendants(bouton.dataset.organeToggle).forEach(function (organe) {
            organe.classList.toggle('organe-masque', ouvert);
        });
    });

    document.addEventListener('DOMContentLoaded', initialiser);
    window.ParcUI = { initialiser: initialiser };
})();
