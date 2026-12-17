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
  var dossierDest = document.getElementById('trf-dest-dossier');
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
  var colonnesDestination = Array.prototype.slice.call(document.querySelectorAll('.trf-dest-col'));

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

  function ligneDe(caseLot) {
    return caseLot.closest('.trf-ligne');
  }

  function initialiserMagasins(ligne) {
    var magasin = ligne.querySelector('.trf-dest-magasin');
    if (!magasin || magasin.getAttribute('data-init') === '1') { return; }
    magasin.innerHTML = '';
    var vide = document.createElement('option');
    vide.value = '';
    vide.textContent = 'Choisir un magasin…';
    magasin.appendChild(vide);
    Object.keys(destinations).forEach(function (id) {
      var infos = destinations[id] || {};
      var option = document.createElement('option');
      option.value = id;
      option.textContent = infos.magasin || id;
      if (!infos.casiers || infos.casiers.length === 0) {
        option.textContent += ' (aucun casier libre)';
        option.disabled = true;
      }
      magasin.appendChild(option);
    });
    magasin.setAttribute('data-init', '1');
  }

  function casiersUtilises(saufLigne) {
    var utilises = {};
    cases.forEach(function (caseLot) {
      if (!caseLot.checked) { return; }
      var ligne = ligneDe(caseLot);
      if (!ligne || ligne === saufLigne) { return; }
      var casier = ligne.querySelector('.trf-dest-casier');
      if (casier && casier.value) { utilises[casier.value] = true; }
    });
    return utilises;
  }

  function remplirCasiers(ligne) {
    var magasin = ligne.querySelector('.trf-dest-magasin');
    var casier = ligne.querySelector('.trf-dest-casier');
    if (!magasin || !casier) { return; }
    var ancienne = casier.value;
    var infos = destinations[magasin.value] || null;
    casier.innerHTML = '';
    var vide = document.createElement('option');
    vide.value = '';
    vide.textContent = infos && infos.casiers && infos.casiers.length ? 'Choisir un casier…' : 'Aucun casier libre';
    casier.appendChild(vide);
    if (!infos || !infos.casiers) { casier.disabled = true; return; }
    var utilises = casiersUtilises(ligne);
    infos.casiers.forEach(function (item) {
      var option = document.createElement('option');
      option.value = item.id;
      option.textContent = utilises[item.id] ? item.nom + ' (déjà choisi)' : item.nom;
      option.disabled = !!utilises[item.id];
      casier.appendChild(option);
    });
    if (ancienne) { casier.value = ancienne; }
    casier.disabled = false;
  }

  function synchroniserLigne(caseLot) {
    var ligne = ligneDe(caseLot);
    if (!ligne) { return; }
    var poids = poidsDe(caseLot);
    var magasin = ligne.querySelector('.trf-dest-magasin');
    var casier = ligne.querySelector('.trf-dest-casier');
    var stockage = typeCourant() === 'STOCKAGE';
    if (poids) {
      poids.disabled = !caseLot.checked;
      if (caseLot.checked && !poids.value) { poids.value = caseLot.getAttribute('data-poids') || ''; }
    }
    if (magasin) {
      magasin.disabled = !caseLot.checked || !stockage;
      magasin.required = caseLot.checked && stockage;
      if (!magasin.disabled) { initialiserMagasins(ligne); }
    }
    if (casier) {
      casier.disabled = !caseLot.checked || !stockage || !magasin || !magasin.value;
      casier.required = caseLot.checked && stockage;
    }
    ligne.classList.toggle('is-selected', caseLot.checked);
  }

  function synchroniserToutesLignes() {
    cases.forEach(synchroniserLigne);
  }

  function majType() {
    var stockage = typeCourant() === 'STOCKAGE';
    if (blocStockage) { blocStockage.hidden = !stockage; }
    if (blocEmpotage) { blocEmpotage.hidden = stockage; }
    if (dossierDest) {
      dossierDest.disabled = stockage;
      dossierDest.required = !stockage;
    }
    colonnesDestination.forEach(function (colonne) { colonne.hidden = !stockage; });
    Array.prototype.forEach.call(document.querySelectorAll('.trf-type-carte'), function (carte) {
      var radio = carte.querySelector('input[type="radio"]');
      carte.classList.toggle('is-actif', !!(radio && radio.checked));
    });
    synchroniserToutesLignes();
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
    if (recapPoids) {
      recapPoids.textContent = coches.length === 0
        ? 'Choisissez au moins un lot.'
        : poids.toLocaleString('fr-FR', {maximumFractionDigits: 3}) + ' kg à transférer';
    }

    var stockage = typeCourant() === 'STOCKAGE';
    var destinationOk = true;
    var poidsOk = coches.length > 0;
    var casiers = {};
    if (stockage) {
      coches.forEach(function (caseLot) {
        var ligne = ligneDe(caseLot);
        var magasin = ligne ? ligne.querySelector('.trf-dest-magasin') : null;
        var casier = ligne ? ligne.querySelector('.trf-dest-casier') : null;
        var champ = poidsDe(caseLot);
        if (!magasin || !casier || !magasin.value || !casier.value) { destinationOk = false; }
        if (casier && casier.value) {
          if (casiers[casier.value]) { destinationOk = false; }
          casiers[casier.value] = true;
        }
        if (!champ || nombre(champ.value) <= 0) { poidsOk = false; }
      });
    } else {
      destinationOk = !!(dossierDest && !dossierDest.disabled && dossierDest.value);
      coches.forEach(function (caseLot) {
        var champ = poidsDe(caseLot);
        if (!champ || nombre(champ.value) <= 0) { poidsOk = false; }
      });
    }

    if (boutonCreer) {
      boutonCreer.disabled = !poidsOk || !destinationOk || !form.checkValidity();
    }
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
    var tousCoches = visibles.length > 0 && visibles.every(function (l) {
      var c = l.querySelector('.trf-lot');
      return c && c.checked;
    });
    visibles.forEach(function (ligne) {
      var c = ligne.querySelector('.trf-lot');
      if (c) {
        c.checked = !tousCoches;
        synchroniserLigne(c);
      }
    });
    selection();
  }

  Array.prototype.forEach.call(document.querySelectorAll('input[name="type"]'), function (radio) {
    radio.addEventListener('change', majType);
  });

  cases.forEach(function (caseLot) {
    synchroniserLigne(caseLot);
    caseLot.addEventListener('change', function () {
      synchroniserLigne(caseLot);
      selection();
    });
  });

  lignes.forEach(function (ligne) {
    var magasin = ligne.querySelector('.trf-dest-magasin');
    var casier = ligne.querySelector('.trf-dest-casier');
    if (magasin) {
      magasin.addEventListener('change', function () {
        remplirCasiers(ligne);
        synchroniserLigne(ligne.querySelector('.trf-lot'));
        selection();
      });
    }
    if (casier) {
      casier.addEventListener('change', function () {
        synchroniserLigne(ligne.querySelector('.trf-lot'));
        selection();
      });
    }
  });

  Array.prototype.forEach.call(document.querySelectorAll('.trf-poids'), function (champ) {
    champ.addEventListener('input', selection);
  });
  if (dossierDest) { dossierDest.addEventListener('change', selection); }
  if (recherche) { recherche.addEventListener('input', filtrer); }
  if (tout) { tout.addEventListener('change', cocherVisibles); }
  var boutonCocher = document.getElementById('trf-cocher-visibles');
  if (boutonCocher) { boutonCocher.addEventListener('click', cocherVisibles); }
  var boutonDecocher = document.getElementById('trf-decocher');
  if (boutonDecocher) {
    boutonDecocher.addEventListener('click', function () {
      cases.forEach(function (c) { c.checked = false; synchroniserLigne(c); });
      selection();
    });
  }
  if (form) { form.addEventListener('input', selection); }

  majType();
  filtrer();
  selection();
})();
