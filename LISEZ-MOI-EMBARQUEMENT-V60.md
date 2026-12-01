# Embarquement — lots partagés et emballages automatiques (V60)

## Installation

Cette archive reprend le contenu de votre ZIP actualisé, aux mêmes emplacements, avec les corrections intégrées. Votre ZIP source n’a pas été modifié.

**Fusionnez avec votre installation existante, ne remplacez pas le dossier du projet entier.** Le ZIP reçu contient `src/`, `templates/` et `public/`, mais pas Composer, la configuration, les migrations ni la base de données. Conservez ces éléments, votre `.env.local`, les dépendances, les fichiers téléversés et les autres ressources déjà présents sur votre serveur.

Aucune nouvelle colonne ni migration n’est nécessaire : `poids_net_dispo` et `sacsRestants` existent déjà dans vos entités. Les migrations antérieures ayant créé ces champs doivent être installées dans votre base.

Après fusion :

```bash
php bin/console cache:clear
php bin/console lint:container
php bin/console lint:twig templates/logistique/embarquement
php tests/Logistique/calcul_emballages.php
```

Rechargez le navigateur avec Ctrl+F5. La version du fichier JavaScript de l’écran a été changée pour éviter de réutiliser l’ancienne version en cache.

## Disponibilité des lots

- L’écran actuel d’enregistrement/gestion de l’embarquement charge les lots dont le poids net disponible est strictement supérieur à zéro.
- Les lots du dossier en cours de modification sont aussi chargés, même lorsqu’ils sont épuisés en base : les anciennes réservations du dossier sont restituées dans le formulaire avant le nouveau calcul. Ils restent visibles sur leurs lignes existantes pour permettre la correction du dossier.
- Un lot peut être réparti entre plusieurs conteneurs et plusieurs dossiers, jusqu’à épuisement de son poids.
- Un doublon du même lot dans un seul conteneur reste interdit : utilisez une seule ligne dans ce conteneur.
- Les listes affichent le numéro du lot et le poids encore affectable. Elles sont actualisées à chaque changement de poids, retrait d’une ligne ou retrait d’un conteneur.
- À la sélection, le poids proposé est le reliquat. Vous pouvez le réduire pour répartir le lot dans d’autres conteneurs.
- La colonne de reliquat indique le solde après **toutes** les lignes actuellement saisies, y compris la ligne courante. La limite du champ poids tient compte des autres lignes du lot, sans déduire deux fois la ligne courante.

Exemple : lot de 25 025 kg, chargements X = 10 010 kg et Y = 10 010 kg. Le troisième conteneur propose ce lot avec **5 005 kg** disponibles. Quand ces 5 005 kg sont chargés, le lot ne figure plus parmi les nouveaux choix.

## Calcul des sacs, cartons et big bags

La référence est celle de **chaque lot enregistré en base**, conformément au tableau fourni :

| Produit de l’exemple | Poids net initial | Emballages initiaux | Poids net moyen par emballage |
|---|---:|---:|---:|
| Fèves IVCAO | 25 025 kg | 385 sacs | 65 kg |
| Fèves CITRAC | 25 025 kg | 400 sacs | 62,5625 kg |
| Masse | 20 000 kg | 800 cartons | 25 kg |
| Tourteau | 20 000 kg | 20 big bags | 1 000 kg |
| Beurre | 20 000 kg | 800 cartons | 25 kg |

Formule : **emballages chargés = poids net chargé × emballages initiaux / poids net initial**.

- Le calcul utilise les données initiales (`pn_th`, `nb_sacs`), pas un poids fixe universel et pas les emballages restants comme référence de poids moyen.
- Le résultat est arrondi à l’entier le plus proche (0,5 arrondi vers le haut), plafonné au nombre d’emballages restant. Sur le dernier chargement du reliquat, tous les emballages restants sont affectés pour absorber les arrondis précédents.
- Cela donne un **nombre théorique**, pas un comptage physique des emballages. Une quantité non multiple du poids moyen implique un arrondi ; le dernier chargement peut donc différer légèrement du ratio théorique. Contrôlez le comptage réel lors de l’empotage.
- Le champ est calculé automatiquement après sélection et recalculé lors d’une modification du poids ; il n’est plus modifiable manuellement. Lors de l’édition d’un dossier ancien, ses nombres d’emballages sont également recalculés selon cette règle : contrôlez-les avant de réenregistrer si les anciennes valeurs étaient des comptages physiques.
- En mode vrac, le nombre d’emballages chargés est zéro.
- Si le poids net initial ou le nombre d’emballages manque, le chargement emballé est refusé avec un message explicite. Renseignez les données du lot avant de poursuivre.
- Le tableau fourni sert à établir la règle et les cas de contrôle : **aucun import automatique, aucune modification des poids ou des lots existants n’a été fait**.
- La tare du tableau n’intervient pas dans le nombre d’emballages : le calcul se base sur le poids **net**, sans tare. Le calcul préexistant du poids brut est conservé.

## Sécurité de l’enregistrement

La restriction « un lot ne peut être réparti que sur un seul conteneur » a été supprimée du service d’enregistrement. Le contrôle des doublons internes à un conteneur est maintenu.

Le service additionne les poids demandés par lot dans tous les conteneurs, verrouille les lots en transaction, restitue les réservations précédentes du dossier en cas d’édition et refuse tout dépassement du stock restant. Il recalcule lui-même les emballages avant d’enregistrer les lignes et les nouveaux reliquats : une modification du nombre envoyé par le navigateur ne contourne pas le calcul.

Les stocks déjà enregistrés restent la référence. Si des dossiers historiques sans détail des lots ont des reliquats incorrects, ce correctif ne les réinitialise pas : un rapprochement de ces données reste nécessaire.

## Fichiers modifiés / ajoutés

- `src/Service/Logistique/EnregistrerEmbarquement.php` : lots partagés, poids positifs, calcul serveur des emballages, reliquats transactionnels.
- `src/Service/Logistique/CalculEmballages.php` : calcul indépendant et testable.
- `src/Controller/Logistique/OperationsLogistiquesController.php` : expose le nombre initial d’emballages pour le calcul.
- `public/js/citrac/operations-logistiques.js` : disponibilité dynamique, calcul des emballages, reliquat visible, champs et limites actualisés.
- `public/js/citrac/embarquement-sacs.js` : empêche l’ancien complément de réintroduire le blocage sur l’écran courant s’il est chargé ailleurs.
- `templates/logistique/embarquement/index.html.twig` : nouvelle version du JavaScript.
- `tests/Logistique/calcul_emballages.php` : tests PHP autonomes.

## Validation et limites

Les scripts JavaScript modifiés ont été contrôlés syntaxiquement. Des tests exécutés dans un environnement DOM simulé ont vérifié le fractionnement, les reliquats, la sélection, les retraits, la restitution à l’édition, les doublons internes, les calculs par produit, le vrac et les données manquantes. La syntaxe des fichiers PHP modifiés a été analysée par un analyseur PHP.

**PHP/Symfony, Doctrine et PostgreSQL n’ont pas été exécutés ici ; le navigateur réel n’était pas disponible.** Les tests PHP livrés sont à exécuter localement. L’intégration base de données, les accès simultanés et l’affichage final restent à valider sur votre installation.

### Recette locale

1. Préparer un lot test avec 25 025 kg et 385 sacs, disponible intégralement.
2. Dans un dossier, charger X à 10 010 kg : 154 sacs. Ajouter Y avec le même lot à 10 010 kg : 154 sacs. Le reliquat doit être de 5 005 kg / 77 sacs.
3. Enregistrer puis ouvrir un autre dossier compatible avec le produit : le lot doit encore être proposé avec 5 005 kg. Charger ce reliquat : 77 sacs.
4. Ouvrir un troisième dossier : ce lot épuisé ne doit plus être proposé.
5. Modifier un dossier suivi : retirer un chargement ou diminuer son poids, enregistrer, vérifier le stock libéré. Une réouverture sans modification ne doit pas déduire le stock une seconde fois.
6. Essayer de dépasser le reliquat : refus, sans consommation partielle du stock ni des formules.
7. Vérifier deux saisies concurrentes sur le même lot : après le premier enregistrement, le deuxième ne doit pas pouvoir dépasser le stock actualisé.
8. Tester les références des autres produits du tableau et le mode vrac.
9. Vérifier les documents, formules/CV et photos : leurs traitements préexistants sont conservés.
