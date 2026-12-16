/* V122 — Magasinage des lots : déplacement / redimensionnement des casiers,
   déplacement des lots entre casiers, aperçu au survol, plein écran, impression. */
(function () {
    'use strict';

    var MIN = 300; /* 3 % du plan, en centièmes de pour cent */

    function nombre(valeur, defaut) {
        var n = Number(valeur);
        return Number.isFinite(n) ? n : defaut;
    }

    function clamp(n, min, max) {
        return Math.min(max, Math.max(min, Math.round(n)));
    }

    function initPlan(root) {
        var canvas = root.querySelector('[data-mgz-canvas]');
        var editable = root.getAttribute('data-editable') === '1';
        var token = root.getAttribute('data-token') || '';
        var positionUrl = root.getAttribute('data-position-url') || '';
        var deplacerUrl = root.getAttribute('data-deplacer-url') || '';
        var statut = document.getElementById('mgz-status');
        var casiers = Array.prototype.slice.call(root.querySelectorAll('[data-mgz-casier]'));

        function message(texte, erreur) {
            if (!statut) { return; }
            statut.textContent = texte;
            statut.classList.toggle('is-erreur', !!erreur);
        }

        function majChamps(casier, x, y, l, h) {
            if (!casier.classList.contains('is-selection')) { return; }
            var form = root.querySelector('form[action$="/casier/' + casier.getAttribute('data-casier-id') + '"]');
            if (!form) { return; }
            var champs = { x: x / 100, y: y / 100, largeur: l / 100, hauteur: h / 100 };
            Object.keys(champs).forEach(function (nom) {
                var champ = form.elements.namedItem(nom);
                if (champ) { champ.value = champs[nom].toFixed(2); }
            });
        }

        function appliquer(casier, valeurs) {
            var l = clamp(valeurs.largeur, MIN, 10000);
            var h = clamp(valeurs.hauteur, MIN, 10000);
            var x = clamp(valeurs.x, 0, 10000 - l);
            var y = clamp(valeurs.y, 0, 10000 - h);
            casier.style.left = (x / 100) + '%';
            casier.style.top = (y / 100) + '%';
            casier.style.width = (l / 100) + '%';
            casier.style.height = (h / 100) + '%';
            majChamps(casier, x, y, l, h);
            return { x: x, y: y, largeur: l, hauteur: h };
        }

        function enregistrer(casier, rectangle) {
            if (!positionUrl) { return; }
            var url = positionUrl.replace('__ID__', encodeURIComponent(casier.getAttribute('data-casier-id')));
            fetch(url, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                },
                body: JSON.stringify({
                    _token: token,
                    x: rectangle.x,
                    y: rectangle.y,
                    largeur: rectangle.largeur,
                    hauteur: rectangle.hauteur
                })
            }).then(function (reponse) {
                return reponse.json().catch(function () { return { ok: false, message: 'Réponse illisible du serveur.' }; })
                    .then(function (data) { return { ok: reponse.ok && data.ok, data: data }; });
            }).then(function (resultat) {
                if (resultat.ok) {
                    message('Position du casier ' + casier.getAttribute('data-casier-nom') + ' enregistrée.', false);
                } else {
                    message((resultat.data && resultat.data.message) || 'Position non enregistrée.', true);
                }
            }).catch(function () {
                message('Position non enregistrée : vérifiez la connexion puis réessayez.', true);
            });
        }

        casiers.forEach(function (casier) {
            if (!editable) { return; }
            var depart = null;

            casier.addEventListener('pointerdown', function (e) {
                if (e.button !== 0 || !e.isPrimary) { return; }
                if (e.target.closest('.mgz-casier-edit') || e.target.closest('.mgz-lot-poignee')) { return; }
                var rect = canvas.getBoundingClientRect();
                if (!rect.width || !rect.height) { return; }
                var redimension = !!e.target.closest('[data-mgz-resize]');
                depart = {
                    id: e.pointerId,
                    cx: e.clientX,
                    cy: e.clientY,
                    initial: {
                        x: nombre(casier.style.left.replace('%', ''), 0) * 100,
                        y: nombre(casier.style.top.replace('%', ''), 0) * 100,
                        largeur: nombre(casier.style.width.replace('%', ''), 0) * 100,
                        hauteur: nombre(casier.style.height.replace('%', ''), 0) * 100
                    },
                    largeurCanvas: rect.width,
                    hauteurCanvas: rect.height,
                    redimension: redimension,
                    bouge: false
                };
                try { casier.setPointerCapture(e.pointerId); } catch (err) { /* ignore */ }
                casier.classList.add(redimension ? 'is-resizing' : 'is-dragging');
                e.preventDefault();
            });

            casier.addEventListener('pointermove', function (e) {
                if (!depart || depart.id !== e.pointerId) { return; }
                var dx = (e.clientX - depart.cx) / depart.largeurCanvas * 10000;
                var dy = (e.clientY - depart.cy) / depart.hauteurCanvas * 10000;
                if (Math.abs(dx) > 6 || Math.abs(dy) > 6) { depart.bouge = true; }
                var valeurs = Object.assign({}, depart.initial);
                if (depart.redimension) {
                    valeurs.largeur += dx;
                    valeurs.hauteur += dy;
                } else {
                    valeurs.x += dx;
                    valeurs.y += dy;
                }
                depart.courant = appliquer(casier, valeurs);
                e.preventDefault();
            });

            function finir(e, annuler) {
                if (!depart || depart.id !== e.pointerId) { return; }
                var geste = depart;
                depart = null;
                casier.classList.remove('is-dragging', 'is-resizing');
                try { if (casier.hasPointerCapture(e.pointerId)) { casier.releasePointerCapture(e.pointerId); } } catch (err) { /* ignore */ }
                if (annuler) {
                    appliquer(casier, geste.initial);
                    return;
                }
                if (!geste.bouge) { return; }
                var rectangle = geste.courant || geste.initial;
                enregistrer(casier, rectangle);
            }

            casier.addEventListener('pointerup', function (e) { finir(e, false); });
            casier.addEventListener('pointercancel', function (e) { finir(e, true); });
            casier.addEventListener('lostpointercapture', function (e) { finir(e, false); });

            casier.addEventListener('keydown', function (e) {
                var directions = { ArrowLeft: [-1, 0], ArrowRight: [1, 0], ArrowUp: [0, -1], ArrowDown: [0, 1] };
                var d = directions[e.key];
                if (!d || e.ctrlKey || e.altKey || e.metaKey) { return; }
                var redimension = e.target === casier.querySelector('[data-mgz-resize]');
                var pas = e.shiftKey ? 200 : 50;
                var initial = {
                    x: nombre(casier.style.left.replace('%', ''), 0) * 100,
                    y: nombre(casier.style.top.replace('%', ''), 0) * 100,
                    largeur: nombre(casier.style.width.replace('%', ''), 0) * 100,
                    hauteur: nombre(casier.style.height.replace('%', ''), 0) * 100
                };
                if (redimension || e.target === casier) {
                    if (redimension) {
                        initial.largeur += d[0] * pas;
                        initial.hauteur += d[1] * pas;
                    } else {
                        initial.x += d[0] * pas;
                        initial.y += d[1] * pas;
                    }
                    var rectangle = appliquer(casier, initial);
                    enregistrer(casier, rectangle);
                    e.preventDefault();
                }
            });
        });

        /* Plein écran */
        Array.prototype.forEach.call(root.querySelectorAll('[data-mgz-fs]'), function (bouton) {
            var cible = document.getElementById(bouton.getAttribute('data-mgz-fs'));
            if (!cible) { return; }
            var libelle = bouton.querySelector('[data-mgz-fs-label]') || bouton;
            var pseudo = false;

            function natif() { return document.fullscreenElement || document.webkitFullscreenElement || null; }
            function actif() { return pseudo || natif() === cible; }
            function maj() {
                var on = actif();
                bouton.setAttribute('aria-pressed', on ? 'true' : 'false');
                libelle.textContent = on ? '✕ Quitter le plein écran' : '⛶ Plein écran';
            }
            function sortirPseudo() {
                pseudo = false;
                cible.classList.remove('is-pseudo-fs');
                document.body.classList.remove('mgz-pseudo-fs');
            }
            function entrer() {
                var demande = cible.requestFullscreen || cible.webkitRequestFullscreen;
                if (demande) {
                    var promesse;
                    try { promesse = demande.call(cible); } catch (err) { promesse = Promise.reject(err); }
                    if (promesse && promesse.catch) {
                        promesse.catch(function () {
                            pseudo = true;
                            cible.classList.add('is-pseudo-fs');
                            document.body.classList.add('mgz-pseudo-fs');
                            maj();
                        });
                    }
                } else {
                    pseudo = true;
                    cible.classList.add('is-pseudo-fs');
                    document.body.classList.add('mgz-pseudo-fs');
                }
                maj();
            }
            function sortir() {
                if (pseudo) { sortirPseudo(); }
                if (natif()) {
                    try {
                        var quitter = document.exitFullscreen || document.webkitExitFullscreen;
                        if (quitter) { var resultat = quitter.call(document); if (resultat && resultat.catch) { resultat.catch(maj); } }
                    } catch (err) { /* ignore */ }
                }
                maj();
            }
            bouton.addEventListener('click', function () { if (actif()) { sortir(); } else { entrer(); } });
            document.addEventListener('fullscreenchange', maj);
            document.addEventListener('webkitfullscreenchange', maj);
            document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && pseudo) { sortir(); } });
        });

        /* Aperçu du lot au survol / focus */
        var bulle = document.getElementById('mgz-tooltip');
        var cache = new Map();
        var minuteries = new WeakMap();

        function remplirBulle(lot) {
            if (!bulle) { return; }
            var titre = bulle.querySelector('[data-mgz-tt-titre]');
            var liste = bulle.querySelector('[data-mgz-tt-detail]');
            var histo = bulle.querySelector('[data-mgz-tt-historique]');
            titre.textContent = 'Lot ' + (lot.numero || '');
            liste.innerHTML = '';
            var lignes = [
                ['Produit', lot.produit],
                ['Qualité', lot.qualite],
                ['Propriétaire', lot.proprietaire],
                ['Magasin', lot.magasin],
                ['Casier', lot.casier],
                ['Poids disponible', (Number(lot.poids) || 0).toLocaleString('fr-FR') + ' kg'],
                ['Poids théorique', lot.poidsTheorique ? (Number(lot.poidsTheorique)).toLocaleString('fr-FR') + ' kg' : null],
                ['Sacs', (lot.sacs !== null && lot.sacs !== undefined) ? String(lot.sacs) : null],
                ['Date de production', lot.dateProduction],
                ['Placé le', lot.placeLe]
            ];
            lignes.forEach(function (paire) {
                if (paire[1] === null || paire[1] === undefined || paire[1] === '') { return; }
                var dt = document.createElement('dt');
                dt.textContent = paire[0];
                var dd = document.createElement('dd');
                dd.textContent = paire[1];
                liste.appendChild(dt);
                liste.appendChild(dd);
            });
            histo.innerHTML = '';
            if (!lot.historique || !lot.historique.length) {
                var vide = document.createElement('li');
                vide.textContent = 'Aucun mouvement enregistré.';
                histo.appendChild(vide);
            } else {
                lot.historique.forEach(function (evenement) {
                    var li = document.createElement('li');
                    var heure = document.createElement('time');
                    heure.textContent = evenement.date + ' — ';
                    li.appendChild(heure);
                    li.appendChild(document.createTextNode(evenement.texte));
                    histo.appendChild(li);
                });
            }
        }

        function positionnerBulle(x, y) {
            if (!bulle) { return; }
            var marge = 14;
            var largeur = bulle.offsetWidth || 310;
            var hauteur = bulle.offsetHeight || 200;
            var gauche = Math.min(window.innerWidth - largeur - 8, Math.max(8, x + marge));
            var haut = y + marge;
            if (haut + hauteur > window.innerHeight - 8) {
                haut = Math.max(8, y - hauteur - marge);
            }
            bulle.style.left = gauche + 'px';
            bulle.style.top = haut + 'px';
        }

        function montrer(casier, x, y) {
            var url = casier.getAttribute('data-detail-url');
            if (!bulle || !url) { return; }
            var attente = cache.get(url);
            bulle.hidden = false;
            positionnerBulle(x, y);
            if (!attente) {
                attente = fetch(url, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
                    .then(function (r) { return r.json(); })
                    .then(function (data) { if (!data.ok) { throw new Error(data.message || 'indisponible'); } return data.lot; });
                cache.set(url, attente);
            }
            attente.then(function (lot) {
                remplirBulle(lot);
                positionnerBulle(x, y);
            }).catch(function () {
                cache.delete(url);
                if (bulle.querySelector('[data-mgz-tt-titre]')) {
                    bulle.querySelector('[data-mgz-tt-titre]').textContent = 'Détail indisponible';
                }
            });
        }

        function cacher() {
            if (bulle) { bulle.hidden = true; }
        }

        casiers.forEach(function (casier) {
            if (!casier.getAttribute('data-detail-url')) { return; }
            casier.addEventListener('pointerenter', function (e) { montrer(casier, e.clientX, e.clientY); });
            casier.addEventListener('pointermove', function (e) {
                if (bulle && !bulle.hidden) { positionnerBulle(e.clientX, e.clientY); }
            });
            casier.addEventListener('pointerleave', cacher);
            casier.addEventListener('focus', function () {
                var rect = casier.getBoundingClientRect();
                montrer(casier, rect.left + 12, rect.top + 12);
            });
            casier.addEventListener('blur', cacher);
            casier.addEventListener('keydown', function (e) { if (e.key === 'Escape') { cacher(); } });
        });

        /* Glisser-déposer d'un lot vers un casier libre */
        var source = null;
        Array.prototype.forEach.call(root.querySelectorAll('.mgz-lot-poignee[draggable="true"]'), function (poignee) {
            poignee.addEventListener('dragstart', function (e) {
                var casier = poignee.closest('[data-mgz-casier]');
                if (!casier) { return; }
                source = casier.getAttribute('data-casier-id');
                if (e.dataTransfer) {
                    e.dataTransfer.setData('text/plain', source);
                    e.dataTransfer.effectAllowed = 'move';
                }
                casier.classList.add('is-dragging');
            });
            poignee.addEventListener('dragend', function () {
                source = null;
                casiers.forEach(function (c) { c.classList.remove('is-dragging', 'is-cible'); });
            });
        });

        casiers.forEach(function (casier) {
            if (!editable) { return; }
            casier.addEventListener('dragover', function (e) {
                if (!source || source === casier.getAttribute('data-casier-id') || casier.getAttribute('data-lot-id')) { return; }
                e.preventDefault();
                if (e.dataTransfer) { e.dataTransfer.dropEffect = 'move'; }
                casier.classList.add('is-cible');
            });
            casier.addEventListener('dragleave', function () { casier.classList.remove('is-cible'); });
            casier.addEventListener('drop', function (e) {
                casier.classList.remove('is-cible');
                if (!source || !deplacerUrl) { return; }
                e.preventDefault();
                var cible = casier.getAttribute('data-casier-id');
                if (!cible || cible === source) { return; }
                var url = deplacerUrl.replace('__ID__', encodeURIComponent(source));
                var corps = new URLSearchParams();
                corps.set('vers', cible);
                corps.set('_token', token);
                fetch(url, {
                    method: 'POST',
                    headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json', 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: corps.toString()
                }).then(function (r) { return r.json().catch(function () { return { ok: false, message: 'Réponse illisible.' }; }); })
                    .then(function (data) {
                        if (data.ok) {
                            message(data.message || 'Lot déplacé.', false);
                            window.setTimeout(function () { window.location.reload(); }, 250);
                        } else {
                            message(data.message || 'Déplacement non enregistré.', true);
                        }
                    }).catch(function () {
                        message('Déplacement non enregistré : vérifiez la connexion.', true);
                    });
            });
        });
    }

    function init() {
        var root = document.getElementById('mgz-app');
        if (root) { initPlan(root); }

        Array.prototype.forEach.call(document.querySelectorAll('[data-mgz-print]'), function (bouton) {
            bouton.addEventListener('click', function () { window.print(); });
        });

        Array.prototype.forEach.call(document.querySelectorAll('form[data-mgz-confirm]'), function (form) {
            form.addEventListener('submit', function (e) {
                var texte = form.getAttribute('data-mgz-confirm') || 'Confirmer cette action ?';
                if (!window.confirm(texte)) { e.preventDefault(); }
            });
        });
    }

    if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', init); } else { init(); }
})();
