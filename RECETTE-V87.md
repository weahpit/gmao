# Recette V87 à exécuter sur votre installation

## Contrôles avant production
- Sauvegarde restaurable et installation par fusion. Contrôler les effectifs et parcours des modules existants.
- PHP/Composer réels : check-platform-reqs, php -l, lint conteneur et Twig ; cinq tests PHPUnit fournis dans tests/V87.
- PostgreSQL : prérequis V86 puis migration V87, valeur TEXTE pour tous les messages historiques, valeurs MARKDOWN uniquement pour compositions enrichies.
- AssetMapper : compilation, chargement de l’entrée reclamations-v87, absence d’erreurs console, CSP compatible, français/anglais et Turbo.

## Réclamations
- Création, réponse publique, note interne et motif de statut : gras, italique, souligné, titre, listes, citation, code, effacement, aperçu, clavier, compteur et limites.
- Ancien texte contenant des astérisques/du HTML : texte conservé, jamais interprété comme HTML.
- Nouvelle saisie contenant des balises ou attributs : affichage littéral et absence d’élément actif au serveur et dans l’aperçu.
- Sans JavaScript : saisie simple fonctionnelle. Avec JavaScript : format explicite transmis seulement après usage de la barre ; modifier puis revenir à la saisie, sélection et limites.
- Erreurs de validation : saisie conservée lorsqu’un formulaire est réaffiché ; fichiers à sélectionner à nouveau.
- Statuts possibles conformes aux transitions, réouverture limitée admin/DG, CSRF invalide/refus d’accès inchangés.
- Affichage bureau/mobile sur votre vrai template de base : menus, styles, historique, pagination, notes internes et pièces jointes. Les aperçus fournis utilisent des données fictives.

## Pièces jointes client et équipe
- 0, 1, 2, 20 pièces jointes ; 21 refusées au navigateur puis par le serveur.
- Taille/MIME/Office invalides, téléchargement index inexistant et ancien fichier simple.
- Compte A ne peut pas lire les tickets/fichiers de B ; notes et fichiers internes non exposés au client.
- Upload interrompu, post_max_size/max_file_uploads dépassés : pas de création avec pièces manquantes si le nombre attendu est transmis ; vérification HTTP/PHP réelle indispensable. Sans JavaScript, seule la validation des fichiers effectivement reçus est possible.
- Échec SQL après upload : rollback et suppression des fichiers nouvellement enregistrés, anciennes pièces conservées.

## LWS
- Secret configuré seulement sur le serveur, accessible au PHP web et au PHP cron, jamais en clair dans les archives/journaux.
- Test explicite avec app:reclamations:test-mail-lws vers une adresse autorisée ; contrôler réception réelle et indésirables.
- Vérifier mail.ndiasoft.com:465, TLS/authentification, expéditeur support.citrac@ndiasoft.com, SPF/DKIM/DMARC et restrictions LWS.
- Message client et équipe : destinataires pertinents, auteur exclu quelle que soit la casse, notes internes non envoyées aux clients, comptes désactivés/bloqués exclus.
- Échec SMTP : aucune perte de conversation, file conservée et nouvelle tentative ; deux workers simultanés et interruption après SMTP/avant commit.
- Tâche planifiée effective, fréquence mesurée ; les envois ne sont pas immédiats sans worker. Vérifier les autres modules : mailer global et Messenger inchangés.

Feu vert production uniquement après résultats documentés de ces essais. Aucun test SMTP ni PHP/PostgreSQL réel n’a été effectué lors de la préparation.
