# Contrôles V105

- Analyse syntaxique de toutes les sources et tests PHP avec PHP 8.4.28.
- Services PHP réels exécutés avec doubles de framework/base : périodes valides/invalides, année bissextile, bornes ouvertes, paramètres de type date ; rang enregistré, réutilisation sur une autre réunion, égalités, cases vides, bornes 1–9999, liste d’invités incohérente, migration absente, rôles AQ/Admin et clôture, rollback d’erreur.
- PostgreSQL isolé PGlite : prérequis V101 puis migration V105 up/down/up ; contrainte de rang, classement persistant ; véritables prédicats date_prod, bornes inclusives, liste et cumuls cohérents, borne unique et comportement des dates nulles.
- Export réel PPTX/PPSX avec ZIP natif et repli ; couverture, logo requis, format invalide refusé, objet long intégral, plafond de 500 pages. Réouverture des archives, validation XML, types de contenu, relations d’images et faits de réunion vérifiés.
- Conversion LibreOffice et revue visuelle des trois pages d’un exemple et des deux premières couvertures d’un objet long : pas de chevauchement, contenu manquant ou illisible constaté sur ces pages. Le reste de l’objet long est contrôlé structurellement, pas rendu intégralement en images.
- Rendu des véritables templates Twig : champs de rang, valeurs, liens PPTX/PPSX, désactivation AQ après clôture, Admin, migration absente, valeurs de période et échappement.
- Chromium sur ce rendu : saisie du rang, affichages ordinateur/mobile ; tableau de classement ajusté à l’écran mobile sans défilement horizontal.
- Régression V104 : contrôleurs/services de notifications, inscription, historique, accès au compte rendu publié, suppression Admin avec verrouillage/commit et conservation des fichiers en cas d’échec. Régression V102/V103 : pagination, texte intégral, rôles, gel, diagnostics RH/réclamations et repli ZIP.

## Limites

Le conteneur Symfony et le DQL Doctrine n’ont pas été exécutés dans une installation complète. Les contrôleurs V105 sont contrôlés par analyse syntaxique/structure, les services par exécution locale ; les requêtes SQL par PostgreSQL isolé. Pas de déploiement LWS, pas d’envoi SMTP, pas de validation Microsoft PowerPoint, pas de logo officiel inventé : l’aperçu technique utilise un logo de test, l’application impose le logo fourni par la société.

## Recette serveur

1. Admin/AQ : enregistrer 2,1,1, vider un rang, recharger et exporter ; vérifier ordre et réutilisation dans une autre réunion. Après clôture, AQ ne peut pas écrire ; Admin oui.
2. Choisir le logo officiel, exporter PPTX/PPSX ; comparer couverture aux champs de réunion et contrôler un objet long.
3. Lots : tester date égale aux deux bornes, une seule borne, combinaison campagne/propriétaire, pagination et conservation après action ; comparer totaux aux lots réellement filtrés.
4. Dates inversées/inexistantes : erreur explicite, pas de résultat trompeur.
5. Vérifier les fonctionnalités V104 et les thèmes hors réunion/lots inchangés.
