/* Inventaire PDR : rendu, filtres, contrôle et pagination courte. */
(function () {
    'use strict';
    const root = document.getElementById('v88-inventory');
    if (!root) return;
    const $ = function (id) { return document.getElementById(id); };
    const body = $('v88-inventory-body'), message = $('v88-inventory-message'), pages = $('v88-inventory-pages');
    const labels = { DISPONIBLE: 'Disponible', ALERTE: 'Stock faible', RUPTURE: 'En rupture', ANOMALIE: 'Quantité négative' };
    let lignes = [], page = 1, articleSelectionne = null, dateChargee = null;
    const taille = 25;
    const dateInput = $('date_inventaire');
    const today = new Date(); dateInput.value = today.getFullYear() + '-' + String(today.getMonth() + 1).padStart(2, '0') + '-' + String(today.getDate()).padStart(2, '0');

    function format(value) {
        const number = Number(value); if (!Number.isFinite(number)) return '0';
        return number.toLocaleString('fr-FR', { maximumFractionDigits: 3 });
    }
    function info(text, kind) { message.textContent = text || ''; message.className = text ? 'v88-inventory-message-' + (kind || 'info') : ''; }
    function statut(ligne) { return ligne.statut || (Number(ligne.actuel) === 0 ? 'RUPTURE' : Number(ligne.actuel) <= Number(ligne.seuil) ? 'ALERTE' : 'DISPONIBLE'); }
    function filtrer() {
        const terme = ($('v88-inventory-search').value || '').trim().toLocaleLowerCase('fr');
        const etat = $('v88-inventory-status').value;
        return lignes.filter(function (l) {
            const texte = [l.nom, l.code, l.reference].join(' ').toLocaleLowerCase('fr');
            return (!terme || texte.indexOf(terme) !== -1) && (!etat || statut(l) === etat);
        });
    }
    function kpis(liste) {
        $('v88-total').textContent = format(liste.length);
        $('v88-available').textContent = format(liste.filter(function (l) { return statut(l) === 'DISPONIBLE'; }).length);
        $('v88-alert').textContent = format(liste.filter(function (l) { return statut(l) === 'ALERTE'; }).length);
        $('v88-empty').textContent = format(liste.filter(function (l) { return statut(l) === 'RUPTURE'; }).length);
        $('v88-anomaly').textContent = format(liste.filter(function (l) { return statut(l) === 'ANOMALIE'; }).length);
    }
    function cell(text) { const td = document.createElement('td'); td.textContent = text; return td; }
    function rendre() {
        const liste = filtrer();
        kpis(liste);
        $('v88-inventory-count').textContent = liste.length + ' article(s) affiché(s)';
        const maximum = Math.max(1, Math.ceil(liste.length / taille));
        page = Math.max(1, Math.min(page, maximum));
        body.textContent = '';
        if (!liste.length) {
            const tr = document.createElement('tr'), td = cell('Aucun article ne correspond à cette recherche.'); td.colSpan = 7; tr.append(td); body.append(tr);
        }
        liste.slice((page - 1) * taille, page * taille).forEach(function (l) {
            const tr = document.createElement('tr'), etat = statut(l);
            tr.className = etat === 'ALERTE' ? 'v88-stock-alert' : etat === 'RUPTURE' ? 'v88-stock-empty' : etat === 'ANOMALIE' ? 'v88-stock-anomaly' : '';
            const nom = document.createElement('td'), titre = document.createElement('strong');
            titre.textContent = l.nom || ''; nom.append(titre);
            const sous = document.createElement('small'); sous.textContent = [l.code, l.reference].filter(Boolean).join(' · '); nom.append(sous);
            tr.append(nom, cell(format(l.entree)), cell(format(l.sortie)), cell(format(l.actuel)), cell(format(l.seuil)));
            const stat = document.createElement('td'), pill = document.createElement('span'); pill.className = 'v88-stock-pill'; pill.textContent = labels[etat] || etat;
            stat.append(pill);
            if (l.ecart !== null && l.ecart !== undefined && Number(l.ecart) !== 0) {
                const ecart = document.createElement('small'); ecart.textContent = 'Écart avec le stock enregistré : ' + format(l.ecart); stat.append(ecart);
            }
            if (Number(l.anomalies) > 0) { const anomaly = document.createElement('small'); anomaly.textContent = l.anomalies + ' mouvement(s) ignoré(s) : quantité ou type invalide.'; stat.append(anomaly); }
            if (Number(l.non_repartis) > 0) { const legacy = document.createElement('small'); legacy.textContent = l.non_repartis + ' mouvement(s) sur type non réparti(s) : plusieurs articles concernés.'; stat.append(legacy); }
            if (Number(l.anciens) > 0) { const old = document.createElement('small'); old.textContent = l.anciens + ' mouvement(s) historique(s) sans quantité physique, calculés avec l’ancienne valeur.'; stat.append(old); }
            const action = document.createElement('td'), bouton = document.createElement('button');
            bouton.type = 'button'; bouton.className = 'v88-detail-button'; bouton.textContent = 'Voir les mouvements';
            bouton.addEventListener('click', function () { ouvrirDetails(l.id); }); action.append(bouton);
            tr.append(stat, action); Array.from(tr.children).slice(1, 5).forEach(function (td) { td.className = 'v88-number'; }); body.append(tr);
        });
        rendrePagination(maximum);
    }
    function rendrePagination(maximum) {
        pages.textContent = '';
        if (maximum <= 1) return;
        const precedent = document.createElement('button'); precedent.type = 'button'; precedent.textContent = 'Précédent'; precedent.disabled = page === 1;
        precedent.addEventListener('click', function () { page = Math.max(1, page - 1); rendre(); }); pages.append(precedent);
        const numeros = window.CitracV88 && window.CitracV88.paginationNumbers ? window.CitracV88.paginationNumbers(maximum, page) : (function () { const a = []; const d = Math.max(1, page - 1), f = Math.min(maximum, page + 1); for (let p = 1; p <= maximum; p++) if (maximum <= 9 || p <= 3 || p > maximum - 3 || (p >= d && p <= f)) a.push(p); return a; })();
        let dernier = 0;
        numeros.forEach(function (numero) {
            if (dernier && numero > dernier + 1) { const gap = document.createElement('span'); gap.textContent = '…'; gap.setAttribute('aria-hidden', 'true'); pages.append(gap); }
            const bouton = document.createElement('button'); bouton.type = 'button'; bouton.textContent = numero;
            if (numero === page) bouton.setAttribute('aria-current', 'page');
            bouton.addEventListener('click', function () { page = numero; rendre(); }); pages.append(bouton); dernier = numero;
        });
        const suivant = document.createElement('button'); suivant.type = 'button'; suivant.textContent = 'Suivant'; suivant.disabled = page === maximum;
        suivant.addEventListener('click', function () { page = Math.min(maximum, page + 1); rendre(); }); pages.append(suivant);
    }
    function charger() {
        if (!dateInput.value) { info('Merci de sélectionner une date d’inventaire.', 'error'); return; }
        info(''); body.textContent = '';
        const attente = document.createElement('tr'), td = cell('Calcul de l’inventaire…'); td.colSpan = 7; attente.append(td); body.append(attente);
        const dateDemandee = dateInput.value; const donnees = new URLSearchParams(); donnees.set('date_inventaire', dateDemandee);
        fetch(root.dataset.listUrl, { method: 'POST', headers: { 'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8', 'X-Requested-With': 'XMLHttpRequest' }, body: donnees.toString(), credentials: 'same-origin' })
            .then(function (r) { return r.json(); })
            .then(function (reponse) {
                if (!reponse || reponse.code !== 'success') throw new Error(reponse && reponse.msg || 'Réponse inattendue.');
                lignes = Array.isArray(reponse.data) ? reponse.data : []; dateChargee = dateDemandee; page = 1; rendre();
                if (!lignes.length) info('Aucun article accessible dans votre périmètre PDR.', 'info');
            })
            .catch(function (erreur) { body.textContent = ''; info(erreur.message || 'Chargement impossible.', 'error'); });
    }
    function ouvrirDetails(id) {
        articleSelectionne = id; const modal = document.getElementById('modalShowDetail'); if (!modal || !window.bootstrap) return;
        $('lblDetails').textContent = 'Chargement des mouvements…'; $('v88-details-summary').textContent = '';
        const corps = $('v88-details-body'); corps.textContent = '';
        $('v88-print-form').elements.id_equipement.value = id; $('v88-print-form').elements.date_inventaire.value = dateChargee || dateInput.value; $('v88-print-form').elements.critere.value = $('critere').value;
        window.bootstrap.Modal.getOrCreateInstance(modal).show();
        const donnees = new URLSearchParams({ id_equipement: id, critere: $('critere').value, date_inventaire: dateChargee || dateInput.value });
        fetch(root.dataset.detailsUrl, { method: 'POST', headers: { 'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8', 'X-Requested-With': 'XMLHttpRequest' }, body: donnees.toString(), credentials: 'same-origin' })
            .then(function (r) { return r.json(); })
            .then(function (reponse) {
                if (!reponse || reponse.code !== 'success') throw new Error(reponse && reponse.msg || 'Réponse inattendue.');
                $('lblDetails').textContent = (reponse.equipement || 'Article') + (reponse.reference ? ' · ' + reponse.reference : '');
                $('v88-details-summary').textContent = 'Quantité à la date choisie : ' + format(reponse.qte) + (reponse.anomalies ? ' · ' + reponse.anomalies + ' mouvement(s) ignoré(s)' : '');
                (reponse.data || []).forEach(function (l) {
                    const tr = document.createElement('tr');
                    tr.append(cell(l.date_mvt || ''), cell(l.entree === '' ? '' : format(l.entree)), cell(l.sortie === '' ? '' : format(l.sortie)), cell(l.service || ''), cell(l.emplacement || ''), cell(l.bl || ''));
                    corps.append(tr);
                });
                if (!reponse.data || !reponse.data.length) { const tr = document.createElement('tr'), td = cell('Aucun mouvement sur la période sélectionnée.'); td.colSpan = 6; tr.append(td); corps.append(tr); }
            })
            .catch(function (erreur) { $('lblDetails').textContent = 'Détails indisponibles'; $('v88-details-summary').textContent = erreur.message || 'Erreur.'; });
    }
    $('btn-search').addEventListener('click', charger);
    $('v88-inventory-search').addEventListener('input', function () { page = 1; rendre(); });
    $('v88-inventory-status').addEventListener('change', function () { page = 1; rendre(); });
    $('critere').addEventListener('change', function () { const form = $('v88-print-form'); form.elements.critere.value = this.value; if (articleSelectionne) ouvrirDetails(articleSelectionne); });
    charger();
})();
