(function(){
'use strict';
var form=document.getElementById('lot-selection-form');if(!form)return;
form.addEventListener('submit',function(event){
 var button=event.submitter;if(!button||button.value!=='campagne')return;
 var ids=document.querySelectorAll('.lot-check-one:checked');
 var cible=document.getElementById('campagne-masse');
 var confirmation=form.querySelector('[name="confirmer_campagne"]');
 if(!ids.length||!cible.value||!confirmation.checked){event.preventDefault();window.alert('Cocher des lots, choisir la campagne cible et confirmer le changement.');return;}
 var label=cible.selectedOptions[0].textContent;
 if(!window.confirm('Mettre à jour la campagne de '+ids.length+' lot(s) vers '+label+' ? Les lots incompatibles seront ignorés avec un motif.'))event.preventDefault();
});
})();
