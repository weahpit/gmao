# CitracGmao — Mise à jour V146

Cette archive est **fusionnable** à la racine du projet. Elle corrige la suppression des demandes d’intervention signalée en production avec le message générique et la référence technique `9134d0fb`. Aucune migration de base n’est requise.

## Diagnostic

L’erreur « Enregistrement impossible. Aucune opération partielle conservée. » est produite par le `catch` général de `GmaoController::erreur()`. Le détail SQL réel est donc journalisé dans `var/log/prod.log` sous la forme `GMAO 9134d0fb: ...`.

En V145, `GmaoController::supprimer()` était la seule écriture GMAO à ne pas passer par `GestionDossiers::transaction()`. Elle ouvrait une transaction SQL directe sans poser le marqueur transactionnel `citrac.gmao_interne` utilisé par toutes les autres écritures GMAO. Ce marqueur sert de garde aux déclencheurs PostgreSQL de synchronisation GMAO / `fiche_intervention` ; son absence exposait donc la suppression à un rejet ou à une erreur de dépendance. La suppression interrogeait aussi `public.citrac_alerte_interne` sans vérifier l’existence de la table et sans verrouiller le dossier.

## Corrections V146

1. **Contexte transactionnel GMAO rétabli** : `set_config('citrac.gmao_interne','1',true)` est exécuté dans la même transaction que la suppression, comme dans `GestionDossiers::transaction()`.
2. **Verrouillage du dossier** : la ligne `maintenance.gmao_dossier` est verrouillée avec `SELECT ... FOR UPDATE` avant la purge des dépendances.
3. **Ordre de suppression sécurisé** : réservations, achats liés, puis lignes du dossier ; chaque table est contrôlée avec `to_regclass` avant la requête.
4. **Alertes internes optionnelles** : la suppression des alertes `GM_%` n’est tentée que si `public.citrac_alerte_interne` existe.
5. **Identifiant normalisé** : l’UUID du dossier est utilisé au format canonique pour toutes les requêtes.
6. **Message de succès explicite** : la référence du dossier supprimé est rappelée.
7. **Outil de diagnostic en lecture seule** : nouvelle commande `php bin/console app:gmao:diagnostic-suppression` pour lister les tables, clés étrangères, déclencheurs et routines liés à la suppression GMAO.

## Fichiers livrés

- `src/Controller/Maintenance/GmaoController.php`
- `src/Command/DiagnosticSuppressionGmaoCommand.php`
- `LISEZMOI_V146.md`

## Installation

1. Sauvegarder la base et l’installation en production.
2. Fusionner le contenu de l’archive à la racine du projet.
3. Vider le cache :
   ```bash
   php bin/console cache:clear --env=prod
   ```
4. Recharger l’interface avec `Ctrl+F5`.

> Ne jamais exécuter `doctrine:schema:update --force` sur la base de production.

## Vérification après déploiement

1. Exécuter le diagnostic (lecture seule) :
   ```bash
   php bin/console app:gmao:diagnostic-suppression
   ```
   La commande doit afficher les tables GMAO présentes, les clés étrangères qui les référencent et les déclencheurs applicatifs éventuels.
2. Avec un compte `ROLE_ADMIN`, ouvrir une demande d’intervention de test puis cliquer sur **Supprimer**.
3. Vérifier le message de succès, la disparition du dossier de la liste et l’absence de lignes orphelines dans `gmao_ligne`, `gmao_reservation` et `gmao_achat_lie`.
4. Consulter les journaux :
   ```bash
   grep -n "GMAO " var/log/prod.log | tail -20
   ```

## Si l’erreur persiste

Communiquer la nouvelle référence technique affichée et la ligne correspondante du journal, par exemple `GMAO <référence>: ...`, ainsi que la sortie de `php bin/console app:gmao:diagnostic-suppression`. Le message SQL exact permettra d’isoler immédiatement une éventuelle contrainte ou un déclencheur supplémentaire.

## Contrôles effectués

Les contrôles statiques de syntaxe et de cohérence du code livré ont été effectués dans l’environnement de préparation. Aucun test PHP/PostgreSQL/navigateur réel n’a pu être exécuté ici ; la suppression et la commande de diagnostic restent à valider sur l’hébergement cible.