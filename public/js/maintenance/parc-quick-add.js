(function () {
    'use strict';

    var TYPES = {
        marques: 'marque',
        categories: 'categorie',
        natures: 'nature',
        constructeurs: 'constructeur',
        types_documents: 'type_document',
        typologies: 'typologie',
        etats: 'etat',
        criticites: 'criticite'
    };

    document.addEventListener('DOMContentLoaded', function () {
        var modalEl = document.getElementById('parcQuickModal');
        var champ = document.getElementById('parcQuickLibelle');
        var erreur = document.getElementById('parcQuickErreur');
        var bouton = document.getElementById('parcQuickEnregistrer');
        if (!modalEl || !champ || !bouton) { return; }

        var cible = null;
        var type = null;
        var modal = window.bootstrap ? window.bootstrap.Modal.getOrCreateInstance(modalEl) : null;

        function afficherErreur(message) {
            if (erreur) { erreur.textContent = message || ''; }
            champ.classList.toggle('is-invalid', !!message);
        }

        // Délégation : les boutons sont remplacés lors du rafraîchissement AJAX
        // de la fiche machine, sans perdre leur comportement.
        document.addEventListener('click', function (event) {
            var declencheur = event.target.closest('[data-quick-add]');
            if (!declencheur) { return; }
            type = TYPES[declencheur.dataset.quickAdd] || null;
            cible = document.getElementById(declencheur.dataset.target || '');
            if (!type || !cible) { return; }
            afficherErreur('');
            champ.value = '';
            if (modal) { modal.show(); }
            window.setTimeout(function () { champ.focus(); }, 250);
        });

        function ajouter() {
            var libelle = champ.value.trim();
            if (!libelle) {
                afficherErreur('Saisissez un libellé.');
                champ.focus();
                return;
            }
            bouton.disabled = true;
            var url = modalEl.dataset.urlTemplate.replace('TYPE', encodeURIComponent(type));
            var donnees = new FormData();
            donnees.append('libelle', libelle);
            donnees.append('_token', modalEl.dataset.token || '');

            fetch(url, {
                method: 'POST',
                body: donnees,
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
                credentials: 'same-origin'
            }).then(function (reponse) {
                return reponse.json().catch(function () { return {}; }).then(function (data) {
                    if (!reponse.ok) { throw new Error(data.message || 'Ajout impossible.'); }
                    return data;
                });
            }).then(function (data) {
                var existante = null;
                Array.from(cible.options).forEach(function (option) {
                    if (option.value === String(data.id)) { existante = option; }
                });
                if (!existante) {
                    existante = new Option(data.libelle, data.id, true, true);
                    cible.add(existante);
                }
                cible.value = String(data.id);
                if (window.ParcChoices) { window.ParcChoices.rafraichir(cible); }
                cible.dispatchEvent(new Event('change', { bubbles: true }));
                if (modal) { modal.hide(); }
            }).catch(function (e) {
                afficherErreur(e.message || 'Ajout impossible.');
            }).finally(function () {
                bouton.disabled = false;
            });
        }

        bouton.addEventListener('click', ajouter);
        champ.addEventListener('keydown', function (event) {
            if (event.key === 'Enter') {
                event.preventDefault();
                ajouter();
            }
        });
    });
})();
