/* V94: pas de polling ni de stockage de secrets. */
'use strict';
document.addEventListener('DOMContentLoaded', function () {
  document.querySelectorAll('[data-admin-subgroup]').forEach(function (panel) {
    if (panel.querySelector('.nav-subitem.active')) {
      panel.open = true;
      var group = panel.closest('.nav-group');
      if (group) group.classList.add('open');
    }
  });
  document.querySelectorAll('.us-choices').forEach(function (select) {
    if (typeof Choices === 'undefined') return;
    new Choices(select,{removeItemButton:true,searchEnabled:true,shouldSort:false,allowHTML:false,
      placeholder:true,placeholderValue:'Sélectionner des habilitations…',searchPlaceholderValue:'Rechercher un rôle…',
      noResultsText:'Aucun rôle trouvé',noChoicesText:'Aucun autre rôle',itemSelectText:'Ajouter',removeItemLabelText:'Retirer ce rôle'});
  });
  function showUserModal() {
    if (typeof bootstrap === 'undefined') return;
    var hash = window.location.hash.slice(1);
    var target = hash === 'us-password' || hash === 'us-editor' ? document.getElementById(hash) : null;
    if (!target) target = document.querySelector('.citrac-user-modal[data-user-auto="1"]');
    if (target) bootstrap.Modal.getOrCreateInstance(target,{backdrop:'static',keyboard:false}).show();
  }
  showUserModal();
  // Hide first, then show the requested form so only one Bootstrap modal is active.
  window.addEventListener('hashchange', function () {
    var shown=document.querySelector('.citrac-user-modal.show');
    if (shown) { shown.addEventListener('hidden.bs.modal',showUserModal,{once:true}); bootstrap.Modal.getInstance(shown).hide(); }
    else showUserModal();
  });
  document.querySelectorAll('.citrac-user-modal').forEach(function (modal) {
    modal.addEventListener('hidden.bs.modal', function () {
      modal.querySelectorAll('input[type="password"]').forEach(function (input) { input.value=''; });
    });
  });
  var large=document.getElementById('citracPhotoLarge');
  var photoModal=document.getElementById('citracPhotoModal');
  if (photoModal) photoModal.addEventListener('show.bs.modal',function(event) {
    var trigger=event.relatedTarget;
    if (!trigger || !trigger.dataset.photoSrc) return;
    large.src=trigger.dataset.photoSrc;
    large.alt='Photo de '+(trigger.dataset.photoName || 'la personne sélectionnée');
    document.getElementById('citracPhotoTitle').textContent=trigger.dataset.photoName || 'Photo';
  });
  document.querySelectorAll('.citrac-photo-click').forEach(function (image) {
    image.addEventListener('keydown',function (event) {
      if (event.key==='Enter' || event.key===' ') { event.preventDefault(); image.click(); }
    });
  });
  function preview(name,source) {
    var image=document.querySelector('[data-photo-preview="'+name+'"]');
    var empty=document.querySelector('[data-photo-empty="'+name+'"]');
    if (!image) return;
    image.hidden=!source;
    if (source) image.src=source; else image.removeAttribute('src');
    if (empty) empty.hidden=!!source;
  }
  document.querySelectorAll('input[data-preview-target]').forEach(function (input) {
    var image=document.querySelector('[data-photo-preview="'+input.dataset.previewTarget+'"]');
    var saved=image ? image.getAttribute('src') : '';
    var objectUrl=null;
    input.addEventListener('change',function () {
      if (objectUrl) URL.revokeObjectURL(objectUrl);
      objectUrl=null;
      var file=input.files[0];
      if (!file) { preview(input.dataset.previewTarget,saved);return; }
      if (!['image/jpeg','image/png','image/webp'].includes(file.type)) { preview(input.dataset.previewTarget,saved);return; }
      objectUrl=URL.createObjectURL(file);preview(input.dataset.previewTarget,objectUrl);
    });
  });
  document.querySelectorAll('select[data-linked-photo]').forEach(function (select) {
    function update() {
      var option=select.selectedOptions[0];var source=option ? option.dataset.userPhoto || '' : '';
      preview(select.dataset.linkedPhoto,source);
      var upload=document.querySelector('input[data-preview-target="employee"]');
      if (select.dataset.employeeOwnPhoto==='0' && (!upload || !upload.files.length)) preview('employee',source);
    }
    select.addEventListener('change',update);update();
  });
});
