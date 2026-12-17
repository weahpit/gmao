# Correctif — erreur de route des notifications

## Symptôme

L’ouverture d’une page affichait :

> Unable to generate a URL for the named route `citrac_alertes_liste` as such route does not exist.

L’erreur venait de la cloche de notifications du gabarit principal : le gabarit demandait au routeur l’adresse d’une route absente du routeur compilé, ce qui bloquait toute la page.

## Correctif appliqué

La cloche n’utilise plus la résolution d’un nom de route au chargement de la page : elle appelle directement l’adresse stable de la boîte de notifications. Une route absente du cache ne peut donc plus empêcher l’affichage du reste de l’application.

Le contrôleur de notifications reste inchangé et continue de fournir la route `citrac_alertes_liste` sur `/notifications/internes`.

## Mise en service

1. Remplacer les dossiers `public`, `src` et `templates` par ceux de l’archive, puis fusionner `docs`.
2. Reconstruire le cache de l’application :

```bash
php bin/console cache:clear --env=prod
```

Si la ligne de commande n’est pas disponible sur l’hébergement, supprimer le dossier `var/cache/prod` : Symfony le reconstruira à la prochaine ouverture.

3. Vérifier que la route est bien connue :

```bash
php bin/console debug:router citrac_alertes_liste
```

La route doit apparaître avec le chemin `/notifications/internes`.

## Point de contrôle

Ouvrir une page, puis la cloche de notifications. La page doit s’afficher même si la boîte est vide. Si la cloche répond « Notifications indisponibles », vérifier que la migration des notifications a bien été appliquée et que la session est active.
