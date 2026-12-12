# CITRAC PROCESS — V97

Mise à jour cumulative sur V96. Fusionner le contenu avec votre installation existante : l’archive ne remplace pas votre environnement Symfony, vos dépendances, vos données ni vos secrets SMTP.

## Récapitulatif d’apurement sur les tableaux de bord

Deux nouveaux gadgets, visibles et actifs par défaut en l’absence de préférence enregistrée :
- Logistique : « Récapitulatif d’apurement des CV » (`lg_apurement_v97`).
- Direction, commun aux comptes DG et Admin : même récapitulatif (`dg_apurement_v97`).

Le tableau réutilise un fragment Twig partagé avec la page **État des formules et apurement des CV** : déblocage, exécution, formule, tonnage, solde progressif de l’exécution, OT et solde progressif du déblocage. Les totaux par déblocage, les exécutions sans formule et les déblocages sans exécution sont conservés. Les lignes d’un même groupe ne sont pas séparées par la pagination automatique. Défilement horizontal disponible sur petit écran. Un lien ouvre la page complète et ses exports PDF/Excel.

Le libellé « Consommation CV Exécution » conserve volontairement le sens du modèle validé : **solde restant après la ligne**, pas consommation de la ligne. Dans le graphique, la barre d’exécution représente, elle, la consommation réellement imputée.

## Graphiques regroupés

Les gadgets existants `lg_cv_volume` et `dg_cv_v5` gardent leurs identifiants et leurs préférences. Chaque groupe rassemble une barre **solde du déblocage** et une barre **consommation par exécution**, avec le numéro du déblocage sous le groupe. Les cases non pertinentes sont nulles, et non des barres artificielles à zéro. Les consommations nulles restent identifiables dans les valeurs détaillées du rendu autonome.

Source unique : `ApurementCvs`. Les consommations de formules et les OT historiques sans formule sont pris en compte selon les règles existantes, sans double comptage. Les calculs restent en grammes puis sont convertis en kg. Un volume simplement octroyé n’est pas consommé. Les soldes négatifs ne sont pas masqués.

Exemple vérifié : déblocage 100 000 kg ; consommations 30 000 kg et 5 000 kg ; solde 65 000 kg. Ajouter 1 234,500 kg à la première exécution augmente sa consommation de 1 234,500 kg et diminue le solde du déblocage du même montant.

Affichage de 8 déblocages sur le graphique Logistique et 12 sur Direction, par numéro croissant ; toutes leurs exécutions sont incluses. Le tableau affiche tous les déblocages. Le total du graphique indique le volume accordé des seuls déblocages affichés.

## Thème motif

Une feuille dédiée, chargée en fin d’en-tête, applique le motif de points plus contrastés sur le corps, le conteneur principal, la zone de contenu et le menu latéral. Les principaux conteneurs extérieurs sont transparents ; les cartes et tableaux gardent un fond clair lisible. Les autres thèmes et le sélecteur existant sont conservés. Les ressources corrigées portent un marqueur de version V97.

## Déploiement

1. Sauvegarder l’installation et la base.
2. Fusionner l’archive avec les fichiers existants, sans supprimer les ressources absentes de cette archive. Conserver `.env*`, la configuration serveur, les secrets SMTP et les dépendances installées.
3. Vider le cache Symfony de production avec la procédure habituelle. Si nécessaire, réinitialiser OPcache ou redémarrer PHP selon les possibilités de l’hébergeur.
4. Recharger le navigateur sans cache (Ctrl+F5).
5. Vérifier le nouveau gadget sur les tableaux Logistique et Direction avec les comptes autorisés. Un gadget peut être masqué ou désactivé via la personnalisation existante.
6. Comparer un déblocage entre le tableau, le graphique et la page Apurement CV ; tester une consommation sur votre environnement de recette.

Aucune nouvelle migration ni nouvelle tâche cron V97. Les correctifs V96, le transport LWS et les mécanismes de notifications/rapport DG V95 sont conservés. Le tableau de supervision à accès PIN distinct n’est pas modifié par cette version ; l’ajout DG/Admin vise le tableau de bord métier « Direction ».

## Contrôles et limites

Réussis : analyse syntaxique de 542 fichiers PHP avec PHP 8.3 WebAssembly ; tests des vraies méthodes de calcul/projection et des options graphiques ; cas vide, sans exécution, sans formule, consommation nulle, soldes négatifs et limite par groupe ; présence des gadgets Direction/Logistique ; rendu du fragment Twig partagé et ses valeurs/totaux ; JavaScript ; vérifications navigateur du motif sur les surfaces réelles, rowspans, groupes SVG, défilement mobile et absence d’erreur JavaScript ; inspection visuelle de l’aperçu ; vérification des fichiers conservés et de l’intégrité du ZIP.

Non exécutés : démarrage du conteneur Symfony, requêtes PostgreSQL sur votre base, envoi/réception SMTP, rendu ApexCharts dans votre environnement et tests de déploiement. Le test navigateur utilise le rendu SVG autonome et des données fictives produites par les méthodes PHP réelles. Les options ApexCharts sont testées structurellement, sans exécution de la bibliothèque. Ces tests ne remplacent pas la recette sur votre installation.
