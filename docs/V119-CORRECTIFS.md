# CITRAC — Version 119

Correctifs demandés, sans changement des données existantes.

1. **Parafiscalité** : « Autres Taxes » devient « Parafiscalité » partout (fiche, liste, PDF, CSV). La colonne et les clés techniques restent `autres_taxes` afin de ne pas casser les dossiers déjà saisis.
2. **Délai documentaire** : aucun nombre de jours n’est affiché tant que la date d’embarquement et la date de remise ne sont pas toutes deux présentes. Sans elles, la mention est « Non calculé — date d’embarquement ou de remise absente » ; une remise antérieure à l’embarquement est signalée « incohérente » et n’affiche pas de durée.
3. **Journal des activités** : les identifiants internes sont résolus en noms d’auteur et en libellés d’objet (numéro de lot, OT, titre, libellé). Les identifiants restent consultables dans un bloc replié, et les tables sensibles restent masquées. Mise en page revue (badges d’action, lignes alternées, tableau lisible).
4. **Graphique** : ADMIN, DR et DL voient « Activités par jour et par module » sur 30 jours, calculé sur toutes les lignes filtrées et non sur la seule page affichée. Aucun script n’est chargé sur cette page.
5. **Lots sélectionnés** : mise à jour groupée du poids disponible, PN TH, PB TH, nombre de sacs et conformité, avec confirmation explicite, 200 lots maximum, champ vide = valeur conservée. Les lots rattachés à un embarquement sont refusés ; une seule erreur annule toute la sélection. La conformité est contrôlée selon la nature du produit (fèves : Grade 1/2/Sous-grade ; produits finis : C/NC).
6. **Rubriques personnelles** : page « Mes rubriques » réservée aux personnes réellement invitées à une réunion. Chacun gère uniquement ses noms de rubriques ; les invitations déjà créées et les contributions restent intactes. Une protection contre les doubles validations évite d’écraser un profil modifié entre-temps.
7. **Invitations** : AQ et Admin peuvent renvoyer une invitation ou toutes les invitations tant que la réunion n’est pas clôturée. Un nouveau lien remplace l’ancien ; valeurs, observations, additifs et validations déjà reçus ne sont jamais réinitialisés. L’envoi passe par la file de notifications configurée.

## Mise à jour

`php bin/console doctrine:migrations:migrate --no-interaction` applique `Version20261215200000` (colonne de révision des profils de rubriques). L’édition d’un profil est refusée avec un message explicite tant que la migration n’est pas passée.

## Vérifications effectuées

- Analyse syntaxique de 600 fichiers PHP.
- Tests métier : délais documentaires, mise à jour groupée de lots (champs vides, zéro, confirmation, verrouillage embarquement), révision de profil, renvoi d’invitation sans perte de contributions, migration et retour arrière.
- Base PostgreSQL embarquée : colonne de révision, protection contre les modifications concurrentes, renvoi ne touchant que le lien, agrégation du graphique sur toutes les lignes.
- Rendu des gabarits et captures d’écran du journal et de la page de profil.

Aucun test n’a été exécuté sur une installation Symfony/PostgreSQL de production.
