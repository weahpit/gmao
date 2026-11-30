/* CITRAC V5.9 — rendu sans CDN, données échappées par Twig et lues comme JSON. */
(() => {
 'use strict';
 const source=document.getElementById('supervision-v59');if(!source)return;
 const fmt=v=>Number(v||0).toLocaleString('fr-FR',{maximumFractionDigits:3});
 const el=(tag,text,cls)=>{const n=document.createElement(tag);if(text!==undefined)n.textContent=text;if(cls)n.className=cls;return n;};
 let data;try{data=JSON.parse(source.dataset.donnees||'{}');}catch{source.hidden=false;source.textContent='Données de supervision illisibles.';return;}
 const colors=['#8b5cf6','#dc2626','#14b8a6','#f59e0b','#3b82f6','#d946ef'];
 function erreur(host,message){host.replaceChildren(el('p',message,'sup-error'));}
 function graph(id,d,type='bar',palette=colors){
  const host=document.getElementById(id);if(!host)return;
  if(d?.erreur){erreur(host,'Données indisponibles : '+d.erreur);return;}
  try{
   if(typeof window.CitracGraphiqueNatif!=='function')throw Error('Module graphique non chargé.');
   window.CitracGraphiqueNatif(host,{chart:{type},xaxis:{categories:d?.categories||[]},series:(d?.series||[]).map(s=>({name:s.nom,data:s.donnees})),colors:palette});
  }catch(e){erreur(host,e.message);}
 }
 const objectGraph=obj=>({categories:Object.keys(obj||{}),series:[{nom:'Total',donnees:Object.values(obj||{})}]});
 function note(id,text){const n=document.getElementById(id+'-note');if(n)n.textContent=text;}
 function production(){const p=data.pilotage?.production;if(p?.erreur){graph('graphProduction',p);return;}
  const periode=document.getElementById('sup-production-periode')?.value||'jour';const poids=document.getElementById('sup-production-mesure')?.value==='poids';const d=p?.[periode]||{};
  graph('graphProduction',poids?{categories:d.categories,series:[{nom:'Poids net théorique (kg)',donnees:d.poids||[]}]}:d,'bar',['#647d70']);
  note('graphProduction',fmt(d.total)+' lots · '+fmt(d.poidsTotal)+' kg nets théoriques. '+fmt(p?.sansDate)+' lots sans date de production exclus. Les périodes courantes sont partielles.');
 }
 function tableCv(d){const host=document.getElementById('sup-cv-table');if(!host)return;if(d?.erreur){erreur(host,d.erreur);return;}
  const table=el('table',undefined,'sup-table');table.dataset.pagination='off';const head=el('thead'),row=el('tr');['CV','Accordé (kg)','Octroyé (kg)','Consommé (kg)','Restant (kg)','Dépassement (kg)','Apuration'].forEach(t=>row.append(el('th',t)));head.append(row);table.append(head);
  const body=el('tbody');(d?.lignes||[]).forEach(r=>{const tr=el('tr');[r.numero,fmt(r.accorde),fmt(r.octroye),fmt(r.utilise),fmt(r.restant),fmt(r.depasse),r.taux===null?'Sans volume accordé':fmt(r.taux)+' %'].forEach((v,i)=>{const td=el('td',v);if(i)td.className='num';if(i===5&&r.depasse>0)td.style.color='#b91c1c';tr.append(td);});body.append(tr);});table.append(body);host.replaceChildren(table);
 }
 function rh(d){const host=document.getElementById('sup-rh-kpis');if(!host)return;if(d?.erreur){erreur(host,d.erreur);return;}
  host.replaceChildren();[['effectif','Effectif actif','Employés en activité'],['contrats','Contrats en cours','Tous types'],['absents','Absents aujourd’hui','Absences validées RH ; personnes distinctes'],['aValider','Absences à valider','Soumises ou validées par le chef'],['retards','Retards du mois','Nombre de pointages avec retard'],['echeances','Contrats à échéance','Aujourd’hui et les 30 prochains jours']].forEach(([key,label,info],i)=>{const card=el('div',undefined,'kpi');card.style.setProperty('--kpi-c',colors[i]);card.append(el('div',label,'kpi-lib'),el('div',fmt(d?.[key]),'kpi-val'),el('div',info,'kpi-note'));host.append(card);});
 }
 function render(){const p=data.pilotage||{};
  graph('graphCvEvolution',p.cvEvolution,'line');note('graphCvEvolution',fmt(p.cvEvolution?.nonDates)+' kg consommés sur dossiers sans date d’embarquement, exclus de cette courbe. Répartition des consommations actuelles, pas un historique des modifications.');
  graph('graphCvApuration',p.cvApuration);note('graphCvApuration',fmt(p.cvApuration?.apures)+' CV apurés sur '+fmt(p.cvApuration?.nombre)+'. Le tableau ci-dessous inclut tous les CV.');
  graph('graphDossiersCours',p.dossiers);note('graphDossiersCours',fmt(p.dossiers?.nombre)+' dossiers non clôturés · '+fmt(p.dossiers?.retards)+' dépassent le délai documentaire de 5 jours.');
  production();tableCv(p.cvApuration);rh(p.rh);graph('graphRhServices',p.rhServices);graph('graphRhContrats',p.rhContrats);graph('graphRhMouvements',p.rhMouvements);
  const cacao=data.cacao?.lignes||[];graph('graphCacao',{categories:cacao.map(r=>r.rubrique),series:[{nom:'Stock final (kg)',donnees:cacao.map(r=>r.kg)}]},'bar',['#8a5a34']);
  graph('graphCourrier',objectGraph(data.courrier?.parStatut));graph('graphStock',objectGraph(data.stock?.parRubrique),'bar',['#8b5cf6']);graph('graphGmao',objectGraph({'Préventives':data.gmao?.preventives||0,'Correctives':data.gmao?.correctives||0}));graph('graphEmbarq',objectGraph({'Clôturés':data.embarqu?.clotures||0,'En cours':data.embarqu?.enCours||0}));
  const v=data.visitesLots;graph('graphVisitesLots',v?.erreur?v:{categories:(v?.series||[]).map(r=>r.jour),series:[{nom:'Visites',donnees:(v?.series||[]).map(r=>r.visites)},{nom:'Lots produits',donnees:(v?.series||[]).map(r=>r.lots)}]},'line');
  const map={equipements:data.gmao?.equipements,interventions:data.gmao?.interventions,entrees:data.stock?.entrees,enAttente:data.stock?.enAttente,courrier:data.courrier?.total,dossiers:data.embarqu?.dossiers};Object.entries(map).forEach(([k,v])=>{const n=document.querySelector('[data-kpi="'+k+'"]');if(n)n.textContent=fmt(v);});
  const tbody=document.getElementById('tableCacao');if(tbody){tbody.replaceChildren();cacao.forEach(r=>{const tr=el('tr');tr.append(el('td',r.rubrique),el('td',fmt(r.kg)+' kg','num'),el('td'));tbody.append(tr);});}
  const achats=document.getElementById('listeAchats');if(achats){achats.replaceChildren();Object.entries(data.achats?.parStatut||{}).forEach(([k,v])=>{const li=el('li');li.append(el('span',k,'lib'),el('span',fmt(v),'val'));achats.append(li);});}
  const maj=document.getElementById('sup-maj');if(maj)maj.textContent='Mis à jour '+(data.genere||'');
 }
 let pending=false;
 async function refresh(){if(pending)return;pending=true;const btn=document.getElementById('sup-actualiser');try{const url=new URL(source.dataset.url,location.href);if(url.origin!==location.origin)throw Error('Adresse de rafraîchissement non autorisée.');const r=await fetch(url,{credentials:'same-origin',headers:{'X-Requested-With':'fetch'}});if(!r.ok)throw Error(r.status===403?'Session PIN expirée : reconnectez-vous.':'Rafraîchissement impossible (HTTP '+r.status+').');const json=await r.json();if(json.code!=='success'||!json.data)throw Error('Réponse de supervision invalide.');data=json.data;render();}catch(e){const maj=document.getElementById('sup-maj');if(maj)maj.textContent=e.message+' Les dernières données affichées sont conservées.';}finally{pending=false;if(btn)btn.removeAttribute('aria-busy');}}
 ['sup-production-periode','sup-production-mesure'].forEach(id=>document.getElementById(id)?.addEventListener('change',production));document.getElementById('sup-actualiser')?.addEventListener('click',e=>{e.preventDefault();e.currentTarget.setAttribute('aria-busy','true');refresh();});
 function horloge(){const n=document.getElementById('sup-horloge');if(n)n.textContent=new Date().toLocaleTimeString('fr-FR');}
 render();horloge();setInterval(horloge,1000);setInterval(refresh,60000);
})();
