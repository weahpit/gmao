# CITRAC GMAO — V115

## Base et installation
Cette livraison cumulative reprend intégralement les fichiers de l’archive CitracGmao.zip actualisée fournie pour cette demande. Aucun fichier de cette base n’a été supprimé. L’archive source contient public/, src/ et templates/ ; elle ne constitue pas un projet Symfony autonome avec ses dépendances et sa configuration.

1. Sauvegardez le projet installé et sa base PostgreSQL.
2. Fusionnez le contenu du dossier CitracGmao_V115 avec le projet existant, sans supprimer ses fichiers de configuration, ses dépendances ni ses médias. Ne remplacez pas entièrement public/.
3. Depuis la racine du projet, vérifiez les migrations disponibles : `php bin/console doctrine:migrations:status`.
4. Appliquez les migrations en attente : `php bin/console doctrine:migrations:migrate --no-interaction`. La migration V115 est `DoctrineMigrations\Version20261212160000`. Ses prérequis doivent déjà avoir créé la table `public.lg_suivi_embarquement`.
5. Exécutez `php bin/console cache:clear`, puis actualisez le navigateur (Ctrl+F5).
6. Vérifiez sur votre installation la création/modification d’un dossier, la réservation du stock, les listes, la fiche et les exports.

## Évolutions
- Planning : dates d’obtention et de péremption BV uniquement pour les fèves appartenant à IVCAO. Champs masqués et désactivés pour les autres combinaisons ; validation également côté serveur. Une péremption antérieure à l’obtention est refusée.
- Valeurs et Taxes : Type/Montant regroupés avec DUS et Autres taxes. Ces deux nouvelles taxes sont des montants décimaux positifs ou nuls, avec deux décimales ; vide signifie non renseigné, pas zéro. Elles sont reprises dans les fiches et les données d’export.
- Produits filtrés par propriétaire sélectionné. Lots d’empotage filtrés simultanément par propriétaire et produit ; les sélections incompatibles sont refusées côté serveur. Un lot déjà choisi devenu incompatible doit être retiré ou la sélection initiale rétablie.
- Références PN/PB en kilogrammes pour les nouveaux lots entiers :

| Produit | PN (kg) | PB (kg) |
|---|---:|---:|
| Fèves | 25 025 | 25 283 |
| Masse | 20 000 | 20 360 |
| Beurre | 20 000 | 20 360 |
| Tourteau | 20 000 | 20 040 |

Les valeurs de référence sont utilisées par les produits et par la création de nouveaux lots entiers, avec proposition automatique dans le formulaire. **Les poids et stocks des lots historiques ou scindés ne sont pas recalculés rétroactivement.** Aucun script de réécriture massive du stock n’est fourni.

## Base de données et retour arrière
La migration ajoute quatre colonnes nullables : date_obtention_bv, date_peremption_bv, dus et autres_taxes. Elle ajoute les contrôles de cohérence des dates et de non-négativité des taxes. Les dossiers existants conservent leurs données ; les nouvelles colonnes sont initialement nulles.
Le retour arrière est volontairement refusé dès qu’un dossier utilise l’un des quatre nouveaux champs, afin d’éviter une perte de données. Préférez une sauvegarde et une procédure de restauration contrôlée.

## Vérifications réalisées et limites
- Analyse syntaxique PHP 8.4 : 589 fichiers.
- Tests de comportement PHP isolés : références des quatre produits, conservation du stock historique, conditions BV, dates, montants, sauvegarde transactionnelle, rejet des propriétaires/lots incompatibles, réservations, dossier clôturé, tables du générateur PDF et champs CSV, garde du retour arrière.
- Analyse syntaxique JavaScript : 91 fichiers et script de production rendu.
- Twig.js : 17 templates compilés, 5 rendus sur données de test ; contrôle de l’unicité des champs et des conditions BV.
- Chromium : filtrage produits/lots, PN/PB automatiques, lot devenu incompatible, activation BV, absence d’erreurs JavaScript, contrôle du débordement horizontal sur écran mobile.
- PostgreSQL embarqué/PGlite isolé : migration up/down/up, conservation des montants existants, valeurs nulles, précision des décimales, rejet des taxes négatives, dates inversées et dépassements.
- Revue visuelle de quatre vues de test : formulaire d’embarquement bureau/mobile, production et fiche. Les vues utilisent une base de rendu simplifiée, sans la navigation du site installé.

**Non vérifiés sur votre hébergement :** démarrage et conteneur Symfony complet, Twig PHP réel, migrations Doctrine sur votre PostgreSQL, permissions/configuration LWS, rendu binaire PDF final et parcours utilisateurs sur données de production. Les tests isolés ne remplacent pas une recette sur votre installation.

Le manifeste fournit les fichiers ajoutés/modifiés et les empreintes de l’ensemble de la livraison ; les comptes rendus de vérification sont inclus dans docs/verification-v115.txt.
