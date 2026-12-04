(function(){
'use strict';
var input=document.getElementById('instructions');
var attendu=document.getElementById('instructions-attendu');
if(!input||!attendu)return;
function verifier(){
 var file=input.files&&input.files[0];attendu.value=file?'1':'0';
 input.setCustomValidity(file&&file.size>20*1024*1024?'Instructions : 20 Mo maximum.':'');
}
input.addEventListener('change',verifier);verifier();
})();
