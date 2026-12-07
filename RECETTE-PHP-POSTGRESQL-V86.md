# Recette V86 à exécuter sur PHP/PostgreSQL

Tous les essais ci-dessous sont **à réaliser** sur une copie de l’installation. Ils n’ont pas été exécutés dans l’environnement de préparation. Relever résultat attendu/observé, date, versions PHP/PostgreSQL/Symfony, identifiant de l’essai et référence de journal. Aucun mot de passe ni DSN complet dans les comptes rendus.

## 1. Avant migration
- Sauvegarde restaurable du SQL et des stockages privés, inventaire des effectifs par module.
- `php -v`, `composer check-platform-reqs`, état des migrations ; vérifier le lock et les droits du compte PostgreSQL.
- Installer/migrer V85 et ses prérequis puis V86 sur copie ; vérifier CPU/RAM/OS/domaine/disque, colonnes JSON et deux tables nouvelles, sans perte des anciens effectifs.
- `php -l` sur les PHP livrés, lint du conteneur, lint Twig, schema:validate et huit tests `tests/V86/RegressionsV86Test.php` avec le PHPUnit installé ; exécuter aussi les tests historiques disponibles sur votre serveur.
- Confirmer que les nouveaux services, filtre `rc`, subscriber langue, transport SMTP et commandes sont enregistrés. Les source Twig/PHP ont été analysées sans leur moteur réel ici.

## 2. Conservation des modules
- Authentification, utilisateurs/roles, stocks, achats, RH, maintenance, parc, plans, lots, conteneurs, CV/formules, campagnes, suivi documentaire, exports/PDF, réclamations.
- Vérifier les 46 locaux s’ils existent réellement en base, le glisser-déposer V85, bornes, clavier, sauvegarde et refus d’une modification concurrente, fonds et photos privés.
- Vérifier Toutes les campagnes à l’ouverture des dossiers, filtres/pagination et styles V85 avec les assets existants ; la source reçue n’avait aucun `public/`.

## 3. Locaux et matériel
- Créer/modifier un local avec secteur sélectionné ; valeur existante conservée, secteur nouveau facultatif, caractères accentués et limites 255.
- Tester droits insuffisants et CSRF absent/expiré, plan archivé, géométrie invalide.
- Fixe, portable, tablette explicite et ancienne catégorie TELEPHONE : sauvegarder/recharger CPU, RAM, OS, domaine, disque ; texte de caractéristiques, photo, équipement lié et historique conservés.
- Changer de catégorie sans effacer les champs ; champs >255 et données non scalaires refusés. Confirmer que les anciennes restrictions sur matériel affecté/réformé restent en vigueur.

## 4. Suppression OT d’embarquement
- Dossier vide, puis dossier avec réservation de deux lots/plusieurs TC, documents privés/historiques, instructions, 50 rapports, photos, tickets et messages joints.
- Consigner avant/après poids disponibles et sacs, stocks initiaux, imputations de formules et soldes de CV, autres dossiers et référentiels.
- GET d’aperçu ne supprime rien ; POST admin avec CSRF/confirmation valide supprime le dossier et ses dépendants pris en charge ; lignes communes, lots, CV et formules partagés conservés.
- Non-admin, utilisateur non authentifié, mauvais CSRF, mauvaise confirmation : refus HTTP et aucun changement.
- Deux admins sur le même OT ; modification du dossier/impacts entre aperçu et POST ; stock modifié par une autre opération ; valider les verrous/rollback sans double restitution.
- Historique incomplet, poids incohérent, lots liés différents de la ventilation, sacs restants NULL, restitution dépassant l’initial, date d’embarquement/remise : refus sans effet partiel.
- Dépendance PostgreSQL supplémentaire, y compris clé étrangère CASCADE : refus si non prise en charge. Vérifier résolution des noms de tables de jointure ORM selon votre naming strategy.
- Erreur SQL volontaire en fin d’opération : rollback complet, aucun fichier effacé avant commit.
- Échec unlink/répertoire absent/nom non sûr : SQL validé et avertissement de nettoyage différé, journal durable et reprise `app:ot:nettoyer-fichiers`.
- Fichier référencé par un autre dossier/message/formule : pas d’effacement ; journal en attente. Rapprocher manuellement les documents retirés avant V86 et non attribuables.

## 5. Fichiers
- Photos : 20 + envois successifs jusqu’à 200, historiques compris ; 21 dans un envoi et 201 au total refusés ; suppression de photos puis ajout ; concurrence de deux envois.
- Ancienne API photos : POST avec CSRF, droits, conversion privée ; GET et ancienne requête sans jeton refusés. Adapter les éventuels clients historiques.
- Rapports : ancien document accessible ; ajout de 20 puis complément jusqu’à 50 ; 51 au total/21 en un envoi refusés ; retirer explicitement sans effacer ceux conservés ; champs vides conservateurs.
- Gestion du dossier : plus de 20 fichiers tous types réunis refusés (photos + rapports + instructions). Le suivi documentaire en masse conserve ses règles antérieures propres.
- Messages : 0, 1, 2 et 20 pièces ; 21 refusées ; ancienne pièce accessible ; téléchargement de chaque index, index négatif/inexistant refusé.
- MIME falsifié, Office invalide, extension interdite, fichier vide, source trop grande, photo >24 MP, GD/ZIP indisponible, upload partiel/interrompu et dépassement HTTP/PHP ; vérifier nettoyage de tous les fichiers non validés.
- Vérifier que PHP ne tronque pas silencieusement les fichiers avant l’application, et que les envois trop volumineux n’entraînent pas une création avec pièces manquantes. La protection count ne peut pas détecter des fichiers supprimés en amont sans indication de leur nombre original ; les limites serveur et les tests sont essentiels.
- Contrôle inter-client : compte A ne peut ni consulter ni télécharger un message/fichier de B ; les notes internes restent invisibles. Vérifier aussi en session expirée et compte désactivé.
- PDF/CSV/fiche et suivi : noms des rapports multiples et photos conservés ; mesurer temps/mémoire pour 200 photos. Pas de génération PDF de charge réalisée ici.

## 6. Langues et e-mails
- Navigateur en fr/fr-FR et en en/en-GB, ordre pondéré Accept-Language, langue non supportée et absence d’en-tête ; attendu fr/en et repli français.
- Choix manuel, recharge, nouvelle page, connexion/déconnexion ; cookie durable prioritaire sur navigateur, invalidité d’une valeur ignorée, Secure en HTTPS, cache privé et Content-Language correct.
- Titres, formulaires, catégories/statuts, boutons, messages d’erreur courants et téléchargements ; contenus saisis non traduits. Valider le vrai rendu Twig bureau/mobile.
- Nouvelle création, réponse client, réponse équipe, note interne, changement de statut, affectation, remise en cours automatique : ligne de file par message/destinataire, pas d’auteur ni doublon d’adresse.
- Auteur compte client et auteur utilisateur interne (casse différente), clients multiples de la même société, comptes inactifs/bloqués, adresses invalides ; les notes internes ne notifient aucun contact client.
- Erreur métier/rollback : aucune file ni pièce partielle conservée. Échec SMTP : ticket créé une seule fois, file conservée, tentatives et délai progressif.
- Worker simultané, suppression OT pendant attente e-mail, redémarrage après SMTP accepté avant commit (doublon possible, garantie au moins une fois).
- Transport SMTP LWS réel, auth/TLS/certificat/port, expéditeur, tâche cron effective, délais, SPF/DKIM/DMARC et réception/spam. Mesurer jusqu’à la réception, pas seulement jusqu’à l’acceptation SMTP.
- Vérifier les archives et sauvegardes livrées : aucun secret SMTP. Conserver les secrets exclusivement sur le serveur et en sauvegarde sécurisée autorisée.

## Feu vert production

Seulement après résultats documentés des migrations, transactions, droits/CSRF, uploads, isolation clients, notifications LWS et non-régression des modules. La présence de code et de tests fournis n’est pas une preuve d’exécution réussie.
