/* Nombre d'emballages d'un lot = poids net du lot / poids net unitaire. */
(() => {
    'use strict';
    function brancher() {
        const produit = document.getElementById('produit');
        const net = document.getElementById('pn_th');
        const nombre = document.getElementById('nb_sacs');
        if (!produit || !net || !nombre || net.readOnly) return;
        const aide = document.createElement('span');
        aide.className = 'help';
        nombre.parentElement.append(aide);
        function calculer() {
            const option = produit.selectedOptions[0];
            const poidsReference = Number(option?.dataset.pn);
            const nombreReference = Number(option?.dataset.sacs);
            const poidsSac = poidsReference > 0 && nombreReference > 0 ? poidsReference / nombreReference : 0;
            const poidsLot = Number(net.value);
            if (!(poidsSac > 0)) {
                aide.textContent = 'Renseignez le poids net et le nombre d’emballages de référence du produit pour activer le calcul.';
                return;
            }
            aide.textContent = poidsSac.toLocaleString('fr-FR', { maximumFractionDigits: 4 }) + ' kg nets par emballage — calcul : poids net du lot / poids net unitaire.';
            if (poidsLot > 0) {
                nombre.value = String(Math.round(poidsLot / poidsSac));
                nombre.dataset.auto = '1';
                nombre.dispatchEvent(new Event('change', { bubbles: true }));
            }
        }
        net.addEventListener('input', calculer);
        produit.addEventListener('change', calculer);
        // Ne pas ecraser un comptage physique existant a la simple ouverture.
        if (nombre.value === '') calculer();
    }
    if (document.readyState !== 'complete') document.addEventListener('DOMContentLoaded', brancher);
    else brancher();
})();
