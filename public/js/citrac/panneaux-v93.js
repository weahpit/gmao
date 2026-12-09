'use strict';
document.addEventListener('DOMContentLoaded', function () {
  document.querySelectorAll('[data-panel-group]').forEach(function (group) {
    var panels = group.querySelectorAll('details[data-fold-panel]');
    var controls = group.querySelector('[data-panel-controls]');
    if (controls) {
      controls.hidden = false;
      controls.addEventListener('click', function (event) {
        var button = event.target.closest('button[data-panels]');
        if (!button) return;
        panels.forEach(function (panel) { panel.open = button.dataset.panels === 'open'; });
      });
    }
    // Invalid fields must be visible, including after "Tout rabattre".
    group.addEventListener('invalid', function (event) {
      var panel = event.target.closest('details[data-fold-panel]');
      if (panel) panel.open = true;
    }, true);
    group.addEventListener('submit', function () {
      panels.forEach(function (panel) { panel.open = true; });
    }, true);
  });
  function revealHash() {
    var id = window.location.hash.slice(1);
    if (!id) return;
    var target = document.getElementById(id);
    if (!target) return;
    if (target.matches('details[data-fold-panel]')) target.open = true;
    var parent = target.closest('details[data-fold-panel]');
    if (parent) parent.open = true;
    target.scrollIntoView({block:'start'});
  }
  revealHash();
  window.addEventListener('hashchange', revealHash);
});
