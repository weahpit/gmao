# CITRAC GMAO — V79

Livraison du 4 décembre 2026. Archive de mise à jour cumulative fondée sur V78 ; elle n'est pas une installation Symfony autonome. Les fonctionnalités V77 et la pagination V78 restent présentes. Ce document remplace les indications V78 concernant la redirection de l'accueil informatique et l'absence de nouvelle migration.

## 1. Parc informatique : suppression de la redirection d'accueil

Les adresses `/maintenance/informatique` et `/maintenance/informatique/` sont maintenant prises en charge directement par le même tableau de bord. Le renvoi de la seconde adresse vers la première a été supprimé : il pouvait entrer en conflit avec la normalisation des URL.

Les droits de lecture/gestion, les contrôles d'authentification et CSRF ainsi que le diagnostic des tables manquantes sont conservés. Une table manquante produit l'écran d'installation, pas une migration automatique.

La boucle propre au code d'accueil a été supprimée. L'absence de boucle sur votre hébergement reste à vérifier : une règle HTTPS, www ou de réécriture extérieure à Symfony peut également provoquer des redirections.

## 2. Déchargements : Connaissement et Conformité UE

- Les libellés « Bon » deviennent « Connaissement » dans les écrans concernés : consultation, édition, import et traçabilité stock.
- Les clés techniques existantes et les identifiants enregistrés sont conservés ; aucune renumérotation de données.
- Nouveau champ indépendant « Conformité UE », avec les choix **EURD** et **NON EURD**.
- Les historiques restent non renseignés et affichent « À renseigner » ; aucune conformité n'est déduite automatiquement.
- Validation à la saisie et à l'import, et contrainte PostgreSQL limitée aux deux valeurs ou NULL.
- Le modèle Excel téléchargeable devient `Modele_Dechargements_V79.xlsx`, fourni dans `public/modeles/`. Il comporte **16 colonnes**, avec Conformité UE ajoutée après Traitant. La ligne 1 reste la ligne d'en-tête attendue par l'import. Le ticket de pesée reste au format texte.
- Le modèle CSV est également actualisé. Les anciens en-têtes `code` et `bon` restent reconnus.
- Un ancien fichier sans colonne Conformité UE conserve la valeur existante lors de la comparaison et de l'enregistrement. Un fichier qui contient cette colonne avec une cellule vide peut remettre la valeur à non renseignée après validation de l'import.

L'orthographe **EURD** est celle demandée. Ce champ constitue une déclaration dans l'application, pas une certification de conformité réglementaire UE.

## 3. Production : affectation de campagnes en masse

Dans la liste Production de lots :

1. Cocher les lots sur la page affichée, ou utiliser la case de sélection de cette page.
2. Choisir la campagne cible.
3. Choisir la sous-campagne, ou laisser « Automatique selon la date de production ».
4. Cocher la confirmation puis cliquer sur **Mettre à jour les campagnes**.
5. Confirmer le dialogue et consulter le bilan : modifiés, déjà à jour et ignorés avec leurs motifs.

Protections :

- Administrateur ou Direction générale uniquement, avec contrôle côté serveur et jeton CSRF.
- De 1 à 500 identifiants valides ; la sélection de l'interface concerne uniquement la page affichée, pas toutes les pages du filtre.
- Lots liés à un dossier d'embarquement ignorés.
- Date de production obligatoire, incluse dans la campagne et la sous-campagne cible. Un lot hors période n'est pas forcé dans une campagne incompatible.
- Les liens existants aux camions peuvent être conservés ; cette opération ne change ni leur campagne ni leurs quantités.
- Aucun changement de poids, sacs, qualité, numéro de lot ou associations camion/dossier.
- Transaction et verrouillage des lignes ; rollback en cas d'erreur d'écriture. Les lots explicitement incompatibles sont ignorés et les lots éligibles de la sélection peuvent être validés.
- Auteur et date de modification actualisés ; bilan et erreurs consignés dans les journaux applicatifs.

Les commandes de déclaration NC et de suppression existantes sont conservées, avec leurs protections propres.

## 4. Nouvelle migration obligatoire

Version : **DoctrineMigrations\Version20261204190000**.

Elle ajoute `public.stock_dechargement_cacao.conformite_ue` et sa contrainte de valeurs. Elle ne renseigne pas les historiques et ne crée pas les tables de base manquantes. Une colonne préexistante incompatible ou des valeurs non conformes arrêtent la migration, sans conversion automatique.

La mise à jour sécurisée LWS existante inclut désormais cette version. Son adresse et son texte historique de confirmation restent inchangés :

- Adresse : `/administration/mise-a-jour-lws-v76`.
- Accès administrateur ; sauvegarde obligatoire.
- Vérifier que la ligne **V79 — conformité UE des déchargements** apparaît.
- Le texte exact à saisir reste **MIGRER V76**, même pour cette mise à jour cumulative incluant V79.
- Les versions déjà enregistrées ne sont pas rejouées ; la liste blanche des migrations et les protections existantes restent en place.

Alternative si vous disposez du terminal de votre installation :

```bash
php bin/console doctrine:migrations:status --env=prod
php bin/console doctrine:migrations:list --env=prod
php bin/console doctrine:migrations:execute 'DoctrineMigrations\Version20261204190000' --up --dry-run --env=prod
php bin/console doctrine:migrations:execute 'DoctrineMigrations\Version20261204190000' --up --env=prod
```

Vérifier d'abord que la migration est détectée, non appliquée et que les tables préalables existent. Si elle n'est pas détectée, vérifier le chemin déclaré dans votre configuration Doctrine : le fichier livré est dans `src/Migrations/` avec le namespace `DoctrineMigrations`. Ne pas remplacer votre configuration par une configuration d'exemple.

Si la version est déjà enregistrée alors que la colonne est absente, ne pas modifier le suivi ni la rejouer aveuglément. Conserver l'erreur exacte et faire diagnostiquer l'écart. Ne pas utiliser `doctrine:schema:update --force`.

## 5. Déploiement sur votre installation V78 / LWS

1. Faire une sauvegarde complète de la base et des fichiers. Prévoir une fenêtre de maintenance pour éviter la consultation des déchargements avant l'ajout de la colonne.
2. Fusionner `src/` et `templates/` avec votre installation. Copier les seuls fichiers `public/` fournis à leur emplacement correspondant ; **ne pas effacer votre dossier public complet**, ses bibliothèques, images ni fichiers téléversés. Conserver `config/`, `.env.local`, vos secrets et vos autres fichiers d'exploitation : aucun remplacement de configuration n'est fourni.
3. Purger le cache de production pour charger les nouveaux services et routes, puis exécuter la migration V79 par la mise à jour LWS ou la version ciblée ci-dessus. Ne pas laisser l'application ouverte aux utilisateurs avant la réussite de la migration.
4. Vérifier que la version V79 est enregistrée, vider à nouveau le cache, puis effectuer les vérifications ci-dessous et un rechargement forcé du navigateur.
5. Remettre l'application à disposition après recette. En cas d'échec, garder la maintenance et relever la référence technique et l'erreur dans le journal de production. Le rollback de cette migration est volontairement désactivé pour éviter la perte des déclarations UE ; un retour arrière doit être planifié avec la sauvegarde.

Commandes de validation sur votre installation, depuis la racine de votre projet :

```bash
php bin/console cache:clear --env=prod
php bin/console lint:container --env=prod
php bin/console lint:twig templates --env=prod
php bin/console debug:router --env=prod
php bin/console app:informatique:etat --env=prod
php bin/console doctrine:migrations:status --env=prod
php bin/console doctrine:schema:validate --env=prod
```

Le contrôle du schéma peut signaler des écarts préexistants : analyser les messages, ne pas les corriger automatiquement par une mise à jour forcée du schéma.

## 6. Recette avant utilisation en production

### Parc informatique
- Tester les deux adresses d'accueil avec un compte administrateur et un compte informatique habilité : aucune boucle attendue.
- Vérifier le tableau de bord, ou l'écran d'installation si les tables préalables manquent.
- Si une boucle persiste, relever l'adresse et la succession des redirections, puis contrôler les règles HTTPS/www/réécriture du serveur. Ne transmettre ni mot de passe ni fichier d'environnement.

### Déchargements
- Créer ou modifier un connaissement en EURD puis NON EURD ; recharger et vérifier la valeur enregistrée.
- Vérifier qu'un historique reste à renseigner tant qu'aucune valeur n'est saisie.
- Télécharger le nouveau modèle Excel : 16 colonnes et liste EURD/NON EURD ; vérifier un ticket comme `00012345`.
- Importer un fichier avec la nouvelle colonne puis un ancien fichier sans cette colonne ; vérifier la conservation de la valeur existante.
- Une valeur UE inconnue doit produire une anomalie et ne pas être enregistrée.
- Vérifier le code du connaissement dans la confirmation de suppression ; retester les protections des camions refoulés/annulés et des associations.

### Campagnes de production
- Tester deux lots éligibles, dont un déjà à jour : bilan cohérent, poids et liens inchangés.
- Tester un lot lié à un dossier, un lot hors période et une sous-campagne incompatible : ignorés avec motif.
- Annuler la confirmation : aucune soumission de l'action.
- Tester un profil de lecture : pas de formulaire d'action groupée ; vérifier également le refus serveur d'une requête POST non autorisée et d'un jeton CSRF invalide.
- Vérifier le filtre de campagne après l'opération : les lots déplacés peuvent ne plus figurer dans la campagne source.
- Retester la pagination V78 et les fonctions documentaires V77 après fusion.

## 7. Contrôles réalisés et limites

- Analyse statique syntaxique de **492 fichiers PHP**.
- Analyse syntaxique de **201 instructions SQL** des migrations contrôlées, sans exécution PostgreSQL.
- Contrôle syntaxique des six fichiers JavaScript livrés et du script de production avec substitutions des expressions Twig.
- Rendus de scénarios avec Twig.js ; tests Chromium sur les sélecteurs UE, les colonnes, les profils, la confirmation groupée, la sélection de page et son compteur, l'annulation et le libellé de suppression.
- Revue des rendus de l'édition et de l'action groupée ; contrôle géométrique de non-débordement des champs d'édition sur mobile.
- Vérification du modèle Excel final avec openpyxl : en-têtes, 16 colonnes, liste UE, ticket texte, absence de formules ; contrôle de mise en forme sans correction nécessaire.
- Intégrité ZIP et empreintes SHA-256 des fichiers livrés, comparaison des ajouts/modifications avec V78 et absence de suppression de fichiers V78.

**Aucun serveur PHP/Symfony ni PostgreSQL n'a été exécuté ici.** Les tests de navigateur portent sur des rendus de recette, pas sur votre serveur LWS. Ils ne prouvent pas l'exécution des migrations, les écritures en base, le comportement concurrent ni la résolution définitive des redirections d'hébergement. La recette sur votre installation est indispensable avant mise en production.

Les documents V76/V77/V78 sont conservés pour l'historique ; les instructions V79 prévalent en cas de différence.
