(function () {
  'use strict';

  var filtre = document.querySelector('[data-trf-filtre]');
  if (filtre) {
    filtre.addEventListener('change', function () {
      if (filtre.form) { filtre.form.submit(); }
    });
  }

  var tout = document.getElementById('trf-tout');
  var cases = Array.prototype.slice.call(document.querySelectorAll('.trf-lot'));
  function poidsDe(caseLot) {
    return document.getElementById('poids-' + caseLot.value);
  }
  function synchroniser(caseLot) {
    var poids = poidsDe(caseLot);
    if (!poids) { return; }
    poids.disabled = !caseLot.checked;
    if (caseLot.checked && !poids.value) { poids.value = caseLot.dataset.poids; }
  }
  cases.forEach(function (caseLot) {
    synchroniser(caseLot);
    caseLot.addEventListener('change', function () { synchroniser(caseLot); });
  });
  if (tout) {
    tout.addEventListener('change', function () {
      cases.forEach(function (caseLot) {
        caseLot.checked = tout.checked;
        synchroniser(caseLot);
      });
    });
  }
})();
