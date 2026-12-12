# CITRAC PROCESS — V104 cumulative

V104 conserve le projet V103 et son export PPSX par participant, les suites et les filigranes cacao. Elle ajoute les cinq demandes ci-dessous.

## 1. Notifications marquées comme lues

Dans la cloche : « Marquer comme lu » pour une notification et « Tout marquer comme lu » pour toutes les notifications non lues du compte, y compris au-delà des 50 affichées. Le badge est actualisé sans navigation vers la notification. L’ouverture habituelle d’une notification continue à la marquer comme lue.

Les actions utilisent POST et un jeton CSRF ; chaque lecture est limitée au propriétaire. Une seconde lecture conserve la première date de lecture. Un utilisateur actif connecté via « Se souvenir de moi » peut également utiliser ces actions.

## 2. Suppression de réunion par l’administrateur

Action réservée à ROLE_ADMIN et protégée par CSRF, disponible y compris pour une session authentifiée via « Se souvenir de moi ». Cela évite le refus lié à l’exigence d’authentification complète de l’ancienne écriture générique.

- Contrôle du formulaire avant transaction.
- Verrouillage, suppression Doctrine et validation de transaction avant nettoyage des fichiers.
- Succès : retour à la liste des réunions, pas au tableau de bord.
- CSRF invalide ou échec de base : retour au détail avec message explicite. Une erreur de base est journalisée, les fichiers sont conservés.
- Une suppression non permise n’est pas transformée en réussite. L’AQ ne peut pas supprimer.

Le scénario signalé n’a pas été reproduit sur le serveur de production ; les contrôles locaux vérifient le comportement corrigé. Si la session est totalement expirée, reconnectez-vous, rechargez le détail et soumettez un nouveau formulaire.

## 3. Consultation après inscription

Une inscription réussie accorde à la session du navigateur un accès à la liste de cette réunion. La page montre les participants réellement inscrits ; chaque nom déroule les rubriques, valeurs, observations et additifs, en lecture seule. Les personnes uniquement invitées mais non inscrites ne sont pas affichées.

La preuve d’inscription est stockée côté serveur et revérifiée contre la présence de la réunion. Le code d’accès existant reste requis. Les contacts, signatures, jetons et liens personnels des autres participants ne sont pas publiés.

L’accès public est lié au navigateur/session ayant réalisé l’inscription sous V104. Il ne se transporte pas automatiquement vers un autre appareil ou vers une ancienne inscription faite avant V104. L’historique connecté « Mes réunions » permet de consulter les anciennes participations rattachées à votre e-mail. Si un participant n’a pas de rubrique correspondante dans les invitations, une mention explicite apparaît.

## 4. Maintenance bleu clair renforcé

Palette limitée au module Maintenance : fond bleu clair, bandeaux plus marqués, bordures bleues, tableaux et actions principales bleus. Taille compacte des commandes conservée. Les actions dangereuses restent rouges, les avertissements jaunes. Les autres modules ne changent pas de thème.

## 5. Mon espace — Mes réunions

Lien depuis le tableau de bord de tout utilisateur et depuis Mon profil. Gadget « Mes réunions » dans le rôle Mon espace.

- Historique paginé de 20 participations par page.
- Titre, date/heure, lieu, statut et arrivée.
- Détail : objet, début, fin prévue, clôture, présence, retard, participants et rubriques/valeurs.
- Compte rendu PDF uniquement lorsqu’il est publié pour les participants ; le téléchargement revérifie l’appartenance à la réunion.
- Horaires affichés à l’heure d’Abidjan.

Les anciennes présences sont rapprochées de l’e-mail du compte connecté, sans distinction de casse ni espaces de bord. Aucun rapprochement par nom ou téléphone. Une présence sans e-mail, avec un autre e-mail ou une adresse ancienne n’apparaît pas automatiquement. L’inscription publique n’est pas un mécanisme de vérification de l’identité/e-mail ; l’historique reprend les données de présence existantes.

## Installation

1. Sauvegarder le projet, les médias et PostgreSQL.
2. Fusionner le contenu de CitracGmao_V104 avec l’installation existante ; ne pas remplacer entièrement les médias ou les bibliothèques du serveur.
3. Conserver les secrets et votre configuration locale : aucun `.env*` livré.
4. Aucune nouvelle migration V104 et aucune nouvelle dépendance. Les migrations historiques V95 (notifications) et V101 (réunions/rubriques) restent nécessaires.
5. Vider le cache Symfony de production selon votre procédure habituelle, puis actualiser le navigateur avec Ctrl+F5.
6. Tester les cinq scénarios sur l’installation, avec les vrais rôles et les vraies données.

Voir CONTROLES-V104.md pour les tests réalisés et leurs limites. Les fichiers historiques V103 restent présents pour la traçabilité.
