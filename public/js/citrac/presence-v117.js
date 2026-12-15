(() => {
 'use strict';
 const node=document.getElementById('citrac-presence-signal');
 if(node&&node.dataset.initialise==='1')return;if(node)node.dataset.initialise='1';
 let derniereAction=Date.now(),enCours=false;
 ['pointerdown','keydown','scroll','touchstart'].forEach(ev=>document.addEventListener(ev,()=>{derniereAction=Date.now();},{passive:true}));
 async function signal(){
  if(!node||document.hidden||enCours)return;enCours=true;
  try{const data=new URLSearchParams({_token:node.dataset.token,inactivite:String(Math.max(0,Math.floor((Date.now()-derniereAction)/1000)))});await fetch(node.dataset.url,{method:'POST',body:data,credentials:'same-origin',headers:{'X-Requested-With':'XMLHttpRequest'}});}catch{}finally{enCours=false;}
 }
 if(node){signal();setInterval(signal,30000);document.addEventListener('visibilitychange',()=>{if(!document.hidden)signal();});}
 const labels={connecte:'Connectée',inactif:'Inactive',deconnecte:'Déconnectée'};
 function voyant(etat){const dot=document.createElement('span');dot.className='presence-dot '+etat;dot.setAttribute('aria-hidden','true');return dot;}
 const table=document.getElementById('presence-table'),info=document.getElementById('presence-info');let lecture=false;
 async function actualiser(){
  if(!table||document.hidden||lecture)return;lecture=true;
  try{const response=await fetch(table.dataset.url,{credentials:'same-origin',headers:{'X-Requested-With':'XMLHttpRequest'}});if(!response.ok)throw Error('Indisponible');const data=await response.json();if(!Array.isArray(data.personnes))throw Error('Réponse invalide');const body=table.tBodies[0];body.replaceChildren();const compte={connecte:0,inactif:0,deconnecte:0};
   data.personnes.forEach(p=>{const etat=Object.hasOwn(labels,p.statut)?p.statut:'deconnecte';compte[etat]++;const tr=document.createElement('tr');tr.className='presence-row-'+etat;
    const nom=document.createElement('td'),strong=document.createElement('strong'),small=document.createElement('small');strong.textContent=`${p.nom||''} ${p.prenoms||''}`;small.textContent=p.email||'';nom.append(strong,document.createElement('br'),small);tr.append(nom);
    const statut=document.createElement('td'),badge=document.createElement('span');badge.className='presence-badge '+etat;badge.append(voyant(etat),document.createTextNode(labels[etat]));statut.append(badge);tr.append(statut);
    [p.ip_publique||'Non disponible',p.pays_nom||'Non déterminé',p.sessions,p.derniere_connexion||'Jamais observée',p.derniere_activite||'—',p.dernier_signal||'—',p.derniere_deconnexion||'—'].forEach(v=>{const td=document.createElement('td');td.textContent=String(v??'');tr.append(td);});body.append(tr);
   });
   if(!data.personnes.length){const tr=document.createElement('tr'),td=document.createElement('td');td.colSpan=9;td.textContent='Aucune personne pour ces filtres.';tr.append(td);body.append(tr);}
   document.querySelectorAll('[data-compteur]').forEach(e=>{e.textContent=String(compte[e.dataset.compteur]||0);});info.textContent=`${data.personnes.length} personne(s) affichée(s) · 500 maximum · mise à jour : ${new Date().toLocaleTimeString('fr-FR')} · compteurs des résultats filtrés`;
  }catch{if(info)info.textContent='Actualisation indisponible : les dernières données affichées peuvent être anciennes.';}finally{lecture=false;}
 }
 if(table){setInterval(actualiser,30000);document.addEventListener('visibilitychange',()=>{if(!document.hidden)actualiser();});}
 let curseur=null,noticesEnCours=false;const vus=new Set();
 function toast(e){
  if(!['CONNEXION','DECONNEXION'].includes(e.action))return;
  let pile=document.getElementById('presence-toast-stack');if(!pile){pile=document.createElement('div');pile.id='presence-toast-stack';pile.className='presence-toast-stack';pile.setAttribute('aria-live','polite');pile.setAttribute('aria-relevant','additions');document.body.append(pile);}
  const etat=e.action==='CONNEXION'?'connecte':'deconnecte',card=document.createElement('div');card.className='presence-toast '+etat;card.setAttribute('role','status');card.append(voyant(etat));const message=document.createElement('div'),texte=document.createElement('p'),heure=document.createElement('small');texte.textContent=`${e.nom||'Un utilisateur'} ${etat==='connecte'?"s’est connecté(e)":"s’est déconnecté(e)"}.`;heure.textContent=(e.heure||'')+' UTC';message.append(texte,heure);card.append(message);const fermer=document.createElement('button');fermer.type='button';fermer.textContent='×';fermer.setAttribute('aria-label','Fermer la notification');fermer.addEventListener('click',()=>card.remove());card.append(fermer);pile.append(card);while(pile.children.length>4)pile.firstElementChild.remove();setTimeout(()=>card.remove(),9000);
 }
 async function notifications(){
  if(!node?.dataset.noticesUrl||document.hidden||noticesEnCours)return;noticesEnCours=true;
  try{const url=new URL(node.dataset.noticesUrl,location.href);if(curseur!==null)url.searchParams.set('depuis',String(curseur));const r=await fetch(url,{credentials:'same-origin',headers:{'X-Requested-With':'XMLHttpRequest'}});if(!r.ok)throw Error('Indisponible');const d=await r.json();if(!Array.isArray(d.evenements)||!Number.isSafeInteger(d.curseur))throw Error('Réponse invalide');
   if(curseur!==null)d.evenements.forEach(e=>{const id=String(e.id);if(!vus.has(id)){vus.add(id);toast(e);}});curseur=d.curseur;if(vus.size>300)vus.clear();
  }catch{}finally{noticesEnCours=false;}
 }
 if(node?.dataset.noticesUrl){notifications();setInterval(notifications,15000);document.addEventListener('visibilitychange',()=>{if(!document.hidden)notifications();});}
})();
