# CITRAC PROCESS — V106 cumulative

Cette archive conserve V105 et les correctifs V104/V103. Elle corrige l’enregistrement d’une réunion et ajoute un compte rendu professionnel généré, distinct du PDF chargé manuellement.

## 1. Enregistrement d’une réunion

Trois blocages identifiés dans le code précédent sont corrigés :

- L’absence de destinataires actifs provoquait volontairement l’annulation de la transaction. Désormais la réunion est enregistrée, les inscriptions restent fermées et un avertissement explique comment programmer les invitations ensuite.
- Le champ lieu admettait 180 caractères alors que la colonne PostgreSQL est limitée à 150. Formulaire et validation serveur sont alignés à 150, le titre à 180.
- L’ancienne garde exigeait une authentification complète pour le POST. La création accepte désormais Admin/AQ connecté, y compris avec « Se souvenir de moi », et reste protégée par CSRF et contrôle de rôle.

Les dates du formulaire sont validées strictement : une date inexistante est refusée et le fuseau Africa/Abidjan est explicite. Les données saisies restent affichées en cas d’erreur. Une date de fin antérieure au début est refusée.

La migration Réunions V101 reste un prérequis. Une véritable erreur de base ou de programmation des notifications n’est pas masquée en succès ; elle entraîne un rollback et un message/journal. La cause exacte sur votre serveur n’a pas été confirmée faute de journal de production.

### Invitations après création

Dans le détail, avant l’ouverture initiale des inscriptions, **Programmer les invitations manquantes** utilise les destinataires actifs d’**Envoi Invitation Réunion**. Les invitations existantes ne sont pas recréées, leurs liens, valeurs et rubriques sont préservés. Cette écriture conserve l’exigence d’authentification complète ; une session mémorisée doit se réauthentifier si nécessaire. Les nouveaux courriels sont programmés dans la file existante, pas envoyés directement par cette action.

## 2. Compte rendu professionnel généré (PDF)

Le détail AQ/Admin possède une section indépendante **Compte rendu professionnel généré** :

1. Cliquer **Générer le CR professionnel**.
2. Télécharger le PDF pour relecture.
3. Cliquer **Publier dans Mon espace** après validation.

Le PDF contient : titre, dates, lieu, objet, état de la réunion, présences enregistrées et retards, participants invités dans l’ordre V105, rubriques, valeurs, observations, additifs AQ/Admin, état de validation participant et zone de validation. Les textes longs se poursuivent sur plusieurs pages. Les caractères UTF-8 et accents sont conservés par TCPDF/DejaVu Sans.

Le logo de réunion/officiel disponible est utilisé ; sans logo, le document porte l’en-tête CITRAC sans inventer d’image. Aucun responsable, délai, décision ou conclusion n’est déduit artificiellement. Les données absentes sont signalées.

Le compte rendu est un **instantané** : modifier une contribution ne modifie pas un PDF déjà publié. **Régénérer** remplace uniquement le PDF généré, augmente sa révision et retire sa publication jusqu’à nouvelle relecture. Le bouton de publication vérifie la révision afin de ne pas publier une version régénérée depuis un ancien formulaire. L’ancienne version n’est pas archivée dans cette évolution.

Le PDF chargé manuellement, sa publication et son envoi par courriel restent indépendants et inchangés. La génération V106 ne remplace ni n’envoie ce fichier.

### Téléchargement depuis Mon espace

Un utilisateur ayant une présence rattachée à son compte ouvre **Mes réunions → Détail → Compte rendu généré → Télécharger le CR professionnel PDF**. Le bouton et le téléchargement ne sont disponibles qu’après publication. Le serveur revérifie l’appartenance à la réunion à chaque téléchargement : un autre compte ou une version non publiée est refusé. Réponse en téléchargement, PDF privé, sans cache partagé.

### Conservation et sécurité

Le PDF généré est stocké dans une table privée PostgreSQL sous forme encodée, avec date, auteur, révision, état de publication et empreinte SHA-256. Il n’est pas exposé dans un dossier public. La suppression de la réunion supprime cet instantané par cascade. Les erreurs de génération/stockage préservent le précédent instantané. Limites : 500 pages, 15 Mo.

Admin/AQ peut générer et publier ; après clôture, seul l’Admin peut modifier. Consultation et téléchargement AQ restent possibles. Génération/publication protégées par CSRF, rôle, transaction et verrouillage de réunion.

## 3. Installation

1. Sauvegarder base et fichiers, puis fusionner cette version dans le projet. Conserver les fichiers de configuration `.env*` et les documents publics existants. L’archive ne contient pas de dépendances ni de caches.
2. Installer les dépendances selon votre procédure Composer existante. TCPDF est déjà déclaré dans composer.json/composer.lock ; aucune nouvelle bibliothèque applicative n’est ajoutée.
3. Appliquer les migrations existantes puis la nouvelle `DoctrineMigrations\Version20261211170000` :

```bash
php bin/console doctrine:migrations:migrate --no-interaction
php bin/console cache:clear --env=prod
```

V101 et V105 restent nécessaires aux fonctions de préparation et classement. Si la migration V106 n’est pas appliquée, l’interface explique le prérequis et le PDF chargé fonctionne comme auparavant. Le retour arrière de V106 supprime les instantanés générés : sauvegarder avant toute réversion.

4. Recetter la création avec et sans destinataires, puis le cycle générer/relecture/publier/télécharger sur deux comptes.

## 4. Contrôles locaux

Voir CONTROLES-V106.md. Test autonome de validation des dates :

```bash
php tests/reunion/v106.php
```

Pas de déploiement Symfony/LWS ou de test SMTP réel effectué. Les validations locales ne constituent pas une confirmation du fonctionnement sur votre serveur.
