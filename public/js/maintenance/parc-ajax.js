(function () {
    'use strict';

    function toast(message, type) {
        var ancien = document.getElementById('parcAjaxToast');
        if (ancien) { ancien.remove(); }
        var boite = document.createElement('div');
        boite.id = 'parcAjaxToast';
        boite.setAttribute('role', 'status');
        boite.setAttribute('aria-live', 'polite');
        boite.textContent = message;
        boite.style.cssText = 'position:fixed;top:18px;right:18px;z-index:2000;max-width:420px;padding:12px 16px;border-radius:11px;font:600 .84rem/1.35 system-ui,sans-serif;color:#fff;box-shadow:0 12px 30px rgba(16,42,29,.22);background:' + (type === 'danger' ? '#9e3d35' : '#2f6b4f') + ';';
        document.body.appendChild(boite);
        window.setTimeout(function () {
            if (boite.parentNode) { boite.remove(); }
        }, type === 'danger' ? 7000 : 3500);
    }

    function rafraichirFiche() {
        return fetch(window.location.href, {
            headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'text/html' },
            credentials: 'same-origin'
        }).then(function (reponse) {
            return reponse.text();
        }).then(function (html) {
            var documentParse = new DOMParser().parseFromString(html, 'text/html');
            var nouveau = documentParse.querySelector('.parc-page');
            var actuel = document.querySelector('.parc-page');
            if (!nouveau || !actuel) { return; }
            var position = window.scrollY;
            actuel.replaceWith(nouveau);
            window.scrollTo(0, position);
            if (window.ParcUI && typeof window.ParcUI.initialiser === 'function') {
                window.ParcUI.initialiser();
            }
            if (window.lucide && typeof window.lucide.createIcons === 'function') {
                window.lucide.createIcons();
            }
        });
    }

    document.addEventListener('submit', function (event) {
        var formulaire = event.target.closest('form[data-ajax]');
        if (!formulaire) { return; }

        event.preventDefault();
        if (formulaire.dataset.confirm && !window.confirm(formulaire.dataset.confirm)) { return; }

        var bouton = formulaire.querySelector('[type="submit"]');
        var libelle = bouton ? bouton.innerHTML : '';
        if (bouton) {
            bouton.disabled = true;
            bouton.innerHTML = '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>';
        }

        fetch(formulaire.action, {
            method: 'POST',
            body: new FormData(formulaire),
            headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
            credentials: 'same-origin'
        }).then(function (reponse) {
            return reponse.json().catch(function () { return null; }).then(function (data) {
                if (!reponse.ok || !data || data.ok === false) {
                    throw new Error((data && data.message) || 'Action impossible. Rechargez la page et réessayez.');
                }
                return data;
            });
        }).then(function (data) {
            toast(data.message || 'Enregistrement effectué.', 'success');
            document.querySelectorAll('.modal.show').forEach(function (modale) {
                if (window.bootstrap && window.bootstrap.Modal) {
                    window.bootstrap.Modal.getOrCreateInstance(modale).hide();
                }
            });
            if (data.redirect) {
                window.location.href = data.redirect;
                return;
            }
            return rafraichirFiche();
        }).catch(function (erreur) {
            toast(erreur.message || 'Action impossible.', 'danger');
        }).finally(function () {
            if (bouton) {
                bouton.disabled = false;
                bouton.innerHTML = libelle;
            }
            if (window.lucide && typeof window.lucide.createIcons === 'function') {
                window.lucide.createIcons();
            }
        });
    });
})();
