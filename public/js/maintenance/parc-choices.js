(function () {
    'use strict';

    function ouvrirConteneurs(select) {
        // Choices affiche sa liste en position absolue : tout ancetre avec
        // overflow:hidden (carte, organe, panneau repliable) la decouperait.
        var parent = select.parentElement;
        while (parent && parent !== document.body) {
            if (parent.matches('.parc-card, .organe, .collapse, .parc-panel, .parc-section, .tab-pane')) {
                parent.classList.add('parc-choices-visible');
            }
            parent = parent.parentElement;
        }
    }

    function initialiser(select) {
        if (!select || select.dataset.parcChoicesReady === '1') { return; }
        if (!window.Choices) { return; }

        ouvrirConteneurs(select);

        var choices = new window.Choices(select, {
            searchEnabled: true,
            searchPlaceholderValue: 'Rechercher…',
            noResultsText: 'Aucun résultat',
            noChoicesText: 'Aucune valeur disponible',
            itemSelectText: '',
            shouldSort: false,
            allowHTML: false,
            searchResultLimit: 100,
            fuseOptions: { threshold: 0.35, ignoreLocation: true }
        });

        select.dataset.parcChoicesReady = '1';
        select.parcChoices = choices;
    }

    function initialiserTout(racine) {
        (racine || document).querySelectorAll('select[data-parc-search]').forEach(initialiser);
    }

    function rafraichir(select) {
        if (!select) { return; }
        if (select.parcChoices && typeof select.parcChoices.destroy === 'function') {
            select.parcChoices.destroy();
            delete select.parcChoices;
            delete select.dataset.parcChoicesReady;
        }
        initialiser(select);
    }

    document.addEventListener('DOMContentLoaded', function () { initialiserTout(document); });

    window.ParcChoices = {
        initialiser: initialiserTout,
        rafraichir: rafraichir
    };
})();
