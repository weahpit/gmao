# CITRAC PROCESS — V101 cumulative

Base : V100. Cette archive contient les évolutions cumulatives ; elle est à fusionner avec votre installation existante, pas à utiliser comme remplacement complet.

## Fonctionnement des réunions

1. ADMIN ou le rôle exact `ROLE_RESP_AQ` crée une réunion. Les inscriptions de présence restent fermées (`en_attente`).
2. Les participants sont les destinataires actifs configurés dans **Envoi Invitation Réunion / REU_INVITATION**, dans les notifications existantes. Une création sans destinataire est annulée. Chaque invité reçoit un mail personnel via la file de notifications existante.
3. Au premier accès, le participant définit ses rubriques par défaut : une seule colonne **Rubrique**, 30 maximum, noms non vides et sans doublons. Cinq lignes sont visibles ; « Autres rubriques » développe les lignes supplémentaires. Cette définition est enregistrée une seule fois pour cette adresse email.
4. Après cette première validation, il complète **Valeur** et **Observation** et valide les données de la réunion. À chaque réunion suivante, ses noms de rubriques sont repris ; valeurs et observations repartent à vide. Une valeur est obligatoire pour chaque rubrique. Les validations peuvent être actualisées tant que les inscriptions n'ont jamais été ouvertes.
5. L'ouverture des inscriptions verrouille définitivement la saisie participant pour cette réunion, même si la session de présence est ensuite rouverte. L'ouverture reste une action explicite de l'AQ/Admin : elle n'attend pas automatiquement toutes les validations.
6. « Fermer les inscriptions · Relecture » arrête les inscriptions de présence et permet les corrections et additifs AQ/Admin. Les additifs sont séparés des observations participant ; les corrections sont horodatées et reliées au compte AQ/Admin. Les révisions évitent l'écrasement d'une saisie concurrente.
7. Après clôture, l'AQ consulte seulement ; seul l'ADMIN peut modifier, charger, publier/envoyer un compte rendu, partager sur WhatsApp ou supprimer. Les commandes d'écriture sont masquées pour l'AQ et les contrôles serveur restent appliqués. Les lectures, fichiers autorisés et exports restent accessibles à AQ/Admin.

Les anciennes réunions restent sans invitations V101 et ne sont pas converties automatiquement. Les rubriques et leur historique sont distincts de l'inscription/signature de présence. Les emails sont l'identité du profil de rubriques ; un changement d'adresse constitue un nouveau profil. Les rubriques par défaut ne sont pas renommables dans cette version.

## Emails, présence et WhatsApp

Le mail contient un tableau d'aperçu et un bouton vers une page personnelle confidentielle. Les formulaires directement dans un email ne sont pas utilisés : leur fonctionnement varie selon les messageries. La validation s'effectue dans CITRAC, sans compte participant, par jeton aléatoire conservé sous forme hachée dans les invitations. Le lien ne doit pas être transféré. Il expire au plus tôt après 90 jours ou 30 jours après la date de début prévue ; ouverture/clôture ferment l'édition indépendamment de cette expiration.

Les modèles HTML et texte sont intégrés à l'envoi REU_INVITATION existant. L'origine HTTPS reste celle déjà définie par l'application ; la vérifier sur votre domaine réel. La configuration SMTP, les commandes d'envoi et le cron existants ne sont pas remplacés. WhatsApp ouvre un message avec le lien de présence et le code d'accès : l'utilisateur confirme lui-même l'envoi ; ce n'est pas un envoi automatisé ni un remplacement du mail personnel de rubriques.

## Documents et diaporama cacao

Vue AQ/Admin : « Rubriques, corrections et documents ». Chargement PDF, PNG et JPEG, 15 Mo maximum ; validation extension + type réel. Les nouveaux fichiers sont stockés hors de `public/` et servis après contrôle d'accès. L'AQ/Admin peut charger des documents avant clôture ; seul l'ADMIN après clôture. Les corrections de lignes, elles, sont limitées à Relecture, puis ADMIN après clôture.

Le diaporama `.ppsx` est produit sur le serveur PHP à partir du thème cacao inclus. Il reprend participant, rubrique, valeur, observation et additif ; les textes longs sont répartis sur des pages supplémentaires sans perte de contenu des champs. Un participant sans rubriques est signalé. Le titre de réunion affiché est limité à 180 caractères. Limite : 500 diapositives ; au-delà, message demandant de réduire le contenu. Les documents PDF/image chargés ne sont pas automatiquement incorporés dans les slides.

**Logo officiel non fourni dans les sources : chargez une image PNG/JPEG et cochez « Utiliser cette image comme logo de la société ».** Le serveur cherche aussi les logos existants `public/images/CITRAC.png` ou `public/images/logo.png`. Sans logo disponible, l'export est refusé avec un message explicite. Aucun logo fictif n'est livré comme logo de la société.

## Installation et prérequis

1. Sauvegarder fichiers et base, puis tester en préproduction. Fusionner le dossier `CitracGmao_V101` sans supprimer vos fichiers existants. Conserver `config/`, `vendor/`, `bin/`, les uploads, les données et vos fichiers `.env*`. L'archive source ne contient pas ces composants locaux ; elle n'est pas un projet Symfony autonome complet.
2. PHP 8.4 selon le projet ; vérifier PHP ZIP, mbstring et fileinfo. Donner au compte PHP l'accès en écriture à `data/reunions/v101/` et `var/reunions-v101/`. Les limites PHP/web d'upload doivent autoriser les 15 Mo annoncés. Servir uniquement le dossier `public/` comme racine web.
3. Avec les prérequis V99/V100 et les migrations historiques déjà appliqués, exécuter :
   ```bash
   php bin/console doctrine:migrations:status --env=prod
   php bin/console doctrine:migrations:migrate --no-interaction --env=prod
   php bin/console cache:clear --env=prod
   php bin/console cache:warmup --env=prod
   ```
   Nouvelle migration : `DoctrineMigrations\Version20261211120000`. Elle ajoute les deux indicateurs à `public.reunion`, les profils, invitations et documents, ainsi que les triggers du journal V99 lorsque sa fonction existe. Elle est destinée à Doctrine (une seule application), pas à être rejouée manuellement.
4. Vérifier la sécurité locale, car `config/` n'est pas dans les sources. Si une règle générale protège `/admin` par ADMIN seul, ajouter **avant** cette règle la règle des réunions :
   ```yaml
   - { path: '^/admin/reunions(?:/|$)', roles: [ROLE_ADMIN, ROLE_RESP_AQ] }
   ```
   Le parcours public existant `/presence` doit laisser accéder aux liens `/presence/rubriques/...` sans connexion ; les contrôles de jeton sont effectués dans le parcours participant. Ne pas ouvrir les autres routes administrateur. Vérifier aussi les éventuels contrôles d'authentification locaux : la lecture AQ/Admin exige une session reconnue, les écritures une authentification complète.
5. Attribuer le rôle exact `ROLE_RESP_AQ` au compte concerné, sans supposer que QUALITE, DG ou RH en héritent. Vérifier que votre formulaire local d'attribution des rôles accepte ce rôle. Le menu réunions est désormais limité aux ADMIN/AQ.
6. Activer REU_INVITATION et choisir ses destinataires dans la configuration existante des notifications. Vérifier le domaine des liens, les accès, les délais de la file d'envoi et les comptes destinataires. Chaque nouvelle réunion fige sa liste d'invités au moment de la création.
7. Sur l'installation complète :
   ```bash
   php bin/console lint:twig templates --env=prod
   php bin/console lint:container --env=prod
   php bin/console debug:router --env=prod
   ```
   Vérifier notamment les routes `app_admin_reunions_whatsapp`, `reu_rubriques_personnelles`, `reu_rubriques_direction`, `reu_rubriques_ppsx` et `reu_rubriques_document`.
8. Suivre la recette ci-dessous. Ne pas considérer les contrôles isolés comme une validation de votre installation LWS/Symfony/SMTP.

## Recette de préproduction

- ADMIN puis AQ : création fermée ; création sans destinataire refusée ; une invitation distincte par adresse, liens reçus et accessibles.
- Premier invité : noms seuls, validation, puis valeurs/observations. Deuxième réunion : noms repris et valeurs vides. Doublons/longueurs/champs incomplets refusés ; conflit de révision signalé.
- Ouvrir : inscription de présence possible avec le code ; POST participant désormais refusé. Fermer vers Relecture : inscription de présence arrêtée, corrections et additifs AQ/Admin possibles.
- Clôturer : POST de correction/document/compte-rendu/publication/envoi/suppression/WhatsApp AQ refusé ; ADMIN autorisé. Autre rôle refusé aux routes de direction. Vérifier vos règles `access_control` avec les vrais comptes.
- Charger logo officiel et fichier ; téléchargement protégé ; exporter PPSX, ouvrir dans PowerPoint et vérifier données, caractères accentués, logo et pages longues.
- Vérifier journal d'activité et masquage des données privées. Vérifier envois SMTP réels et erreurs de la file.
- Sauvegarder les nouveaux documents privés avec la base ; protéger aussi les anciens fichiers de compte rendu/signatures selon votre configuration web existante. À la suppression d'une réunion, la base efface les invitations/documents liés et le code tente le nettoyage physique après validation de la suppression ; un échec de nettoyage disque doit être géré par l'exploitation.

Voir `CONTROLES-V101.md` et `MANIFESTE-V101.json` pour les contrôles réellement exécutés et les limites.
