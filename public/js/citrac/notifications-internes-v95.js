'use strict';
document.addEventListener('DOMContentLoaded',function(){
 const bell=document.getElementById('citrac-bell');if(!bell)return;
 const count=document.getElementById('citrac-notif-count'),list=document.getElementById('citrac-notif-list'),status=document.getElementById('citrac-notif-status');let busy=false,writing=false;
 async function mark(url,token,button){if(writing)return;writing=true;button.disabled=true;try{const data=new FormData();data.set('_token',token);const response=await fetch(url,{method:'POST',body:data,credentials:'same-origin',headers:{Accept:'application/json'}});if(!response.ok||response.redirected)throw new Error();await response.json();await load();status.textContent='Notifications marquées comme lues.';}catch(e){status.textContent='Lecture non enregistrée. Vérifiez votre session et réessayez.';}finally{writing=false;button.disabled=false;}}
 async function load(){if(busy)return;busy=true;try{
  const response=await fetch(bell.dataset.url,{credentials:'same-origin',headers:{Accept:'application/json'}});if(!response.ok||response.redirected)throw new Error();const json=await response.json();
  count.textContent=json.non_lues>99?'99+':json.non_lues;count.hidden=!json.non_lues;bell.setAttribute('aria-label',json.non_lues+' notifications non lues');list.replaceChildren();status.textContent=json.indisponible?'Notifications indisponibles : migration V95 requise.':json.data.length?'':'Aucune notification.';
  if(json.non_lues&&json.tout_lire){const all=document.createElement('button');all.type='button';all.className='btn btn-sm btn-outline-primary m-2';all.textContent='Tout marquer comme lu';all.addEventListener('click',()=>mark(json.tout_lire,json.token_tout_lire,all));list.append(all);}
  json.data.forEach(function(n){const row=document.createElement('div');row.className='citrac-notif-row';const form=document.createElement('form');form.method='post';form.action=n.ouvrir;const token=document.createElement('input');token.type='hidden';token.name='_token';token.value=n.token;
   const open=document.createElement('button');open.type='submit';open.className='citrac-notif-item'+(!n.lu_le?' unread':'');const title=document.createElement('span');title.textContent=n.titre;const date=document.createElement('small');date.textContent=n.cree_le+' · Abidjan · '+(n.lu_le?'Lue':'Non lue');open.append(title,date);form.append(token,open);row.append(form);
   if(!n.lu_le&&n.lire){const read=document.createElement('button');read.type='button';read.className='btn btn-sm btn-outline-primary citrac-notif-read';read.textContent='Marquer comme lu';read.setAttribute('aria-label','Marquer comme lu : '+n.titre);read.addEventListener('click',()=>mark(n.lire,n.token,read));row.append(read);}list.append(row);
  });
 }catch(e){status.textContent='Notifications indisponibles : vérifier votre session.';}finally{busy=false;}}
 bell.closest('.dropdown').addEventListener('show.bs.dropdown',load);load();
});
