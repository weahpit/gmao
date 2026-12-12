# CITRAC GMAO — V114 : évolutions RH

Livraison cumulative construite sur la V113, elle-même issue du dernier CitracGmao.zip fourni. Les fonctions Informatique, Maintenance, tableaux de bord et réunions des versions précédentes sont conservées. Les documents V113 restent un historique ; le manifeste valide pour cette livraison est INTEGRITE_V114.sha256.

## Employés et structures

- Les choix principaux restent CITRAC, IVCAO et Autres ; CITRAC reste le défaut.
- Si Autres est sélectionné, le champ « Si Autres : saisir ou sélectionner la structure » permet de choisir un libellé existant ou d'en saisir un nouveau. Le libellé est obligatoire pour une soumission contenant le choix Autres, limité à 120 caractères et sans caractères de contrôle.
- Un nouveau libellé est enregistré dans le référentiel et proposé dans les dossiers suivants. La comparaison est insensible à la casse. Les structures principales ne peuvent pas être ajoutées en double dans Autres.
- Le libellé personnalisé est affiché via la même donnée que la liste, la fiche et les données du PDF employé. Passer à CITRAC ou IVCAO efface la précision Autres sur cet employé, sans supprimer la structure du référentiel.
- Les employés existants ne sont pas renommés : les anciens dossiers Autres restent affichés « Autres » jusqu'à leur mise à jour.
- Le lien « Gérer les structures personnalisées » permet aux gestionnaires RH de préparer des libellés sans créer d'employé.

## Filtres par défaut

La liste des employés s'ouvre sur **Actif**. Le choix explicite « Tous les statuts » reste disponible et n'est pas remplacé par Actif lors de la recherche. Les autres statuts restent sélectionnables.

Pour les contrats, l'équivalent existant est **En cours** : il devient le défaut, sans inventer de statut Actif absent de ce module. Les statuts des candidatures et des absences ne sont pas changés.

## Postulants sans recrutement

Le vivier existant permet d'enregistrer un postulant sans offre, avec identité, contact, poste recherché et pièces. Un bouton **+ Postulant libre** a été ajouté dans le recrutement ; un lien équivalent figure dans la nouvelle candidature. Les boutons restent soumis aux accès RH.

Dans **Nouvelle candidature**, sélectionner un **postulant libre** et une offre publiée. Son dossier existant est réutilisé : pas de nouveau candidat, pas de recopie des pièces et pas de modification de son identité depuis cette candidature. Le champ CV facultatif permet d'ajouter une nouvelle pièce au même dossier. Pour modifier son identité, utiliser sa fiche dans le vivier.

Définition utilisée : libre = aucune candidature en cours ou retenue. Un candidat dont toutes les candidatures ont été refusées peut être proposé à une autre offre. Une seconde candidature pour la même offre est refusée ; une candidature existante reste accessible. La candidature de recrutement conserve une offre obligatoire ; l'enregistrement sans offre se fait dans le vivier.

Les contrôles serveur refusent un identifiant inconnu, un postulant non libre, une offre non publiée et un doublon pour le même candidat/offre. Le rattachement depuis la fiche du vivier contrôle également la disponibilité.

## Types de pièces

Dans **Documents RH → Déposer un document**, le lien **+ Ajouter un type de pièce** ouvre le référentiel dans un nouvel onglet pour les gestionnaires RH. Ajouter le libellé, puis recharger le formulaire de dépôt **avant de saisir les autres données et de choisir le fichier**. Le nouveau type devient sélectionnable pour les prochains dépôts.

Les types historiques restent disponibles. Les doublons de libellé sont refusés pour les types historiques et réutilisés pour les types personnalisés. Le libellé choisi est conservé sur le document. Les catégories et les contrôles de confidentialité médicale ne sont pas modifiés. Le dépôt refuse un code de type non présent dans le référentiel. Aucun type déjà utilisé n'est supprimé par cette interface.

## Installation

1. Sauvegarder les fichiers et PostgreSQL. Tester en préproduction.
2. Fusionner les fichiers avec l'application existante ; ne pas remplacer entièrement public/, les médias, les dépendances ou les configurations de production par ceux de cette archive.
3. Vérifier les migrations avec `php bin/console doctrine:migrations:status`.
4. Si V113 n'est pas encore appliquée, suivre INSTALLATION_V113.md avant V114. Ne pas relancer une migration déjà enregistrée comme exécutée.
5. Appliquer uniquement la nouvelle migration V114 depuis la racine de l'application :

```bash
php bin/console doctrine:migrations:execute 'DoctrineMigrations\Version20261212140000' --up --no-interaction
php bin/console cache:clear --env=prod
```

La migration est dans le répertoire src/Migrations déjà utilisé par les versions précédentes ; vérifier sa découverte sur votre installation. Elle crée rh_reference_v114, ajoute structure_autre sur rh_employe et type_libelle sur rh_document. Elle ne change pas les statuts ou les rattachements existants. Un retour arrière est bloqué si des dossiers utilisent ces nouvelles colonnes : préférer une restauration de sauvegarde validée plutôt qu'une suppression manuelle.

## Recette serveur à réaliser

- Vérifier la compilation du conteneur et l'ORM sur votre vrai Symfony/Doctrine ; exécuter la validation du schéma selon votre procédure habituelle.
- Créer un employé CITRAC puis Autres avec un nouveau libellé ; modifier un autre employé et sélectionner le même libellé ; vérifier liste, fiche et PDF réel.
- Vérifier Actif par défaut, Tous les statuts explicite et un autre statut. Vérifier En cours sur les contrats.
- Sans offre publiée, enregistrer un postulant et ses pièces depuis le vivier ; contrôler les téléchargements.
- Publier une offre et sélectionner le postulant libre dans une candidature ; vérifier la conservation de son identité et de ses pièces. Tester candidat déjà en cours, refusé, doublon même offre et accès non RH.
- Ajouter un type de pièce, déposer un document avec ce type et vérifier son libellé, téléchargement et confidentialité. Tester deux sessions créant simultanément le même libellé.

Les contrôles locaux et leurs limites sont décrits dans VERIFICATIONS_V114.md. Aucun déploiement LWS ou test sur la base de production n'a été effectué ici.
