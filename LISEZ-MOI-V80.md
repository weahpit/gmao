# CITRAC GMAO — V80 : fichier Instructions des dossiers

## Évolution

Dans l'enregistrement et la gestion des dossiers d'embarquement, un champ **Instructions (facultatif)** est ajouté immédiatement après les champs Campagne / Sous-campagne, avant le N° OT.

- Un seul fichier ; aucun fichier obligatoire pour enregistrer un dossier.
- Formats : PDF, Word (.doc/.docx), Excel (.xls/.xlsx), JPEG, PNG, WEBP.
- Limite : 20 Mo par fichier, sous réserve des limites PHP/LWS.
- Fichier existant conservé si le champ reste vide.
- Un nouveau fichier remplace l'ancien seulement après validation du dossier. En cas d'échec avant validation, le nouveau fichier est nettoyé et l'ancien reste conservé.
- Après une erreur, le fichier doit être sélectionné de nouveau : les navigateurs ne permettent pas de préremplir un champ fichier.
- Les dossiers clôturés restent en lecture seule ; leur fichier peut toujours être téléchargé par un profil logistique autorisé.
- Lien de téléchargement dans la gestion du dossier et dans son suivi documentaire. Aucune incidence sur les quantités, les campagnes ni le calcul d'avancement des documents exigés.

## Stockage et contrôles

Le stockage documentaire privé existant est réutilisé : `var/documents_export/`, hors public/. Nom de stockage aléatoire, nom original enregistré séparément, contrôle de taille, extension et MIME côté serveur ; contrôle de structure pour les documents Office modernes. Les métadonnées internes ne peuvent pas être imposées par les champs de la requête.

Téléchargement par la route autorisée `logistique_fichier_instructions` : contrôle d'authentification et des profils logistiques existants, envoi en pièce jointe, absence de cache public et en-tête nosniff. Il n'y a pas d'adresse publique directe vers le fichier.

Sauvegarder également ce dossier privé. Le compte PHP doit pouvoir y créer et lire les fichiers. Ne pas supprimer tout var/ pour vider le cache. Vérifier sur LWS `upload_max_filesize`, `post_max_size` et, si vous joignez aussi des photos/rapports, `max_file_uploads`. Le marqueur d'envoi signale un fichier sélectionné mais absent de FILES, au lieu de prétendre qu'il a été enregistré.

## Migration obligatoire et adresse LWS

Nouvelle adresse : **`/administration/mise-a-jour-lws-v80`**.

- Accès administrateur uniquement.
- Texte exact de confirmation : **MIGRER V80**.
- Sauvegarde et confirmation explicites, protection CSRF, verrou PostgreSQL et transaction conservés.
- Aucun SQL à l'ouverture GET ; lancement uniquement après POST confirmé.
- La liste est cumulative et comprend les migrations antérieures attendues et V80. Les versions déjà enregistrées ne sont pas rejouées.
- Les adresses V79 et V76 restent disponibles avec leurs confirmations respectives MIGRER V79 et MIGRER V76. Elles utilisent la même liste cumulative, désormais incluant V80.
- Menu administrateur et écran d'installation informatique mis à jour vers V80.

Migration : **DoctrineMigrations\Version20261204210000**.

Elle ajoute deux colonnes nullable à `logistique.dossier` : `instructions_fichier` et `instructions_nom`, VARCHAR(255). Les dossiers historiques restent sans fichier. La table dossier doit exister ; une colonne préexistante de type ou nullabilité incompatible arrête la migration sans conversion forcée. Le retour arrière destructif est désactivé afin de préserver les instructions.

## Déploiement depuis V79.1

Cette archive cumulative conserve les évolutions précédentes. Ce n'est pas une installation Symfony autonome.

1. Sauvegarder la base, les fichiers et le stockage documentaire privé ; prévoir une fenêtre de maintenance.
2. Fusionner src/ et templates/. Copier les fichiers public/ fournis sans effacer vos ressources, bibliothèques, images ou fichiers téléversés. Conserver config/, .env.local et les secrets de votre installation.
3. Vider le cache de production pour charger les services/routes. Ne pas laisser les utilisateurs ouvrir les dossiers avant l'ajout des colonnes.
4. Ouvrir la nouvelle adresse LWS en administrateur et vérifier la ligne « V80 — fichier Instructions des dossiers ». Confirmer la sauvegarde puis saisir MIGRER V80 et appliquer les migrations manquantes.
5. Vérifier le résultat, vider à nouveau le cache et recharger le navigateur. Effectuer la recette avant réouverture aux utilisateurs.

Si une migration n'est pas détectée, vérifier votre déclaration de migrations : fichier livré dans src/Migrations/, namespace DoctrineMigrations. Ne pas remplacer votre configuration.

Alternative terminal depuis la racine de votre installation, après vérification des migrations préalables :

```bash
php bin/console doctrine:migrations:status --env=prod
php bin/console doctrine:migrations:list --env=prod
php bin/console doctrine:migrations:execute 'DoctrineMigrations\Version20261204210000' --up --dry-run --env=prod
php bin/console doctrine:migrations:execute 'DoctrineMigrations\Version20261204210000' --up --env=prod
php bin/console cache:clear --env=prod
php bin/console lint:container --env=prod
php bin/console lint:twig templates --env=prod
php bin/console debug:router admin_mise_a_jour_lws_v80 --env=prod
php bin/console debug:router logistique_fichier_instructions --env=prod
```

Ne pas exécuter doctrine:schema:update --force. Si la migration apparaît enregistrée mais que les colonnes manquent, conserver le diagnostic et ne pas modifier le suivi manuellement.

## Recette sur votre installation

- Nouveau dossier sans Instructions : enregistrement possible.
- Nouveau dossier avec un PDF valide : enregistrement, nom visible puis téléchargement du bon fichier.
- Modification sans nouveau fichier : précédent fichier conservé.
- Remplacement par un autre fichier : nouveau téléchargement correct après validation.
- Erreur métier pendant l'enregistrement : ancien fichier conservé et nouvelle sélection à refaire.
- Extension ou MIME interdits, fichier vide, taille excessive : rejet sans fichier enregistré dans le dossier.
- Dossier clôturé : champ désactivé et modification serveur refusée ; téléchargement autorisé aux profils habilités.
- Profil non autorisé : accès au téléchargement refusé.
- Tester aussi les rapports/photos et l'enregistrement AJAX avec les ressources de votre installation, ainsi que les fonctions V77/V78/V79 conservées.
- Nouvelle adresse LWS : page V80, confirmation MIGRER V80, retour sur V80 après succès ; adresses antérieures toujours accessibles.

## Vérifications réalisées et limites

Analyse syntaxique PHP et SQL PostgreSQL ; vérifications statiques des protections serveur, des métadonnées, de la conservation sans nouveau fichier et du nettoyage avant/après validation. Rendus Twig.js et tests Chromium : champ facultatif et ordre des champs, FormData avec fichier, marqueur d'envoi, taille excessive côté navigateur, lien existant, champ désactivé sur dossier clôturé, échappement du nom original et variantes LWS V80/V79/V76. Revue des rendus ordinateur/mobile et de la page de migration. Archive contrôlée par empreintes et intégrité ZIP, sans suppression de fichiers de V79.1.

**Aucun serveur PHP/Symfony ni PostgreSQL n'a été exécuté ici.** Les tests Chromium utilisent des rendus de recette, pas votre installation réelle. L'upload serveur, les écritures en base, les droits réellement attribués et l'exécution des migrations restent à valider sur LWS. Aucun déploiement distant n'a été réalisé.

Ce document prévaut sur les notices antérieures pour les adresses, la liste cumulative de migrations et le champ Instructions.
