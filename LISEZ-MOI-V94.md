# CITRAC PROCESS — V94

Cette mise à jour est construite exclusivement à partir de votre archive actualisée, avec restauration des fichiers Choices déjà livrés en V92 (absents de cette nouvelle archive). Elle se fusionne avec le projet installé : ne remplacez pas intégralement public/ ni la configuration de production.

## Évolutions
- Menus et sous-menus SM : marges et padding réduits. Administration contient Settings, Données et Corrections. Notifications e-mail reste directement sous Administration. Les routes et habilitations existantes sont conservées. Les sous-menus dépliables ne sont plus tronqués par une hauteur maximale fixe.
- Utilisateurs : création, édition et changement du mot de passe dans des modales statiques (clic extérieur et Échap ne les ferment pas). Les liens chargent le compte côté serveur puis ouvrent la modale automatiquement, sans API supplémentaire. Fermeture par la croix ; les champs de mot de passe sont effacés à la fermeture. Formulaires et filtres SM, habilitations Choices avec recherche et retrait. Les comptes bloqués sont rouge clair et les comptes inactifs gris ; le blocage a priorité. Les libellés d’état restent visibles.
- Photos : miniatures utilisateurs agrandissables ; liste et fiche employé agrandissables. La photo du formulaire apparaît dès le chargement et un nouveau fichier donne un aperçu immédiat. Le formulaire employé affiche aussi la photo du compte lié et la met à jour à la sélection. Priorité à la photo propre à la personne, puis à celle de son compte/dossier explicitement rattaché ; aucun rapprochement arbitraire par nom ou e-mail, aucune copie en base ou sur disque. Un rattachement RH doit donc déjà exister pour qu’un utilisateur sans photo bénéficie de celle de l’employé. Sans photo disponible, un indicateur ou les initiales est conservé.
- Production de lots (menu Production) : sélecteur 25 par page / Tous — sans pagination. Tous affiche réellement l’ensemble des résultats des filtres courants (campagne, recherche, etc.), sans plafond arbitraire. Pour toutes les campagnes, choisir aussi le filtre campagne approprié. Le mode est conservé dans les liens et retours des actions. Un très grand volume peut ralentir le serveur et le navigateur.

## Installation
Fusionnez src/, templates/ et public/ dans l’installation. Conservez vos fichiers .env et secrets SMTP existants : ils sont volontairement exclus du ZIP. Aucune migration de schéma V94. La nouvelle extension Twig `PhotosPersonnesExtension` doit être autoconfigurée comme les autres extensions du projet. Bootstrap 5.3 est déjà référencé par votre gabarit ; Choices est fourni localement dans public/vendor/choices/. Conserver les autres bibliothèques et photos présentes sur votre serveur (elles ne figuraient pas dans l’archive reçue).

Après copie :
```sh
php bin/console cache:clear --env=prod
php bin/console lint:twig templates/base.html.twig templates/admin/users/index.html.twig templates/rh/employes templates/logistique/lots/index.html.twig
php bin/console lint:container
php bin/console debug:twig citrac_photo_employe
```

## Recette sur votre serveur
1. Vérifier le menu Administration sur un administrateur et son absence sur un compte sans droits. Tester chaque lien, dépliage et état actif.
2. Créer un compte, vérifier la modale statique et les champs SM. Choisir/rechercher/retirer des rôles, puis enregistrer. Vérifier les erreurs de saisie et le retour de la modale avec les valeurs non secrètes.
3. Charger un utilisateur, contrôler sa photo ou le repli RH, puis un nouvel aperçu fichier. Agrandir les photos sur Utilisateurs et Employés. Tester un compte lié sans photo et sans rattachement.
4. Bloquer puis désactiver des comptes de test : vérifier rouge clair puis gris, sans modifier votre propre administrateur.
5. Changer un mot de passe : vérifier CSRF, confirmation du mot de passe administrateur, politique des secrets et réouverture de la modale en cas d’erreur. Aucun mot de passe envoyé par e-mail.
6. Production : comparer le total filtré aux lignes en mode Tous, revenir à 25, puis tester recherche, campagne, édition, suppression, scission et actions groupées sans perdre le mode d’affichage.

## Vérifications et limites
Les contrôles locaux portent sur les fichiers modifiés, JavaScript, les routes référencées, les formulaires/CSRF conservés et la structure du ZIP. Des fixtures navigateur vérifient les modales statiques, Choices, aperçus et menus ; ce ne sont pas des pages rendues par Symfony. PHP/PostgreSQL/SMTP indisponibles ici : exécution PHP/Twig, requêtes Doctrine et envoi réel à valider sur votre serveur. Les fonctions précédentes, dont les notifications V93, restent inchangées hors modifications explicitement listées.
