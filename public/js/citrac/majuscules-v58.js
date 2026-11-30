/* Majuscules des textes metier ; les UUID, dates, nombres, fichiers et jetons restent intacts. */
(() => {
    'use strict';
    const root=document.getElementById('export-form');if (!root) return;
    const eligible=el=>el instanceof HTMLElement && !el.matches('.exp-hide,[hidden],[data-no-uppercase]') && (el instanceof HTMLTextAreaElement || (el instanceof HTMLInputElement && ['text','search'].includes(el.type)));
    function normalize(el) {
        if (!eligible(el)) return;
        const start=el.selectionStart,end=el.selectionEnd;
        const before=el.value, after=before.toLocaleUpperCase('fr-FR');
        if (before===after) return;
        el.value=after;
        // Certaines lettres changent de longueur : conserver la position grace au prefixe.
        if (start!==null && end!==null) {
            try { el.setSelectionRange(before.slice(0,start).toLocaleUpperCase('fr-FR').length,before.slice(0,end).toLocaleUpperCase('fr-FR').length); } catch {}
        }
        // Maintenir les objets de saisie des TC synchronises, pas seulement leur rendu.
        el.dispatchEvent(new Event('input',{bubbles:true}));
    }
    root.addEventListener('input',event=>{if (!event.isComposing) normalize(event.target);},true);
    root.addEventListener('compositionend',event=>normalize(event.target),true);
    root.addEventListener('submit',()=>root.querySelectorAll('input,textarea').forEach(normalize),true);
    root.querySelectorAll('input,textarea').forEach(normalize);
})();
