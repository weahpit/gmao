(function () {
    'use strict';

    function initialiser(select) {
        if (!select || select.dataset.parcChoicesReady === '1') { return; }
        if (!window.Choices) { return; }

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
