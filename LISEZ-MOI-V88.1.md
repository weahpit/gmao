# Correctif V88.1 — Chargement manuel uniquement

## Modification demandée

Le chargement global ne dépend plus de la seule présence d'une requête POST.

- Aucun chargement pour les requêtes automatiques, le polling, les callbacks `setInterval` et les mises à jour d'arrière-plan.
- Chargement lors d'un enregistrement manuel depuis un bouton ou un formulaire.
- Chargement lors d'une actualisation manuelle et d'un rechargement de la page (F5/Ctrl+R, ou navigation de type reload).
- Aucun chargement sur les autres actions de consultation ou de filtrage.
- Un appel automatique n'allonge pas le chargement d'une sauvegarde en cours.
- Libération du chargement à la fin de l'opération ou après une erreur.

## Installation

Si V88 est déjà installé, remplacer UNIQUEMENT ces deux fichiers :

- `public/js/citrac/v88-interface.js`
- `templates/base.html.twig`

Vider le cache Symfony puis faire Ctrl+F5. Aucun changement de base de données.
L'archive contient également la base de code cumulative livrée en V88. Ne pas supprimer les fichiers existants du dossier public : seules les additions V88 figurent dans cette archive.

## Enregistrements asynchrones particuliers

La détection automatique est volontairement limitée aux requêtes déclenchées dans le même tour d'événement que l'action de l'utilisateur. Pour une sauvegarde après une attente longue ou une boîte de confirmation, utiliser explicitement dans le gestionnaire de sauvegarde :

```js
await CitracV88.withLoading(async () => {
    await enregistrerLesDonnees();
});
```

Ce déclenchement volontaire ne doit jamais être placé dans un timer automatique.
Un bouton de sauvegarde non standard peut être identifié avec `data-loading="save"` ; un bouton d'actualisation avec `data-loading="refresh"`. `data-loading="off"` exclut un bouton/formulaire.
Les scripts de sauvegarde des pages Embarquement/Production étant absents du ZIP d'origine, leurs cas après confirmation ou attente ne peuvent pas être modifiés ni vérifiés ici : les contrôler sur l'installation réelle.

## Vérifications

12 contrôles navigateur réussis sur opérations simulées : POST automatique sans chargement, intervalle sans chargement, enregistrement manuel, fin de sauvegarde, actualisation manuelle, autre action sans chargement, formulaire invalide, formulaire AJAX, erreur de sauvegarde, sauvegarde explicite après attente, polling simultané sans prolongation, aucune erreur JavaScript.
Syntaxe JavaScript vérifiée. Aucune exécution PHP/PostgreSQL ni test sur le serveur réel.
