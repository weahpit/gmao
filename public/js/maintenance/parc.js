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
