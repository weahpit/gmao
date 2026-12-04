# CITRAC GMAO — V78

## Base et périmètre
Cette livraison reprend intégralement la V77 et conserve son suivi documentaire en masse, le retrait de lignes avec recalcul et la réouverture des dossiers réservée à l’administrateur. Elle corrige la pagination et améliore l’accès et le diagnostic du Parc informatique. Elle ne contient pas de nouvelle migration SQL.

## 1. Une pagination unique sous chaque tableau
Les anciens blocs isolés Précédent / Suivant sont remplacés par un composant commun :

**Précédent 1 2 3 4 5 … 18 19 20 Suivant**

La page courante est mise en évidence. Précédent et Suivant sont désactivés aux limites. Les pages proches de la page courante apparaissent également lorsqu’on navigue au milieu de la liste. Aucun contrôle n’est affiché pour une seule page.

Les tableaux paginés côté serveur ne sont plus repaginés par le mécanisme JavaScript : aucune double navigation ni découpage d’une page serveur en sous-pages locales. Les filtres, campagnes, recherches et identifiants sont conservés dans les liens.

Écrans concernés : déchargements, traçabilité des lots et produits, lots logistiques, embarquements, références logistiques, édition des références, vivier RH, dossiers et équipements GMAO, historique des emballages, matériels/licences/journal informatique. Les autres tableaux utilisant la pagination automatique gardent une seule barre numérotée, sans les boutons première/dernière page ni les blocs séparés de résumé et de choix de taille. Le découpage local existant reste à 10 lignes par page.

## 2. Parc informatique — accès et diagnostic
- Le menu s’intitule maintenant « Parc informatique ».
- La consultation accepte une session authentifiée avec « Se souvenir de moi ». Une action POST exige toujours une authentification complète, les droits métier et le contrôle CSRF.
- La route avec une barre oblique finale redirige vers l’accueil canonique du module.
- Les rôles ROLE_RESPONSABLE_INFORMATIQUE et ROLE_TECHNICIEN_INFORMATIQUE sont proposés dans le sélecteur administratif, même s’ils ne figurent pas dans la hiérarchie de rôles du serveur.
- Aucune attribution de rôle automatique : seul l’administrateur doit attribuer les droits appropriés au compte concerné.
- Les rôles de lecture et de gestion existants sont conservés. L’accès n’est pas ouvert à tous les employés.
- La vérification contrôle aussi les tables préalables équipement, services, utilisateurs et dossier GMAO.
- Si des tables manquent, l’administrateur voit leur liste et un lien vers la mise à jour sécurisée LWS existante. Un non-administrateur voit seulement une consigne de contacter l’administrateur.
- Le diagnostic app:informatique:etat utilise les noms PostgreSQL qualifiés pour détecter correctement les tables du schéma maintenance.

**La cause de votre erreur serveur n’est pas encore confirmée** : aucune capture, erreur HTTP ou trace PHP/PostgreSQL n’a été fournie. Ces changements traitent des causes possibles observables dans le code, sans prétendre remplacer le diagnostic de votre installation.

## 3. Installation sur votre V77
1. Sauvegarder la base et les fichiers.
2. Fusionner les dossiers src/ et templates/ avec votre installation.
3. Copier les fichiers public/ fournis à leur emplacement correspondant. Ne pas supprimer ni remplacer intégralement votre public/ : cette archive ne contient pas toutes vos bibliothèques et images.
4. Vider le cache Symfony en production, puis effectuer un rechargement forcé du navigateur. Les ressources de pagination sont versionnées v=78.
5. Vérifier avec le compte administrateur, puis avec le compte informatique autorisé.

Validation sur votre installation :

```bash
php bin/console cache:clear --env=prod
php bin/console lint:container --env=prod
php bin/console lint:twig templates --env=prod
php bin/console debug:router --env=prod
php bin/console app:informatique:etat --env=prod
```

Si le module affiche « Installation à terminer » : sauvegarder, ouvrir en administrateur la mise à jour sécurisée LWS existante, vérifier les versions détectées et confirmer seulement après vérification des prérequis. La migration du parc est DoctrineMigrations\Version20261202140000, livrée depuis V69. Aucun SQL n’est lancé automatiquement à l’ouverture du module.

Diagnostic Doctrine si nécessaire :

```bash
php bin/console doctrine:migrations:status --env=prod
php bin/console doctrine:migrations:list --env=prod
```

Si cette version est indiquée comme appliquée alors que ses tables sont absentes, ne pas la rejouer aveuglément et ne pas modifier son suivi. Ne pas utiliser doctrine:schema:update --force. Relever le résultat du diagnostic et l’erreur exacte.

Si le module affiche un refus d’accès : vérifier le rôle du compte dans l’administration et reconnecter le compte après modification. Si le refus, une 404 ou une 500 persiste : transmettre le texte exact ou une capture de l’erreur et la trace pertinente de production, sans fournir de mot de passe, de fichier .env ni d’identifiants de base.

## 4. Contrôles et limites
- Analyse statique de la syntaxe de 490 fichiers PHP.
- Analyse de 199 instructions des migrations PostgreSQL existantes ; migrations non exécutées.
- Vérification syntaxique des fichiers JavaScript livrés.
- Rendus avec Twig.js et tests Chromium : pagination serveur pages 1/10/20, maintien des filtres, absence de double pagination, pagination locale de 200 lignes, navigation aux limites, rafraîchissement sans doublon, installation administrateur et agent.
- Revue des rendus desktop et mobile de la pagination, ainsi que de l’écran administrateur de tables absentes.
- Aucun serveur PHP/Symfony ni PostgreSQL disponible pour une validation d’exécution ici. Le rendu Twig.js ne remplace pas lint:twig PHP ni les tests sur votre serveur. La validation locale reste obligatoire avant mise en production.

## 5. Recette recommandée
- Ouvrir une liste de plusieurs pages : une seule barre numérotée.
- Filtrer, changer de page, vérifier que les filtres persistent et que chaque page serveur reste entière.
- Tester Précédent sur la première page et Suivant sur la dernière.
- Ouvrir Parc informatique avec un administrateur et un technicien informatique ; vérifier les actions de gestion uniquement avec les rôles habilités.
- Si les tables sont absentes, vérifier la liste et la mise à jour LWS côté administrateur ; aucune action de migration côté technicien.
- Retester les fonctionnalités documentaires V77 après fusion.
