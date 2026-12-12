/*!
 * Pagination automatique des tableaux - CITRAC PROCESS
 * ------------------------------------------------------------------
 * Tous les tableaux de contenu de l'application recoivent une pagination
 * (10 / 25 / 50 / Tout) sans modifier les gabarits page par page.
 *
 * Pour exclure un tableau :
 *   - attribut  data-pagination="off"
 *   - classe    no-pagination
 *   - conteneur parent avec la classe no-pagination
 *
 * Pour garder une ligne toujours visible (total, message vide...) :
 *   - attribut  data-pagination-fixed sur le <tr>
 *
 * Utilisation dans une autre page (apres un filtre AJAX par exemple) :
 *   window.CitracTablePagination.refreshAll();
 *   window.CitracTablePagination.refresh(monTableau);
 */
(function () {
    'use strict';

    var TAILLES = [10, 25, 50];
    var TAILLE_DEFAUT = 10;
    var compteurInstance = 0;

    function estTableauEligible(table) {
        if (!table || table.tagName !== 'TABLE') {
            return false;
        }
        if (table.getAttribute('data-pagination') === 'off' || table.classList.contains('no-pagination')) {
            return false;
        }
        if (table.closest('.no-pagination, .dataTables_wrapper')) {
            return false;
        }
        if (table.classList.contains('dataTable') || table.id === 'example') {
            return false;
        }

        var tbody = premierTbody(table);
        if (!tbody) {
            return false;
        }

        var lignes = lignesDeDonnees(tbody);
        if (lignes.length === 0) {
            return false;
        }

        // Tableau « vide » : une seule ligne de message sur toute la largeur.
        if (lignes.length === 1) {
            var cellules = lignes[0].cells;
            if (cellules.length === 1 && (cellules[0].colSpan || 1) > 1) {
                return false;
            }
        }

        return true;
    }

    function premierTbody(table) {
        for (var i = 0; i < table.tBodies.length; i++) {
            if (table.tBodies[i].rows.length > 0) {
                return table.tBodies[i];
            }
        }

        return table.tBodies[0] || null;
    }

    function lignesDeDonnees(tbody) {
        var lignes = [];
        for (var i = 0; i < tbody.rows.length; i++) {
            var ligne = tbody.rows[i];
            // Une ligne masquee par un filtre de la page (recherche, statut...)
            // n'entre pas dans le decompte de la pagination.
            if (ligne.hidden && ligne.getAttribute('data-pagination-hidden') !== '1') {
                continue;
            }
            lignes.push(ligne);
        }

        return lignes;
    }

    function formater(nombre) {
        return String(nombre).replace(/\B(?=(\d{3})+(?!\d))/g, ' ');
    }

    function creerBouton(libelle, titre, desactive, action) {
        var bouton = document.createElement('button');
        bouton.type = 'button';
        bouton.className = 'table-pagination__bouton';
        bouton.textContent = libelle;
        bouton.setAttribute('aria-label', titre);
        bouton.title = titre;
        bouton.disabled = !!desactive;
        if (action) {
            bouton.addEventListener('click', action);
        }

        return bouton;
    }

    function construire(table, etat) {
        var nav = document.createElement('nav');
        nav.className = 'table-pagination no-print';
        nav.setAttribute('aria-label', 'Pagination du tableau');

        var resume = document.createElement('span');
        resume.className = 'table-pagination__resume';


        var pages = document.createElement('span');
        pages.className = 'table-pagination__pages';
        nav.appendChild(pages);

        var taille = document.createElement('label');
        taille.className = 'table-pagination__taille';
        taille.appendChild(document.createTextNode('Lignes par page '));

        var select = document.createElement('select');
        select.className = 'form-select form-select-sm';
        select.setAttribute('aria-label', 'Nombre de lignes par page');
        TAILLES.forEach(function (valeur) {
            var option = document.createElement('option');
            option.value = String(valeur);
            option.textContent = String(valeur);
            select.appendChild(option);
        });
        var optionTout = document.createElement('option');
        optionTout.value = 'all';
        optionTout.textContent = 'Tout';
        select.appendChild(optionTout);

        select.addEventListener('change', function () {
            etat.taille = select.value === 'all' ? 'all' : parseInt(select.value, 10);
            etat.page = 1;
            etat.afficher();
        });

        taille.appendChild(select);


        etat.noeuds = { nav: nav, resume: resume, pages: pages, select: select };

        return nav;
    }

    function rendre(table, etat) {
        var lignes = etat.lignes;
        var total = lignes.length;
        var taille = etat.taille === 'all' ? total : etat.taille;
        var nbPages = taille > 0 ? Math.max(1, Math.ceil(total / taille)) : 1;

        if (etat.page > nbPages) {
            etat.page = nbPages;
        }
        if (etat.page < 1) {
            etat.page = 1;
        }

        var debut = (etat.page - 1) * taille;
        var fin = etat.taille === 'all' ? total : Math.min(debut + taille, total);

        lignes.forEach(function (ligne, index) {
            var visible = etat.taille === 'all' || (index >= debut && index < fin);
            if (ligne.hasAttribute('data-pagination-fixed')) {
                visible = true;
            }
            ligne.hidden = !visible;
            if (visible) {
                ligne.removeAttribute('data-pagination-hidden');
            } else {
                ligne.setAttribute('data-pagination-hidden', '1');
            }
        });

        etat.noeuds.select.value = etat.taille === 'all' ? 'all' : String(etat.taille);

        var resume = total === 0
            ? 'Aucune ligne'
            : (etat.taille === 'all'
                ? formater(total) + ' ligne' + (total > 1 ? 's' : '')
                : formater(debut + 1) + ' \u2013 ' + formater(fin) + ' sur ' + formater(total));
        etat.noeuds.resume.textContent = resume;

        var pages = etat.noeuds.pages;
        pages.innerHTML = '';

        if (etat.taille === 'all' || nbPages <= 1) {
            return;
        }

        pages.appendChild(creerBouton('Précédent', 'Page précédente', etat.page === 1, function () {
            etat.page -= 1;
            etat.afficher();
        }));

        numerosPages(etat.page, nbPages).forEach(function (valeur) {
            if (valeur === '...') {
                var points = document.createElement('span');
                points.className = 'table-pagination__points';
                points.textContent = '\u2026';
                pages.appendChild(points);

                return;
            }

            var bouton = creerBouton(String(valeur), 'Page ' + valeur, false, function () {
                etat.page = valeur;
                etat.afficher();
            });
            if (valeur === etat.page) {
                bouton.classList.add('is-active');
                bouton.setAttribute('aria-current', 'page');
            }
            pages.appendChild(bouton);
        });

        pages.appendChild(creerBouton('Suivant', 'Page suivante', etat.page === nbPages, function () {
            etat.page += 1;
            etat.afficher();
        }));
    }

    function numerosPages(courante, total) {
        var resultat = [], dernier = 0;
        for (var p = 1; p <= total; p++) {
            if (total <= 10 || p <= 5 || p > total - 3 || Math.abs(p - courante) <= 1) {
                if (p > dernier + 1) resultat.push('...');
                resultat.push(p); dernier = p;
            }
        }
        return resultat;
    }

    function appliquer(table) {
        if (!estTableauEligible(table)) {
            return;
        }

        var tbody = premierTbody(table);
        var etat = table.__citracPagination;

        if (!etat) {
            compteurInstance += 1;
            etat = {
                id: compteurInstance,
                taille: TAILLE_DEFAUT,
                page: 1,
                noeuds: null,
                afficher: null
            };
            table.__citracPagination = etat;
        }

        etat.lignes = lignesDeDonnees(tbody);

        if (!etat.noeuds) {
            var nav = construire(table, etat);
            var ancre = table.closest('.table-responsive, .dc-table-wrap, .it-scroll, .gm-table-wrap, .exp-scroll') || table;
            if (ancre.parentNode) {
                ancre.parentNode.insertBefore(nav, ancre.nextSibling);
            }
            etat.noeuds = etat.noeuds || {};
            etat.noeuds.nav = nav;
        }

        etat.afficher = function () {
            rendre(table, etat);
        };

        etat.afficher();
        observer(table, tbody);
    }

    function observer(table, tbody) {
        if (table.__citracObservateur || !window.MutationObserver) {
            return;
        }

        var minuteur = null;
        var observateur = new MutationObserver(function () {
            if (minuteur) {
                clearTimeout(minuteur);
            }
            minuteur = setTimeout(function () {
                var etat = table.__citracPagination;
                if (!etat) {
                    return;
                }
                etat.lignes = lignesDeDonnees(tbody);
                if (typeof etat.afficher === 'function') {
                    etat.afficher();
                }
            }, 120);
        });

        observateur.observe(tbody, { childList: true, subtree: false });
        table.__citracObservateur = observateur;
    }

    function refresh(table) {
        if (!table) {
            return;
        }
        appliquer(table);
    }

    function refreshAll(racine) {
        var conteneur = racine || document;
        var tableaux = conteneur.querySelectorAll('table');
        for (var i = 0; i < tableaux.length; i++) {
            appliquer(tableaux[i]);
        }
    }

    function demarrer() {
        refreshAll(document);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', demarrer);
    } else {
        demarrer();
    }

    // Les pages qui remplissent un tableau apres un appel AJAX peuvent
    // relancer la pagination sans recharger l'ecran.
    window.CitracTablePagination = {
        refresh: refresh,
        refreshAll: refreshAll
    };
})();
/* V113 — position et redimensionnement, sauvegarde POST native. */
(function () {
 'use strict';
 function init() {
  document.querySelectorAll('[data-it-position-editor]').forEach(function (editor) {
   if(editor.dataset.positionReady)return;
   editor.dataset.positionReady='1';
   const canvas=editor.querySelector('[data-position-canvas]'),room=editor.querySelector('[data-position-room]'),form=editor.querySelector('[data-position-form]');
   if(!canvas||!room||!form||room.disabled)return;
   const fields=['x','y','largeur','hauteur'].map(name=>form.elements.namedItem(name)),status=editor.querySelector('[data-position-status]'),handle=editor.querySelector('[data-position-resize]');
   if(fields.some(f=>!f)||!handle||!status)return;
   const initial=fields.map(f=>Math.round(Number(f.value)*100));let point=initial.slice(),drag=null;
   const clamp=(n,min,max)=>Math.min(max,Math.max(min,Math.round(n)));
   function apply(values,resize) {
    let [x,y,w,h]=values;
    if(resize){x=point[0];y=point[1];w=clamp(w,1,10000-x);h=clamp(h,1,10000-y);}
    else {w=clamp(w,1,10000);h=clamp(h,1,10000);x=clamp(x,0,10000-w);y=clamp(y,0,10000-h);}
    point=[x,y,w,h];fields.forEach((f,i)=>f.value=(point[i]/100).toFixed(2));
    fields[0].max=((10000-w)/100).toFixed(2);fields[1].max=((10000-h)/100).toFixed(2);
    ['left','top','width','height'].forEach((prop,i)=>room.style[prop]=(point[i]/100)+'%');
    const pending=point.some((v,i)=>v!==initial[i]);status.classList.toggle('is-pending',pending);
    status.textContent=(pending?'Rectangle à enregistrer':'Rectangle enregistré')+' : X '+fields[0].value+' % · Y '+fields[1].value+' % · taille '+fields[2].value+' % × '+fields[3].value+' %.';
   }
   room.addEventListener('pointerdown',function(e){
    if(e.button!==0||!e.isPrimary||drag)return;
    const bounds=canvas.getBoundingClientRect();if(!bounds.width||!bounds.height)return;
    const resize=!!e.target.closest('[data-position-resize]');(resize?handle:room).focus({preventScroll:true});
    drag={id:e.pointerId,cx:e.clientX,cy:e.clientY,position:point.slice(),width:bounds.width,height:bounds.height,resize:resize};
    room.setPointerCapture(e.pointerId);room.classList.add(resize?'is-resizing':'is-dragging');e.preventDefault();
   });
   room.addEventListener('pointermove',function(e){
    if(!drag||drag.id!==e.pointerId)return;const d=drag.position.slice(),dx=(e.clientX-drag.cx)/drag.width*10000,dy=(e.clientY-drag.cy)/drag.height*10000;
    if(drag.resize){d[2]+=dx;d[3]+=dy;}else{d[0]+=dx;d[1]+=dy;}apply(d,drag.resize);e.preventDefault();
   });
   function finish(e,cancel){if(!drag||drag.id!==e.pointerId)return;const old=drag;drag=null;if(cancel)apply(old.position,false);room.classList.remove('is-dragging','is-resizing');if(room.hasPointerCapture(e.pointerId))room.releasePointerCapture(e.pointerId);}
   room.addEventListener('pointerup',e=>finish(e,false));room.addEventListener('pointercancel',e=>finish(e,true));room.addEventListener('lostpointercapture',e=>finish(e,false));
   room.addEventListener('keydown',function(e){
    if(e.key==='Escape'&&drag){finish({pointerId:drag.id},true);e.preventDefault();return;}
    const directions={ArrowLeft:[-1,0],ArrowRight:[1,0],ArrowUp:[0,-1],ArrowDown:[0,1]},d=directions[e.key];if(!d||e.ctrlKey||e.altKey||e.metaKey)return;
    const step=e.shiftKey?100:10,resize=e.target===handle,v=point.slice(),start=resize?2:0;v[start]+=d[0]*step;v[start+1]+=d[1]*step;apply(v,resize);e.preventDefault();
   });
   fields.slice(0,2).forEach(input=>input.addEventListener('input',()=>{if(fields.slice(0,2).every(f=>f.value!==''&&Number.isFinite(Number(f.value))))apply(fields.map(f=>Number(f.value)*100),false);}));
   editor.querySelector('[data-position-reset]').addEventListener('click',()=>{if(drag)finish({pointerId:drag.id},true);apply(initial,false);});
   form.addEventListener('submit',function(e){if(drag){e.preventDefault();status.textContent='Terminez le geste avant d’enregistrer.';return;}if(point.every((v,i)=>v===initial[i])){e.preventDefault();status.textContent='Rectangle inchangé : déplacez ou redimensionnez le local avant d’enregistrer.';}});
   apply(initial,false);
  });
 }
 if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',init);else init();
})();
