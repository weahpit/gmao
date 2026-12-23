# CitracGMAO — Configuration Firebase serveur V150

Le compte de service fourni a été contrôlé :

- type : `service_account` ;
- projet : `citrac-process` ;
- compte : `firebase-adminsdk-fbsvc@citrac-process.iam.gserviceaccount.com` ;
- clé privée présente et lisible ;
- le projet correspond bien au `google-services.json` de l'application mobile.

Le contenu de la clé privée n'est volontairement pas recopié dans cette archive : elle est déjà dans votre fichier téléchargé.

## 1. Placer le compte de service sur le serveur

Déposer le fichier fourni **hors du dossier `public/`**, par exemple :

```text
config/firebase/citrac-process-firebase-adminsdk-fbsvc-ab0a7fc8a2.json
```

Ne pas le placer dans `public/`, ne pas le versionner dans Git, et limiter ses permissions de lecture au compte d'exécution PHP.

## 2. Configurer `.env.local` à la racine Symfony

Ajouter :

```dotenv
CITRAC_FCM_PROJECT_ID=citrac-process
CITRAC_FCM_COMPTE_SERVICE=/chemin/absolu/du/projet/config/firebase/citrac-process-firebase-adminsdk-fbsvc-ab0a7fc8a2.json
```

Si l'hébergement mutualisé ne permet pas de sortir le fichier du dossier public, utiliser plutôt le JSON encodé en base64 dans `CITRAC_FCM_COMPTE_SERVICE`. Le code accepte aussi le JSON brut ou le base64 (voir `src/Service/Chat/NotificationPush.php`).

## 3. Vérifier Google Cloud / Firebase

Dans la console Firebase du projet `citrac-process` :

1. vérifier que **Cloud Messaging** est activé ;
2. dans Google Cloud Console, vérifier que l'API **Firebase Cloud Messaging API (V1)** est activée ;
3. vérifier que le compte de service possède les droits d'envoi FCM (le compte `firebase-adminsdk` par défaut convient).

## 4. Vider le cache et tester

```bash
php bin/console cache:clear --env=prod
```

Puis vérifier qu'un jeton d'appareil est enregistré après connexion mobile :

```sql
SELECT token, plateforme, updated_at
FROM mobile_push_token
ORDER BY updated_at DESC
LIMIT 5;
```

Envoyer un message depuis un autre compte, application mobile en arrière-plan puis fermée. La notification doit apparaître dans la barre du téléphone.

## En cas de problème

Consulter le journal :

```bash
grep -n "Push FCM" var/log/prod.log | tail -30
```

Les messages indiquent si la configuration est absente, si le compte de service est illisible ou si Firebase refuse l'envoi.

## Contrôles

La cohérence du compte de service et du projet a été vérifiée à partir des fichiers fournis. Aucun envoi Firebase réel n'a été effectué dans l'environnement de préparation ; la réception sur le téléphone reste à confirmer après déploiement.
