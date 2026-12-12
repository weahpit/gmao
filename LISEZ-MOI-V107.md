# CITRAC PROCESS — V107 cumulative

V107 conserve V106 : création sans destinataire, compte rendu généré indépendant, publication et téléchargement privé, ainsi que V105/V104.

## Mes réunions sur le tableau de bord

Le gadget « Mes réunions » contient désormais une liste de titres cliquables, et non uniquement un nombre de participations. Chaque ligne indique la date/heure d’Abidjan, le lieu et le statut. Le titre ouvre le détail existant de Mon espace.

- Jusqu’à 10 réunions distinctes extraites de la première page des 20 participations les plus récentes du compte ; les doublons de présence ne dupliquent pas les titres dans le bloc.
- Le lien « Toutes mes réunions et comptes rendus » ouvre l’historique paginé complet.
- Si le tableau de bord du rôle courant ne possède pas un gadget Mes réunions visible et actif, un bloc équivalent est affiché en haut. Cela rend la liste accessible aussi aux utilisateurs ayant un rôle métier. Sur Mon espace, le gadget actif n’est pas doublé.
- Les titres dans l’historique complet sont également cliquables.
- Si la liste est vide ou indisponible, un message explicite et le lien d’historique sont conservés.

Le détail affiche le titre, objet, début, fin prévue, lieu, statut, clôture, votre présence et arrivée, les autres inscrits avec leurs rubriques/valeurs/observations/additifs, le PDF chargé publié et le CR professionnel généré publié.

La liste reste limitée aux participations liées à l’e-mail du compte connecté (casse et espaces normalisés). Ce n’est pas une liste publique de toutes les réunions de la société ; une invitation sans présence enregistrée n’est pas une participation dans cet historique. Les contrôles d’appartenance du détail et des téléchargements sont conservés. Les contacts privés, signatures et liens personnels des autres participants ne sont pas publiés.

## Ouverture des inscriptions

Le contrôle précédent exigeait une authentification complète, même si Admin/AQ était connecté avec « Se souvenir de moi ». La transition de statut accepte maintenant l’authentification mémorisée pour Admin/AQ, tout en conservant CSRF, contrôle de rôle, verrouillage/transaction et restrictions de clôture.

Depuis le détail : **Ouvrir les inscriptions**. Le succès revient au détail avec un message explicite ; le statut devient « Ouverte aux inscriptions », le lien/QR public est disponible et la préparation des rubriques est définitivement verrouillée.

- Une réouverture depuis Relecture ne déverrouille pas la saisie participant.
- Le retour vers Préparation après première ouverture reste interdit.
- Un utilisateur ordinaire ne peut pas modifier le statut ; après clôture, l’AQ ne peut pas modifier.
- Les autres écritures sensibles (corrections, génération/publication de CR, chargements, invitations tardives) conservent leurs exigences d’authentification complète.
- CSRF expiré : message explicite sans transition.
- Erreur de base/infrastructure : journalisation et retour au détail, sans message de réussite. Recharger puis vérifier les migrations et le journal serveur.

La clôture utilise la même politique d’authentification que la transition de statut. Le problème exact sur votre serveur n’est pas prouvé par un journal de production : cette version corrige un blocage identifié dans le code et améliore le diagnostic des autres erreurs.

## Installation

Aucune nouvelle migration V107. Fusionner cette version en conservant la configuration `.env*`, les documents et données existants. Les migrations antérieures, notamment V101, V105 et V106, doivent être appliquées.

```bash
php bin/console doctrine:migrations:migrate --no-interaction
php bin/console cache:clear --env=prod
```

Actualiser le navigateur. Sur le tableau de bord du rôle Mon espace, réactiver le gadget Mes réunions si vous souhaitez l’utiliser plutôt que le bloc de secours.

## Recette

1. Deux comptes avec des participations différentes : leurs listes et détails ne doivent pas se mélanger ; tester une URL appartenant à l’autre compte (refus).
2. Cliquer sur un titre dans le tableau de bord puis l’historique ; contrôler toutes les informations et les deux types de PDF publiés.
3. Admin et AQ connecté normalement puis via « Se souvenir de moi » : ouvrir, fermer vers Relecture, rouvrir ; vérifier le verrouillage permanent des rubriques et la disponibilité du lien public.
4. Formulaire CSRF invalide : aucune mutation. Utilisateur ordinaire et AQ après clôture : refus.
5. Vérifier création et cycle de CR V106 ; aucun changement attendu.

Voir CONTROLES-V107.md pour les vérifications locales et leurs limites. Pas de déploiement Symfony/LWS ou de test SMTP réel effectué.
