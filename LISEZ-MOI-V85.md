# CITRAC GMAO — V85

Mise à jour cumulative à fusionner avec l’installation existante, sur la base de la V84 livrée. Les fichiers V84 sont conservés ; le manifeste V85 décrit précisément les ajouts et modifications. Ce ZIP n’est pas une installation Symfony autonome : il ne contient ni dépendances Composer ni secrets.

## 1. Positionner un local après enregistrement

- Après création ou modification d’un local, l’application ouvre sa page « Positionner le local ».
- Pour un local déjà enregistré : Gestion des plans → Locaux → Positionner sur le plan.
- Glissez le rectangle bleu à la souris ou au doigt ; les autres locaux restent visibles et immobiles. La zone de plan défile horizontalement sur un petit écran.
- Cliquez sur **Enregistrer la position** pour sauvegarder. Le déplacement seul ne sauvegarde pas ; quitter la page abandonne les changements non enregistrés.
- **Rétablir la position enregistrée** annule le placement en cours.
- Au clavier, sélectionnez le rectangle : flèches = 0,1 % ; Maj + flèches = 1 %. Échap annule un glissement en cours.
- Les champs X/Y permettent aussi une saisie précise et restent utilisables sans JavaScript.
- La largeur et la hauteur sont conservées ; utilisez « Modifier le local / sa taille » pour les changer.
- Les coordonnées sont arrondies à deux décimales, bornées et revérifiées au serveur. Le rectangle ne peut pas sortir du plan. Les chevauchements entre locaux ne sont pas interdits : aucun contrôle de collision n’est ajouté.
- Les plans archivés sont consultables mais non déplaçables.
- Le POST est soumis aux droits de gestion, à une authentification complète et au contrôle CSRF. Les modifications sont transactionnelles, verrouillées et inscrites dans le journal des plans sous POSITION_LOCAL.
- Une position ou taille modifiée par une autre session est refusée : rechargez la page avant de recommencer.
- Le déplacement concerne le rectangle du référentiel uniquement : il ne change ni matériels, ni bénéficiaires, ni affectations, ni libellés de localisation, ni dessin de fond.

## 2. Couleurs des documents d’embarquement

Contrastes renforcés sur le suivi documentaire, les modèles documentaires et l’écran d’enregistrement/gestion du dossier : boutons verts francs, en-têtes lisibles, champs blancs bordés, badges d’approbation vert/ambre/rouge, retraits clairement identifiés, focus clavier visible. Les statuts APPROUVE et NON_APPROUVE disposent de styles explicites.

Les couleurs sont limitées aux pages qui chargent la nouvelle feuille. Les opérations de chargement, approbation, transmission, retrait, consultation privée et gestion des dossiers clôturés restent celles de la V84. Aucun e-mail automatique n’est ajouté.

## 3. Toutes les campagnes à l’ouverture des dossiers

- La liste des dossiers d’embarquement s’ouvre sur **Toutes les campagnes** lorsque le filtre est absent ou vide.
- Un filtre explicite valide reste respecté, y compris « Non affectée » et une campagne précise. Une valeur invalide conserve le mécanisme de repli existant.
- La recherche, les compteurs et la pagination utilisent le même filtre normalisé.
- Le choix personnel de campagne pour les nouveaux dossiers n’est pas modifié.
- Le service de campagne partagé n’est pas modifié : les autres listes, notamment les lots, conservent leur comportement antérieur.

## Installation

1. Sauvegardez la base PostgreSQL, le code et les fichiers privés de l’installation.
2. Fusionnez le contenu du ZIP avec votre application. **Ne remplacez pas intégralement public/** : conservez les bibliothèques, images et autres ressources déjà présentes. Ne supprimez ni configuration, ni secrets, ni dépendances, ni historique.
3. La V85 n’ajoute aucune migration. Si la V84 est déjà installée et migrée, aucune nouvelle modification de schéma n’est nécessaire. Sinon, appliquez d’abord la procédure V84 et ses migrations existantes, décrite dans LISEZ-MOI-V84.md.
4. Videz le cache Symfony selon votre procédure habituelle, puis rechargez le navigateur (Ctrl+F5). L’asset de pagination existant passe à la version de cache 85 et contient l’initialisation du déplacement, sans nouveau bloc de script dans les pages.
5. Vérifiez les trois parcours ci-dessus avec un compte autorisé. Contrôlez particulièrement que la position persiste après rechargement et qu’une tentative sans droits ou avec un formulaire expiré est refusée.

Les ressources de navigateur manquantes dans l’archive V84 et disponibles dans la livraison V83 ont été reprises sans écraser les ressources V84 présentes. Les autres ressources historiques absentes restent à conserver sur votre serveur, d’où l’installation par fusion.

## Préservation et vérifications

Les employés RH, les 46 locaux du référentiel, les plans et fonds privés, les photos des équipements, les affectations, l’authentification et l’isolation du portail client sont conservés. Les migrations V84 et antérieures restent identiques. Les notices et rapports V84 sont conservés comme documents historiques ; les indications V85 priment sur les anciennes mentions d’absence de glisser-déposer.

Contrôles réalisés : analyse syntaxique PHP et JavaScript, 40 rendus Twig sur données de recette, 14 cas navigateur bureau/mobile, déplacement réel à la souris et au toucher, clavier, limites, remise à zéro, consultation d’un plan archivé, filtre Toutes les campagnes et contraste calculé des textes affichés. Les pages utilisent des données de recette et ne représentent pas votre base réelle. Six tests unitaires de validation des coordonnées/formulaires sont fournis.

**Non exécutés ici :** tests PHPUnit, exécution PHP/Symfony, requêtes et transactions PostgreSQL, contrôle HTTP des droits/CSRF, sauvegarde en base, migration et déploiement. Ces points nécessitent une validation sur votre installation. Les contrôles de contraste ne constituent pas un audit complet d’accessibilité.
