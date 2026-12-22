# CitracGmao — Livraison V144

Cette archive contient uniquement les fichiers modifiés ou ajoutés. Fusionnez-la à la racine de l'installation existante, **sans supprimer ni remplacer globalement** les dossiers `public/` et `templates/`.

## Contenu de la livraison

1. **Ajout de groupe** — correction de l'erreur `DateTimeImmutable` lors de l'enregistrement (`Groupe::setCraetedAt`).
2. **Droits Parc machines par rôle** — DG en consultation ; coordonnateur d'usine et méthode en ajout/modification ; technicien en ajout ; administrateur en gestion complète, suppression comprise.
3. **Interventions GMAO sur machine et/ou composants PDR** — nouvelles cibles machine du parc et organe, en plus de l'équipement et de la pièce PDR.
4. **Style de la page Parc machines** — habillage renforcé dans l'esprit des dossiers d'embarquement, sans modifier les règles de droits.
5. **Application Android (APK)** — nouvel espace d'administration pour publier plusieurs versions, désigner la dernière version active, télécharger ou supprimer un APK.

## Installation

1. Sauvegardez la base de données et l'installation actuelle.
2. Copiez le contenu de l'archive à la racine du projet. Acceptez la fusion des dossiers.
3. Vérifiez que le dossier `public/uploads/apk` existe et est accessible en écriture à PHP (généralement `755` ou `775`). Le fichier `.htaccess` qu'il contient bloque l'exécution des fichiers PHP.
4. Vérifiez l'état des migrations puis exécutez uniquement les migrations en attente :
   ```bash
   php bin/console doctrine:migrations:status
   php bin/console doctrine:migrations:migrate --no-interaction
   ```
   Deux migrations idempotentes sont fournies :
   - `Version20261222120000` : cibles machine et organe des interventions ;
   - `Version20261222130000` : table `public.apk_version`.
5. Videz le cache de production :
   ```bash
   php bin/console cache:clear --env=prod
   ```
6. Rechargez l'interface avec `Ctrl+F5`.

> Ne jamais utiliser `doctrine:schema:update --force` sur cette base de production.

## Utilisation

- **Parc machines** : accessible selon les droits par rôle. La suppression reste réservée à l'administrateur.
- **Interventions** : depuis une fiche machine, « Signaler une intervention » ouvre le formulaire GMAO avec la machine pré-renseignée ; l'organe et/ou la pièce PDR peuvent être précisés.
- **APK** : menu `Administration → Application Android (APK)`. Saisissez un numéro de version, sélectionnez le fichier `.apk` (200 Mo maximum), ajoutez éventuellement des notes puis publiez. La version publiée devient automatiquement la dernière version proposée sur la page de connexion.
- Le téléchargement public utilise `/telechargement/apk` et ne délivre que la version active. Sans version publiée, l'ancien bouton pointe toujours vers `public/downloads/citrac_mobile.apk` s'il est présent.

## Points à confirmer après déploiement

Les contrôles de cohérence statique (syntaxe, routes, templates, CSS) ont été réalisés dans l'environnement de préparation. Aucun test PHP/PostgreSQL réel ni test d'installation Android n'a pu être exécuté ici. Après déploiement sur l'hébergement cible, contrôlez :

- l'accès à `/administration/apk` avec un compte administrateur et la publication d'un APK ;
- le téléchargement depuis la page de connexion (dernière version active uniquement) ;
- la création d'un groupe ;
- les boutons du Parc machines avec un compte DG, technicien et administrateur ;
- une intervention ciblant une machine, un organe et/ou une PDR ;
- l'absence d'erreur dans le journal Symfony après ces opérations.
