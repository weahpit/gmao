# CitracGmao — Mise à jour V147

Cette archive est **fusionnable** à la racine du projet. Elle permet désormais de supprimer définitivement une machine du parc machines en supprimant automatiquement toutes les activités qui lui sont rattachées. Aucune migration de base n’est requise.

## Comportement de la suppression

La suppression d’une machine n’est plus refusée lorsqu’elle possède des interventions ou des mouvements de stock. Dans une seule transaction, le logiciel :

1. verrouille la machine pour éviter toute modification concurrente ;
2. supprime les demandes d’intervention GMAO liées à la machine, à ses organes ou à ses fiches, ainsi que leurs lignes, réservations, achats liés et alertes internes ;
3. supprime les demandes d’achat devenues orphelines, sans toucher à celles qui restent liées à une autre intervention ;
4. supprime les fiches d’intervention, les plans de maintenance, les occurrences et le profil GMAO de la machine ;
5. supprime le matériel informatique rattaché, ses affectations, installations et journaux ;
6. supprime les mouvements de stock, les organes, les pièces liées, les documents techniques et les typologies de la machine ;
7. supprime enfin la machine elle-même.

Les références partagées sont conservées : un article/PDR utilisé comme pièce ou comme article réservé n’est pas supprimé, seul le lien avec la machine disparaît. Les sites, ateliers, fournisseurs, typologies, statuts et autres référentiels restent inchangés.

## Points de sécurité

- La suppression s’exécute dans une transaction unique : en cas d’erreur, aucune suppression partielle n’est conservée.
- Le marqueur transactionnel `citrac.gmao_interne` est posé avant les opérations, comme pour les autres écritures GMAO, afin de respecter les déclencheurs PostgreSQL.
- Les tables optionnelles sont vérifiées avant utilisation (`to_regclass` / `information_schema.columns`), ce qui permet de fonctionner même si un module n’est pas installé.
- Avant le `DELETE` final, les clés étrangères restantes sont contrôlées. Si une dépendance inconnue subsiste, la suppression est annulée avec un message explicite indiquant la table concernée.
- Les fichiers ne sont supprimés qu’après validation de la transaction : photo et documents de la machine, documents privés GMAO et photo du matériel informatique éventuel.
- En cas d’erreur technique, une référence `PARC MACHINE <référence>` est écrite dans `var/log/prod.log` et affichée à l’administrateur.

## Fichiers livrés

- `src/Service/Maintenance/SuppressionMachine.php` (nouveau service de suppression)
- `src/Controller/Maintenance/ParcMachineController.php` (appel du service et message de résultat)
- `templates/maintenance/parc/detail.html.twig` (avertissement du modal de suppression)
- `templates/maintenance/parc/index.html.twig` (confirmation de la suppression rapide depuis la liste)
- `LISEZMOI_V147.md`

## Installation

1. Sauvegarder la base et l’installation en production.
2. Fusionner le contenu de l’archive à la racine du projet, par-dessus la V146.
3. Vider le cache :
   ```bash
   php bin/console cache:clear --env=prod
   ```
4. Recharger l’interface avec `Ctrl+F5`.

> Ne jamais exécuter `doctrine:schema:update --force` sur la base de production.

## Vérification après déploiement

1. Ouvrir une machine de test possédant au moins une intervention GMAO, une fiche d’intervention et un mouvement de stock.
2. Depuis la fiche machine, cliquer sur **Supprimer**, lire l’avertissement, puis confirmer.
3. Vérifier que la machine disparaît de la liste et que le message de succès rappelle les activités supprimées.
4. Contrôler l’absence de lignes orphelines :
   ```sql
   SELECT COUNT(*) FROM maintenance.gmao_dossier WHERE machine_id = '<uuid-machine>' OR equipement_id = '<uuid-machine>';
   SELECT COUNT(*) FROM maintenance.fiche_intervention WHERE machine_id = '<uuid-machine>' OR equipement_id = '<uuid-machine>';
   SELECT COUNT(*) FROM maintenance.machine_organe WHERE machine_id = '<uuid-machine>';
   SELECT COUNT(*) FROM public.mouvement_equipement WHERE code_equipement_id = '<uuid-machine>';
   ```
   Les quatre résultats doivent être à zéro.
5. Vérifier que les articles/PDR qui étaient liés à la machine existent toujours dans le stock.
6. En cas de blocage, consulter le journal :
   ```bash
   grep -n "PARC MACHINE" var/log/prod.log | tail -20
   ```

## Si la suppression est bloquée

Le message indique la table encore référencée. Communiquer cette table, l’identifiant de la machine et la ligne `PARC MACHINE <référence>` du journal. Le contrôle final est volontaire : il empêche de supprimer à l’aveugle une dépendance non prévue.

## Contrôles effectués

Les contrôles statiques de syntaxe PHP et Twig et la vérification de cohérence du code livré ont été effectués dans l’environnement de préparation. Aucun test PHP/PostgreSQL/navigateur réel n’a pu être exécuté ici ; la suppression complète et le rendu du modal restent à valider sur l’hébergement cible.
