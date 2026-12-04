# CITRAC GMAO — V79.1 : adresse de mise à jour LWS

## Nouvelle adresse

`/administration/mise-a-jour-lws-v79`

Cette adresse ouvre directement la mise à jour sécurisée existante, incluant l'installation du Parc informatique. Ce n'est pas une redirection vers V76. La page, son formulaire et le retour après succès restent sur V79.

Le menu administrateur et le bouton de l'écran « Installation du parc informatique » utilisent désormais cette adresse.

**Confirmation à saisir sur cette nouvelle page : MIGRER V79.**

## Compatibilité et sécurité

- L'ancienne adresse `/administration/mise-a-jour-lws-v76` reste disponible ; elle conserve sa confirmation MIGRER V76 et son formulaire sur V76.
- Accès réservé au rôle ROLE_ADMIN ; contrôle CSRF, sauvegarde confirmée, verrou PostgreSQL et transaction conservés.
- Aucune migration exécutée à l'ouverture GET. Seul un POST confirmé peut lancer la liste blanche existante.
- Les versions déjà enregistrées ne sont pas rejouées.
- La nouvelle adresse conserve le **périmètre cumulatif V79** : informatique et autres migrations référencées par la mise à jour existante. Elle n'est donc pas une mise à jour exclusivement informatique.
- Aucune nouvelle migration ni modification de configuration n'est ajoutée dans V79.1.

## Installation

Archive cumulative fondée sur la V79 livrée. Elle conserve les modifications précédentes et ne remplace pas une installation Symfony complète.

1. Sauvegarder les fichiers et la base.
2. Fusionner les dossiers src/ et templates/ avec votre installation. Copier les fichiers public/ fournis sans supprimer vos bibliothèques, images ni fichiers existants. Conserver config/ et .env.local.
3. Vider le cache Symfony de production pour charger la nouvelle route.
4. Se connecter en administrateur, puis ouvrir la nouvelle adresse.
5. Avant de confirmer une migration, lire la liste des versions et vérifier les prérequis. La V79 exige toujours la migration Version20261204190000 si elle n'a pas encore été appliquée.

Si vous disposez d'un terminal sur votre installation :

```bash
php bin/console cache:clear --env=prod
php bin/console lint:container --env=prod
php bin/console lint:twig templates --env=prod
php bin/console debug:router admin_mise_a_jour_lws_v79 --env=prod
```

## Recette

- Nouvelle adresse : page V79 et confirmation MIGRER V79 ; pas de renvoi vers l'ancienne adresse.
- Ancienne adresse : page V76 et confirmation MIGRER V76.
- Menu et écran d'installation informatique : lien vers V79.
- Profil non administrateur : accès refusé.
- GET : aucune écriture ni migration.
- POST sans sauvegarde, confirmation correcte ou jeton valide : aucune migration autorisée.
- POST réussi sur V79 : retour sur l'adresse V79 et suivi actualisé.

## Vérifications et limites

Analyse syntaxique des fichiers PHP ; rendus Twig.js des deux variantes vérifiant titre, action du formulaire, confirmation, champs CSRF/sauvegarde et état sans migration restante. Vérification statique des liens, de la restriction administrateur, des deux routes GET/POST et du retour après succès. Intégrité de l'archive et comparaison avec V79 sans suppression de fichier.

**Le routage PHP/Symfony et l'exécution PostgreSQL n'ont pas été testés sur un serveur réel ici.** Ils doivent être validés sur votre installation LWS. Aucun déploiement distant n'a été réalisé.

Ce document prévaut sur LISEZ-MOI-V79 pour les adresses et confirmations. Les autres instructions de V79 restent applicables.
