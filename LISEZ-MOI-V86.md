# CITRAC GMAO — V86 cumulative sur l’archive V85 fournie

## Périmètre et installation par fusion

Cette livraison conserve les fichiers applicatifs fournis de V85 et ajoute les évolutions ci-dessous. **Il s’agit d’une mise à jour cumulative, pas d’une installation Symfony autonome.** Le ZIP source ne contient ni `config/`, ni `bin/console`, ni `vendor/`, ni les ressources `public/` citées dans le manifeste historique V85. Ces éléments ne peuvent pas être reconstitués à partir d’un manifeste : conservez ceux de votre serveur. Ne remplacez pas entièrement `public/` et ne supprimez aucun module, aucune donnée, aucun fichier privé ni aucune configuration existante.

Les quatre fichiers d’environnement de la source (`.env`, `.env.dev`, `.env.test`, `.env.local.php`) sont volontairement exclus de V86. Aucun identifiant SMTP n’est fourni. Les notices et contrôles V85 et antérieurs restent des documents historiques : leurs résultats ne sont pas présentés comme des tests V86 réexécutés.

## Évolutions

1. **Locaux informatiques :** sélection parmi les secteurs déjà enregistrés ; champ facultatif pour créer un nouveau libellé. Un secteur existant reste conservé. Le déplacement sur le plan et sa validation V85 restent inchangés.
2. **Matériel :** champs CPU, RAM, OS, domaine, disque dur/SSD, stockés séparément, affichés dans la fiche et journalisés. Ils sont disponibles notamment pour fixes, portables et tablettes. Nouvelle catégorie TABLETTE ; les anciens matériels TELEPHONE (téléphone/tablette) ne sont pas recatégorisés automatiquement. Le texte de caractéristiques existant est conservé, sans extraction approximative ni inventaire inventé.
3. **Suppression d’un OT d’embarquement :** depuis le suivi documentaire, administrateur authentifié uniquement, confirmation exacte `SUPPRIMER <numéro OT>` et CSRF. Aperçu des impacts, nouvelle vérification sous verrou, restitution des poids et sacs enregistrés, libération des imputations de formules/CV sans effacer les référentiels partagés. Suppression du suivi, documents associés, photos, rapports, réclamations et pièces jointes liées. Un dossier embarqué/remis, un historique incomplet/incohérent, une restitution excessive ou une dépendance non prise en charge bloque l’opération. Les ordres d’intervention du module maintenance restent conservés : ici OT désigne le numéro OT des dossiers d’embarquement.
4. **Photos :** 200 au total par dossier, photos historiques comprises ; 20 fichiers maximum dans un envoi de gestion de dossier, tous types réunis. Conversion privée JPEG inférieure à 200 Ko, contrôles de taille/MIME et nettoyage sur rollback conservés. L’ancienne API photo exige maintenant POST, authentification, habilitation et CSRF ; elle utilise le même stockage privé contrôlé. Les anciens clients sans jeton doivent passer par la gestion du dossier ou être adaptés.
5. **Rapports d’empotage :** liste de 50 fichiers maximum, ajout par lots de 20 au maximum (sous le plafond global d’envoi), retrait explicite et téléchargement individuel. Le rapport historique reste accessible ; les champs simples sont conservés pour compatibilité. Un champ vide ne supprime rien. Les listes de rapports et photos sont comparées après verrouillage pour refuser une modification concurrente au lieu d’écraser un ajout.
6. **Portail client :** français et anglais ; négociation du navigateur à défaut de choix, y compris préférences régionales, puis préférence manuelle mémorisée un an dans un cookie HttpOnly/SameSite. Choix accessible sans JavaScript. Les interfaces internes restent en français. Les libellés du portail sont traduits ; les contenus métier saisis, noms et certaines erreurs techniques détaillées restent dans leur langue d’origine.
7. **Messages :** plusieurs pièces jointes privées, 20 par message et 20 Mo par fichier, mêmes types MIME autorisés qu’auparavant. Conservation des anciennes pièces jointes simples, téléchargement par index et contrôle de l’appartenance au client ; aucune note interne ni fichier interne accessible au portail.
8. **E-mails :** chaque message créé par le service de réclamations (création, réponse, statut, affectation et événement automatique) est inscrit dans une file PostgreSQL dans la même transaction. Destinataires : contacts clients actifs du dossier pour un message public, collaborateurs actifs habilités et éventuelles adresses internes configurées. Une note interne ne notifie pas les contacts clients. L’auteur réel est exclu par adresse normalisée, sans doublons. Le message automatique de remise en cours peut donc générer une notification supplémentaire distincte. Les e-mails ne contiennent ni pièces jointes ni texte confidentiel, seulement une invitation bilingue à consulter le ticket. Les autres chats/modules et la transmission documentaire hors application ne changent pas.

## Déploiement PHP/PostgreSQL

1. Sauvegarder la base, le code et tous les fichiers privés ; tester une restauration. Faire la recette sur une copie, idéalement avec boîtes e-mail de test.
2. Fusionner l’archive sans écraser les configurations, secrets, dépendances et ressources absentes. Vérifier que l’auto-enregistrement des services `App\\` avec autowire/autoconfigure est actif, notamment pour `src/EventSubscriber`, `src/Twig` et `src/Command` ; ne pas exclure ces nouvelles classes.
3. Vérifier les versions **réellement verrouillées** dans `composer.lock` et les dépendances installées : la déclaration source est PHP >= 8.4 avec Symfony 8.1. Ne pas supposer que PHP 8.4 suffit à toutes les dépendances. Exécuter `composer check-platform-reqs` et ne pas lancer un `composer update` non maîtrisé.
4. Vérifier les migrations existantes avec `php bin/console doctrine:migrations:status --env=prod`. Installer les versions antérieures manquantes avant V86. Nouvelle migration : `DoctrineMigrations\\Version20261207200000`, additive et transactionnelle PostgreSQL. Prévisualiser avec `php bin/console doctrine:migrations:migrate --dry-run --env=prod`, puis appliquer avec `php bin/console doctrine:migrations:migrate --env=prod` après sauvegarde. Elle ajoute cinq champs matériel, deux listes JSON, une file e-mail et un journal de suppression/nettoyage. Pas de migration destructive ni de retour arrière automatique : restauration planifiée si nécessaire.
5. Exécuter `php bin/console lint:container --env=prod`, `php bin/console lint:twig templates --env=prod`, `php bin/console doctrine:schema:validate --env=prod` (ne pas utiliser schema:update --force), puis vider le cache selon votre procédure.
6. Vérifier les extensions PHP : PDO PostgreSQL, mbstring, fileinfo, GD JPEG/PNG/WEBP, ZIP et celles demandées par Composer ; EXIF pour l’orientation JPEG. Vérifier droits d’écriture et sauvegarde des stockages privés existants.
7. Sur PHP/LWS, choisir `upload_max_filesize` >= 20M, un `post_max_size` et plafond HTTP/proxy adaptés aux envois autorisés. Un envoi de 20 documents de 20 Mo peut approcher 400 Mo : prévoir par exemple 420M, ou un plafond plus bas clairement annoncé aux utilisateurs. Prévoir mémoire et délais adaptés aux images 24 MP. **Pour tester les refus sans troncature silencieuse de PHP, configurer max_file_uploads à 100** ; l’application refuse elle-même au-delà de 20 dans les parcours V86. Un plafond PHP de 20 peut tronquer un envoi de 21 avant le contrôle applicatif : ne pas considérer ce cas comme validé sans recette. Les uploads trop grands ou interrompus doivent être testés réellement.

## SMTP LWS — configuration exclusivement sur le serveur

Créer/configurer dans le panneau LWS une boîte d’expédition et utiliser le serveur SMTP, le port et la sécurité indiqués pour cette boîte. Ne pas deviner l’hôte à partir du nom du site. Configurer les variables suivantes uniquement dans l’environnement serveur ou dans un fichier local de secrets non distribué :

- `MAILER_DSN` : transport SMTP Symfony LWS avec authentification, TLS et validation des certificats. Encoder les caractères spéciaux des identifiants dans le DSN. Ne pas désactiver la validation TLS.
- `RECLAMATIONS_MAIL_FROM` : adresse d’expédition autorisée par LWS.
- `RECLAMATIONS_NOTIFY_TO` : facultatif, adresses **internes** supplémentaires séparées par virgule, point-virgule ou espace ; ne pas y placer des contacts d’autres clients.

Vérifier dans la configuration mailer déjà présente que `framework.mailer.dsn` pointe sur `%env(MAILER_DSN)%`. Un exemple de configuration sans secret se trouve dans `docs/exemples/mailer-v86.yaml` ; fusionner la ligne nécessaire, ne pas remplacer votre configuration entière. Le worker utilise directement le transport synchrone : un simple dépôt dans Messenger ne doit pas être comptabilisé comme un envoi SMTP.

Configurer une tâche planifiée LWS exécutant, avec le PHP adapté et depuis l’application :

```
php bin/console app:reclamations:envoyer-notifications --env=prod --limit=50
```

À exécuter chaque minute si l’offre le permet, sinon à la fréquence disponible. La notification est automatique mais différée de cette fréquence. Sur échec : nouvelle tentative avec délai progressif plafonné ; consulter `public.reclamation_mail_v86` et surveiller les lignes en attente. Aucune exception SMTP détaillée ni mot de passe n’est enregistré dans cette file. `FOR UPDATE SKIP LOCKED` protège les workers simultanés. La livraison est **au moins une fois**, pas exactement une fois : une interruption après acceptation SMTP et avant commit peut produire un doublon lors de la reprise. Une réponse SMTP réussie ne prouve pas la réception finale.

Tester SMTP/TLS, expéditeur, contacts, exclusion de l’auteur, notes internes, erreurs/reprise, puis SPF/DKIM/DMARC, réception et classement spam. Ne jamais envoyer l’archive avec les secrets ajoutés. Si les identifiants présents dans l’ancienne archive ont été partagés hors du cercle autorisé, les renouveler.

## Nettoyage après suppression OT

Le SQL et les stocks sont validés **avant** l’effacement physique. Les chemins et références partagées sont contrôlés. Un fichier partagé ou non effaçable reste recensé dans `public.ot_suppression_v86` ; aucune réussite complète de nettoyage n’est annoncée dans ce cas. Retenter avec :

```
php bin/console app:ot:nettoyer-fichiers --env=prod --limit=20
```

Les fichiers des formules/CV partagés ne sont pas supprimés. Les documents déjà retirés d’un dossier avant V86, dont le lien a été mis à NULL sans journal durable dans le code précédent, ne peuvent pas être attribués avec certitude à cet OT : ils sont préservés et doivent faire l’objet d’un rapprochement manuel, jamais d’une purge globale.

## Vérifications : ce qui est fait et ce qui ne l’est pas

Voir `CONTROLES-V86.json` pour les comptages de cette exécution et `RECETTE-PHP-POSTGRESQL-V86.md` pour les parcours détaillés.

**Réalisé ici :** inventaire du ZIP source et de ses absences, comparaison des fichiers V85/V86 par SHA-256, vérification des migrations historiques inchangées, analyse syntaxique structurelle des fichiers PHP avec un parseur PHP (sans interpréteur), contrôles structurels ciblés des Twig modifiés, assertions statiques des plafonds, branchements et protections, inspection des chemins de téléchargement et des transactions, exclusion des fichiers d’environnement et recherche de DSN avec identifiants, réouverture du ZIP final et contrôle CRC. Huit tests PHPUnit sont fournis.

**Non exécuté ici :** `php -l`, interprétation PHP, résolution du conteneur Symfony, vrai rendu/lint Twig, tests PHPUnit, requêtes/migrations/transactions PostgreSQL, requêtes HTTP de droits/CSRF, conversion réelle des images, navigateurs/cookies réels, e-mails LWS, cron, réception et déploiement. Aucun PHP, Composer ou PostgreSQL opérationnel n’est disponible dans cet environnement. L’analyse syntaxique ne remplace pas ces validations. **V86 n’est pas déclarée validée en production.**
