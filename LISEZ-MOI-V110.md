# CITRAC PROCESS — V110 cumulative

Cette version prolonge V109 sans supprimer les fonctionnalités ni les migrations précédentes. Ce document prévaut pour les changements V110.

## Compte rendu PDF

Le CR généré utilise désormais FPDF et la présentation CITRAC des rapports de stock, sans appel ni dépendance à TCPDF pour cette fonction : en-tête société, logo, titres et pagination X/Y. Le logo public/images/CITRAC.png est prioritaire ; à défaut, le logo chargé pour la réunion est utilisé s’il est valide. Sans logo disponible, le document reste générable. L’archive cumulative ne contient pas les images historiques manquantes de la base V109 : conserver le dossier public/images de votre serveur.

Les contributions initiales, corrections AQ/Admin et additifs sont présentés séparément. Le PDF chargé manuellement reste distinct. Révisions, stockage privé, contrôle d’intégrité, publication explicite et dépublication lors d’une régénération sont conservés. Les longs textes se répartissent sur plusieurs pages. Limites : 500 pages et 15 Mo.

Les polices standards du moteur de stock utilisent Windows-1252 : accents français conservés, autres alphabets potentiellement translittérés. Ce moteur ne garantit pas la fidélité des textes en alphabet non latin. Aucune nouvelle bibliothèque PDF n’est ajoutée au livrable ; FPDF est déjà déclaré dans les dépendances du projet.

## Bureau → Mon espace → Réunions

L’entrée autonome « Réunions CITRAC » est retirée. Le groupe Bureau contient Mon espace avec :
- Réunions · Mes participations et CR : accès personnel aux participations et PDF publiés.
- Réunions · Gestion CITRAC : visible selon les habilitations existantes ; les contrôles du serveur restent inchangés.

Les anciennes routes et les liens de notification restent compatibles.

## Recherche globale étendue

18 sources : lots, ordres et produits ; réunions ; courriers ; maintenance ; dossiers d’embarquement ; déchets/refonte (entrées et sorties) ; PDR ; DA ; employés et formations ; visites et visiteurs ; palettes/sacherie ; matériel informatique ; réclamations.

La liste déroulante affiche les modules, les valeurs principales avec leurs libellés et un lien. Les descriptions font partie du lien cliquable. Navigation clavier, délai de saisie, annulation des anciennes requêtes, Échap et fermeture extérieure conservés. Présentation responsive avec groupes persistants, défilement et animations respectant la préférence de mouvement réduit.

Destinations : détails existants quand disponibles ; fiche DA privée par identifiant ; gestion du dossier d’embarquement ; consultation palettes avec ligne sélectionnée ; écran déchets/refonte filtré ; lots filtrés ; gestion PDR ; traçabilité des ordres/produits. Certains modules ont un écran collectif plutôt qu’une fiche individuelle : le lien ouvre cet écran et non un formulaire individuel inexistant. Les fiches génériques compatibles disposent aussi d’un accès au module.

Les recherches de visites résolvent nom, prénoms et société du visiteur. Identité documentaire, numéro de pièce, signatures, mots de passe, jetons, fichiers et contenu des PDF ne sont pas indexés. La recherche n’est pas un moteur OCR.

Sécurité : aucune donnée métier préchargée dans le navigateur ; SQL paramétré et catalogue fermé ; résultats privés non mis en cache ; contrôle des comptes bloqués. Portées V109 conservées pour réunions, contributions personnelles, maintenance et DA. PDR AQ limité à la famille EQUIPEMENTS DE PROTECTION INDIVIDUELLE, contrôlée en base ; droits visites via le contrôle VISITES_CONSULTER ; informatique via AccesParc ; RH par rôles directs. Les tables absentes sont ignorées et les sources en erreur signalées.

## Installation

1. Sauvegarder application et base.
2. Fusionner cette archive avec l’installation existante. Ne pas effacer .env*, vendor, public/images, documents, pièces jointes et données du serveur.
3. Conserver les dépendances déjà installées ; si FPDF est absent, réinstaller depuis le composer.lock de votre installation. Aucun besoin d’installer TCPDF pour le CR généré V110.
4. Aucune migration V110. Les migrations des versions antérieures restent nécessaires pour les modules concernés.
5. Vider le cache Symfony en production : `php bin/console cache:clear --env=prod`, puis actualiser le navigateur avec Ctrl+F5.

## Recette serveur à effectuer

- Générer un CR avec le logo de stock ; contrôler valeurs initiales/corrigées, additifs et pagination ; publier puis vérifier le téléchargement personnel ; régénérer et constater la dépublication.
- Vérifier Bureau → Mon espace pour Admin, AQ et compte simple.
- Rechercher une DA, un employé, une société de visiteur, une pièce PDR, un déchet/refonte, une palette, un OT et un matériel informatique ; cliquer la description.
- Vérifier qu’AQ ne voit que les articles EPI, qu’un compte sans droits n’a pas de résultats visites/IT/RH, et qu’une contribution d’un autre participant n’est pas indexée pour un compte simple.

Voir RAPPORT-TESTS-V110.md. Tests locaux avec données de démonstration ; aucune connexion à votre serveur Symfony/LWS, SMTP ou base de production.
