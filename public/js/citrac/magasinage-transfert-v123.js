(function () {
  'use strict';

  var source = document.querySelector('[data-trf-filtre]');
  if (source) {
    source.addEventListener('change', function () {
      if (source.form) { source.form.submit(); }
    });
  }

  var form = document.getElementById('trf-fiche');
  if (!form) { return; }

  var destinations = {};
  try { destinations = JSON.parse(form.getAttribute('data-destinations') || '{}'); } catch (e) { destinations = {}; }

  var blocStockage = document.getElementById('trf-dest-stockage');
  var blocEmpotage = document.getElementById('trf-dest-empotage');
  var magasinDest = document.getElementById('trf-dest-magasin');
  var casierDest = document.getElementById('trf-dest-casier');
  var dossierDest = document.getElementById('trf-dest-dossier');
  var noteDest = document.getElementById('trf-dest-note');
  var recherche = document.getElementById('trf-recherche');
  var compteur = document.getElementById('trf-compteur');
  var aucun = document.getElementById('trf-aucun-resultat');
  var tout = document.getElementById('trf-tout');
  var lignes = Array.prototype.slice.call(document.querySelectorAll('.trf-ligne'));
  var cases = Array.prototype.slice.call(document.querySelectorAll('.trf-lot'));
  var selectionPill = document.getElementById('trf-selection');
  var recapLots = document.getElementById('trf-recap-lots');
  var recapPoids = document.getElementById('trf-recap-poids');
  var boutonCreer = document.getElementById('trf-creer');

  function typeCourant() {
    var choix = document.querySelector('input[name="type"]:checked');
    return choix ? choix.value : 'STOCKAGE';
  }

  function normaliser(texte) {
    return (texte || '').toString().toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '');
  }

  function nombre(valeur) {
    var n = parseFloat((valeur || '').toString().replace(',', '.'));
    return isNaN(n) ? 0 : n;
  }

  function poidsDe(caseLot) {
    return document.getElementById('poids-' + caseLot.value);
  }

  function synchroniserPoids(caseLot) {
    var poids = poidsDe(caseLot);
    if (!poids) { return; }
    poids.disabled = !caseLot.checked;
    if (caseLot.checked && !poids.value) { poids.value = caseLot.getAttribute('data-poids') || ''; }
  }

  function initialiserDestinations() {
    if (!magasinDest) { return; }
    var sourceId = (document.getElementById('trf-magasin-source') || {}).value || '';
    var premier = '';
    Object.keys(destinations).forEach(function (id) {
      var infos = destinations[id] || {};
      var option = document.createElement('option');
      option.value = id;
      option.textContent = infos.magasin || id;
      var vide = !infos.casiers || infos.casiers.length === 0;
      if (vide) { option.textContent += ' (aucun casier libre)'; option.disabled = true; }
      else if (!premier) { premier = id; }
      magasinDest.appendChild(option);
    });
    if (sourceId && destinations[sourceId] && destinations[sourceId].casiers && destinations[sourceId].casiers.length) {
      magasinDest.value = sourceId;
    } else if (premier) {
      magasinDest.value = premier;
    }
    remplirCasiers();
  }

  function remplirCasiers() {
    if (!casierDest) { return; }
    var infos = destinations[magasinDest.value] || null;
    casierDest.innerHTML = '';
    var placeholder = document.createElement('option');
    placeholder.value = '';
    placeholder.textContent = 'Choisir un casier libre…';
    casierDest.appendChild(placeholder);
    if (!infos || !infos.casiers || infos.casiers.length === 0) {
      casierDest.disabled = true;
      if (noteDest) { noteDest.textContent = 'Aucun casier libre dans ce magasin. Choisissez un autre magasin ou libérez un casier.'; }
      return;
    }
    infos.casiers.forEach(function (casier) {
      var option = document.createElement('option');
      option.value = casier.id;
      option.textContent = casier.nom;
      casierDest.appendChild(option);
    });
    casierDest.disabled = typeCourant() !== 'STOCKAGE';
    if (noteDest) { noteDest.textContent = infos.casiers.length + ' casier(s) libre(s) dans ' + infos.magasin + '.'; }
  }

  function majType() {
    var stockage = typeCourant() === 'STOCKAGE';
    if (blocStockage) { blocStockage.hidden = !stockage; }
    if (blocEmpotage) { blocEmpotage.hidden = stockage; }
    if (casierDest) { casierDest.disabled = !stockage; }
    if (dossierDest) { dossierDest.disabled = stockage; }
    Array.prototype.forEach.call(document.querySelectorAll('.trf-type-carte'), function (carte) {
      var radio = carte.querySelector('input[type="radio"]');
      carte.classList.toggle('is-actif', !!(radio && radio.checked));
    });
    if (stockage) {
      var coches = cases.filter(function (c) { return c.checked; });
      coches.slice(1).forEach(function (c) { c.checked = false; synchroniserPoids(c); });
    }
    selection();
  }

  function filtrer() {
    var requete = normaliser(recherche ? recherche.value.trim() : '');
    var visibles = 0;
    lignes.forEach(function (ligne) {
      var texte = normaliser(ligne.getAttribute('data-search') || ligne.textContent);
      var ok = requete === '' || texte.indexOf(requete) !== -1;
      ligne.hidden = !ok;
      if (ok) { visibles += 1; }
    });
    if (compteur) { compteur.textContent = visibles + ' lot(s) affiché(s)'; }
    if (aucun) { aucun.hidden = visibles > 0 || lignes.length === 0; }
    if (tout) {
      var visiblesCases = lignes.filter(function (l) { return !l.hidden; }).map(function (l) { return l.querySelector('.trf-lot'); });
      tout.checked = visiblesCases.length > 0 && visiblesCases.every(function (c) { return c && c.checked; });
    }
  }

  function selection() {
    var coches = cases.filter(function (c) { return c.checked; });
    var poids = coches.reduce(function (total, c) {
      var champ = poidsDe(c);
      return total + (champ ? nombre(champ.value) : 0);
    }, 0);
    if (selectionPill) { selectionPill.textContent = coches.length + ' sélectionné' + (coches.length > 1 ? 's' : ''); }
    if (recapLots) { recapLots.textContent = coches.length === 0 ? 'Aucun lot sélectionné' : coches.length + ' lot(s) sélectionné(s)'; }
    if (recapPoids) { recapPoids.textContent = coches.length === 0 ? 'Choisissez au moins un lot.' : poids.toLocaleString('fr-FR', {maximumFractionDigits: 3}) + ' kg à transférer'; }
    var destinationOk;
    if (typeCourant() === 'STOCKAGE') {
      destinationOk = !!(casierDest && !casierDest.disabled && casierDest.value);
    } else {
      destinationOk = !!(dossierDest && !dossierDest.disabled && dossierDest.value);
    }
    if (boutonCreer) { boutonCreer.disabled = coches.length === 0 || !destinationOk || !form.checkValidity(); }
    Array.prototype.forEach.call(document.querySelectorAll('.trf-ligne'), function (ligne) {
      var c = ligne.querySelector('.trf-lot');
      ligne.classList.toggle('is-selected', !!(c && c.checked));
    });
    if (tout) {
      var visibles = lignes.filter(function (l) { return !l.hidden; });
      tout.checked = visibles.length > 0 && visibles.every(function (l) {
        var c = l.querySelector('.trf-lot');
        return c && c.checked;
      });
    }
  }

  function cocherVisibles() {
    var visibles = lignes.filter(function (l) { return !l.hidden; });
    var stockage = typeCourant() === 'STOCKAGE';
    var tousCoches = visibles.length > 0 && visibles.every(function (l) {
      var c = l.querySelector('.trf-lot');
      return c && c.checked;
    });
    if (stockage) {
      cases.forEach(function (c) { c.checked = false; synchroniserPoids(c); });
      if (visibles.length) {
        var premier = visibles[0].querySelector('.trf-lot');
        if (premier) { premier.checked = true; synchroniserPoids(premier); }
      }
    } else {
      visibles.forEach(function (l) {
        var c = l.querySelector('.trf-lot');
        if (c) { c.checked = !tousCoches; synchroniserPoids(c); }
      });
    }
    selection();
  }

  if (magasinDest) {
    magasinDest.addEventListener('change', function () { remplirCasiers(); selection(); });
  }
  if (casierDest) { casierDest.addEventListener('change', selection); }
  if (dossierDest) { dossierDest.addEventListener('change', selection); }
  Array.prototype.forEach.call(document.querySelectorAll('input[name="type"]'), function (radio) {
    radio.addEventListener('change', majType);
  });
  cases.forEach(function (caseLot) {
    synchroniserPoids(caseLot);
    caseLot.addEventListener('change', function () {
      if (caseLot.checked && typeCourant() === 'STOCKAGE') {
        cases.forEach(function (autre) {
          if (autre !== caseLot && autre.checked) { autre.checked = false; synchroniserPoids(autre); }
        });
      }
      selection();
    });
  });
  Array.prototype.forEach.call(document.querySelectorAll('.trf-poids'), function (champ) {
    champ.addEventListener('input', selection);
  });
  if (recherche) { recherche.addEventListener('input', filtrer); }
  if (tout) { tout.addEventListener('change', cocherVisibles); }
  var boutonCocher = document.getElementById('trf-cocher-visibles');
  if (boutonCocher) { boutonCocher.addEventListener('click', cocherVisibles); }
  var boutonDecocher = document.getElementById('trf-decocher');
  if (boutonDecocher) {
    boutonDecocher.addEventListener('click', function () {
      cases.forEach(function (c) { c.checked = false; synchroniserPoids(c); });
      selection();
    });
  }
  if (form) { form.addEventListener('input', selection); }

  initialiserDestinations();
  majType();
  filtrer();
  selection();
})();
