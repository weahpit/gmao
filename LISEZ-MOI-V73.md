# CITRAC GMAO — V73 : camions refoulés et corrections Doctrine

## Périmètre et conservation
Cette archive reprend la V72, sans retirer ses fichiers ni ses évolutions : références SM bleu/vert/rouge, sites IPSC/CITRAC/UPACI/autres, saisie manuelle, booléen Refoulé et fonctionnalités antérieures. Fusionner l’archive avec votre installation existante ; ne pas supprimer les fichiers absents du ZIP ni remplacer votre installation complète par cette archive.

## 1. Association aux lots : uniquement les camions NON refoulés
La règle appliquée est : **Refoulé = Oui interdit une nouvelle association à un lot.**

- Le choix des camions d’un ordre d’usinage est filtré côté serveur sur `refoule = false`.
- La vue ne génère pas de case de sélection pour un camion refoulé, même si une liste de données incorrecte lui est fournie.
- Une demande d’ordre contenant un identifiant de camion refoulé est refusée intégralement, avant la création de l’ordre et des associations.
- L’entité `LotDechargement` refuse également l’affectation d’un camion refoulé dans son setter et vérifie cette règle avant une insertion ou une mise à jour Doctrine. Cette protection complémentaire concerne les écritures passant par cette entité ; elle n’intercepte pas des écritures SQL externes à l’application.
- Le contrôle V72 reste présent : un camion déjà associé à des lots ou à un ordre ne peut pas être marqué refoulé depuis le formulaire manuel.

Les anciennes associations ne sont pas supprimées automatiquement et le statut Refoulé n’est pas changé en Non pour contourner la règle. Une incohérence historique reste visible et doit être corrigée explicitement, avec vérification de la traçabilité. Une ancienne ligne incohérente peut être lue et retirée ; sa réécriture avec un camion encore refoulé est refusée par le contrôle Doctrine.

## 2. Camions refoulés en rouge
- Liste des déchargements : ligne sur fond rouge clair, code/données en rouge et indication Refoulé = Oui.
- Fiche du camion : en-tête rouge et avertissement explicite ; pas de lien « Créer un ordre d’usinage » pour ce camion.
- Fiche d’origine d’un lot : une ancienne association à un camion refoulé est rouge et porte « Refoulé — association à vérifier ».
- Historique des ordres d’usinage : le camion refoulé est rouge avec un libellé Refoulé.
- Formulaire de correction : en-tête rouge lorsque le bon enregistré est refoulé.
- Liste des déchargements sur mobile : les données d’un bon sont empilées en une colonne pour éviter le chevauchement des nouveaux champs. Les zones à défilement local restent disponibles.

Les styles sont limités aux éléments concernés ; ils ne remplacent pas les thèmes des autres modules. Les poids, observations, données historiques et cumuls ne sont pas effacés.

## 3. Diagnostic ciblé de votre erreur Doctrine
Les messages fournis correspondent à quatre causes dans les mappings, dont certaines sont signalées des deux côtés d’une relation :

| Message / relation | Correction appliquée |
| --- | --- |
| `Directions#services` et `Services#code_direction` | `Services#code_direction` utilise maintenant `inversedBy: 'services'`, le vrai nom de la collection dans Directions, au lieu de `service`. |
| `Equipement#etat` et `EtatEquipement#equipements` | `EtatEquipement#equipements` utilise `mappedBy: 'etat'`, le vrai champ dans Equipement, au lieu de `etat_equipement`. |
| `Lot#scissionEnfants` et `Lot#scissionParent` | Ajout de `inversedBy: 'scissionEnfants'` sur `scissionParent`. |
| `Dossier#reversement`, propriété UUID mais métadonnée STRING | Stockage PHP `?string` et mapping `Types::STRING` cohérents. L’API publique `getReversement(): ?Uuid` / `setReversement(?Uuid)` est conservée, avec conversion explicite entre texte et UUID. |

Pour reversement, la correction conserve le stockage texte défini par le mapping existant : **pas de conversion forcée de la colonne PostgreSQL en UUID**, pas de réécriture des valeurs et pas de modification du contrat public des méthodes. Les valeurs renseignées doivent rester des UUID valides pour être lues par cette API.

Ces corrections ciblent les erreurs de mapping listées. Le message **« database schema is not in sync »** constitue un second contrôle : il peut signaler une migration non exécutée ou d’autres différences entre votre base et les métadonnées. Sa cause exacte ne peut pas être établie à partir de ce seul message.

## 4. Installation et vérification dans PowerShell
1. Sauvegarder la base et les fichiers ; tester sur une copie.
2. Fusionner l’archive avec le projet. Conserver `.env.local`, `config/`, `bin/`, `vendor/` et les fichiers utilisateurs/publics existants.
3. Depuis la racine de votre projet :

```powershell
php bin/console cache:clear --env=prod
php bin/console lint:container --env=prod
php bin/console lint:twig templates/dechargement_cacao templates/stock/tracabilite_lots.html.twig templates/stock/tracabilite_lot.html.twig templates/stock/tracabilite_dechargement.html.twig --env=prod
php bin/console doctrine:schema:validate --skip-sync --env=prod
```

La dernière commande vérifie les mappings sans mélanger leur résultat avec le contrôle de synchronisation de la base. Si elle signale encore des erreurs, transmettre cette sortie exacte.

4. Vérifier séparément les migrations et la synchronisation :

```powershell
php bin/console doctrine:migrations:status --env=prod
php bin/console doctrine:migrations:list --env=prod
php bin/console doctrine:schema:validate --env=prod
```

**Aucune nouvelle migration propre à la V73.** La migration V72 `DoctrineMigrations\Version20261203120000` est conservée ; si elle n’a pas été exécutée, suivre la notice V72. Ne pas l’exécuter une seconde fois si elle est déjà marquée exécutée.

5. Si les mappings sont valides mais la base reste non synchronisée, afficher uniquement les différences SQL :

```powershell
php bin/console doctrine:schema:update --dump-sql --env=prod
```

Cette commande affiche des propositions et ne doit pas être remplacée par `--force`. Transmettre cette sortie et celle de `doctrine:migrations:status` pour établir une migration ciblée. Ne pas exécuter directement le SQL proposé : il peut contenir des suppressions ou toucher à des objets existants. Aucun fichier `.env` ni identifiant de base n’est nécessaire pour ce diagnostic.

6. Rafraîchir le navigateur avec Ctrl+F5.

## 5. Vérifier les anciennes associations refoulées
Si nécessaire, cette requête de lecture seule permet d’identifier les associations déjà présentes après installation de la V72 :

```sql
SELECT d.code, ld.lot_id, ld.ordre_usinage_id
FROM stock_lot_dechargement ld
JOIN stock_dechargement_cacao d ON d.id = ld.dechargement_id
WHERE d.refoule IS TRUE
ORDER BY d.code;
```

Vérifier les résultats métier avant toute correction. Utiliser les actions existantes de retrait/annulation lorsque la traçabilité le justifie ; ne pas supprimer les données par une commande SQL globale. Les champs historiques d’observation/statut ne sont toujours pas interprétés automatiquement comme un booléen Refoulé.

## 6. Recette locale avant production
- Avec un camion Refoulé = Non : création d’un ordre avec un lot de fèves et vérification de l’association.
- Avec un camion Refoulé = Oui : absence de case de sélection et refus d’une demande directe, sans ordre partiel créé.
- Tenter de marquer refoulé un camion déjà lié : refus.
- Vérifier le rouge sur la liste, la fiche camion, une ancienne association et l’historique des ordres ; vérifier le libellé de statut, pas seulement la couleur.
- Vérifier le bon sur mobile et le défilement de sa carte, sans chevauchement des champs.
- Vérifier les fonctionnalités V72 : sites, autre site, saisie manuelle, import conservant les nouveaux champs et pages de références SM.
- Relancer les commandes de validation des mappings puis du schéma ; analyser séparément toute différence de base restante.

## 7. Contrôles effectués et limites
- Analyse statique des 478 fichiers PHP : aucune erreur de syntaxe détectée.
- Vérification des quatre corrections de mapping dans les fichiers source, des noms réciproques de relations et de la conservation de l’API UUID de reversement.
- Vérification des contrôles de refus du contrôleur et de l’entité ; aucune migration V72 ni service d’import modifiés.
- Compilation/rendus des vues modifiées et contrôles navigateur : rouge, avertissements, anciennes associations conservées, absence de sélection d’un camion refoulé, suppression du lien de création depuis sa fiche ; vérifications de non-régression des écrans V72.
- Six aperçus ciblés examinés ; chevauchement mobile détecté puis corrigé par une présentation en une colonne. La zone mobile corrigée a été revue.
- Aucun fichier de la V72 retiré.

**PHP, Symfony et PostgreSQL ne sont pas disponibles ici.** Les contrôles de source et de vues ne sont pas une exécution de Doctrine : la disparition effective des messages de mapping, les insertions et la synchronisation de votre base doivent être confirmées avec les commandes ci-dessus sur votre installation.
