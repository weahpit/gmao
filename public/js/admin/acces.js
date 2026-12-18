(function () {
    'use strict';

    const normaliser = (valeur) => (valeur || '')
        .toString()
        .toLowerCase()
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '');

    document.addEventListener('DOMContentLoaded', function () {
        if (window.lucide && typeof window.lucide.createIcons === 'function') {
            window.lucide.createIcons();
        }

        const tableau = document.getElementById('tableDroits');
        const form = document.getElementById('formDroits');
        const recherche = document.getElementById('accesRecherche');
        const compteur = document.getElementById('compteurDroits');

        const majCompteur = function () {
            if (!form || !compteur) { return; }
            const total = form.querySelectorAll('input[type="checkbox"][data-droit]:checked').length;
            compteur.textContent = total + ' droit' + (total > 1 ? 's' : '') + ' coché' + (total > 1 ? 's' : '');
        };

        if (tableau && recherche) {
            recherche.addEventListener('input', function () {
                const terme = normaliser(this.value).trim();
                tableau.querySelectorAll('tbody tr[data-search]').forEach(function (ligne) {
                    ligne.classList.toggle('masque', terme !== '' && normaliser(ligne.dataset.search).indexOf(terme) === -1);
                });
            });
        }

        if (form) {
            form.addEventListener('change', function (event) {
                const cible = event.target;
                if (cible.matches('input[type="checkbox"][data-droit]')) {
                    // Une écriture, suppression, impression ou export implique la consultation.
                    if (cible.checked && cible.dataset.droit !== 'consulter') {
                        const consultation = cible.closest('tr')?.querySelector('input[data-droit="consulter"]');
                        if (consultation) { consultation.checked = true; }
                    }
                    // Retirer la consultation enlève les droits opérationnels de la ligne.
                    if (!cible.checked && cible.dataset.droit === 'consulter') {
                        cible.closest('tr')?.querySelectorAll('input[data-droit]:not([data-droit="consulter"])').forEach(function (autre) {
                            autre.checked = false;
                        });
                    }
                    majCompteur();
                }
            });

            form.querySelectorAll('[data-action]').forEach(function (bouton) {
                bouton.addEventListener('click', function () {
                    const action = this.dataset.action;
                    form.querySelectorAll('input[data-droit="consulter"]').forEach(function (coche) {
                        if (action === 'tout-consulter') {
                            coche.checked = true;
                        } else if (action === 'tout-vider') {
                            const ligne = coche.closest('tr');
                            ligne?.querySelectorAll('input[data-droit]').forEach(function (autre) { autre.checked = false; });
                        }
                    });
                    majCompteur();
                });
            });

            majCompteur();
        }

        document.querySelectorAll('form[data-confirm]').forEach(function (formulaire) {
            formulaire.addEventListener('submit', function (event) {
                if (!window.confirm(this.dataset.confirm || 'Confirmer cette action ?')) {
                    event.preventDefault();
                }
            });
        });
    });
})();
