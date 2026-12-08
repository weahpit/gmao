'use strict';
document.addEventListener('DOMContentLoaded', function () {
  document.querySelectorAll('.nt-select').forEach(function (select) {
    if (typeof Choices === 'undefined') return;
    new Choices(select, {removeItemButton:true,searchEnabled:true,shouldSort:false,
      allowHTML:false,placeholder:true,placeholderValue:'Sélectionner des utilisateurs…',
      searchPlaceholderValue:'Rechercher un nom ou un e-mail…',
      noResultsText:'Aucun utilisateur trouvé',noChoicesText:'Aucun autre utilisateur disponible',
      itemSelectText:'Ajouter',removeItemLabelText:'Retirer ce destinataire'});
  });
});
