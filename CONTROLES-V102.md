# Contrôles V102 — 11 décembre 2026

## Contrôles exécutés

1. **Base actualisée conservée** : comparaison de chaque fichier livré avec le projet `CitracGmao.zip` fourni ; liste des changements et ajouts dans le manifeste. Les fichiers `.env*` sont exclus de la livraison. Aucun fichier métier de la base actualisée n’est supprimé.
2. **Syntaxe PHP** : 558 fichiers du dossier `src/` analysés avec PHP 8.4.28 (`TOKEN_PARSE`) sans erreur détectée.
3. **Export PPSX réel** : exécution de l’exporteur PHP avec ZIP natif, puis avec la solution portable forcée. ZIP valide, XML lisibles, six slides, textes attendus et logo incorporé vérifiés. Les contenus décompressés des deux exports sont identiques. Le logo est une image de test non officielle et n’est pas inclus dans l’application livrée.
4. **Échecs d’export** : thème retiré temporairement → refus explicite et absence de fichier temporaire abandonné ; logo inexistant → erreur métier explicite. Test de lecture/réécriture ZIP portable et conservation exacte des entrées.
5. **Compatibilité visuelle PPSX** : ouverture de l’export portable dans LibreOffice Impress et conversion de contrôle en PDF ; inspection des six slides, sans défaut critique observé sur les données de démonstration. Aucun test Microsoft PowerPoint.
6. **Workflow V101 conservé** : vrais services PHP exécutés avec doubles Doctrine/sécurité/notifications. Défauts personnels, validation des valeurs, refus de révision périmée, gel après ouverture, Relecture et additifs, refus AQ après clôture et correction ADMIN contrôlés.
7. **PostgreSQL isolé** : migration V101 et écritures SQL des services, valeurs JSON, révisions, triggers d’audit, masquage des contenus/email, cascade et rollback vérifiés.
8. **Réclamations** : rendu des vrais templates Liste/Layout avec héritage simulé pour la base et fonction importmap validant les clés de configuration. L’ancien point d’entrée `v` produit un échec ; le point d’entrée corrigé permet le rendu. Les fichiers de ressources du point d’entrée sont présents. Contrôle PHP de schéma complet puis colonne V87 manquante : installation refusée avant la liste métier.
9. **Statistiques RH** : les huit requêtes existantes exécutées sur PostgreSQL isolé, avec contrôle des dates, chevauchements, comptes et absence de données sensibles. Le service de graphiques est exécuté en PHP : totaux, largeur relative des barres et distinction null/zéro testés.
10. **Messages Symfony** : vrai subscriber exécuté avec doubles d’événement et de journal. Référence/heure, type d’exception, chaîne de causes, messages sûrs et corrélation au journal vérifiés ; aucune reproduction de secrets dans les attributs destinés à la page. Pas de duplication pour une sous-requête.
11. **Rendus Twig JavaScript** : 11 cartes RH, 13 séries SVG pour les quatre graphiques des données de test, bloc indisponible, panneaux participant, tableaux SM, encadré Symfony, liste Réclamations et échappement des contenus contrôlés.
12. **Chromium** : contrôles SM mesurés à 31 px ; six couleurs distinctes des cartes ; graphiques présents ; détails indépendants et commande clavier ; police des cellules invitations à 13 px ; messages Symfony lisibles ; aucun débordement horizontal de page sur les vues RH, invitations et erreurs en mobile. Le tableau invitations se défile à l’intérieur du panneau.
13. **Inspection visuelle** : vues RH ordinateur/mobile, invitations ordinateur/mobile, erreur 500 ordinateur/mobile, réclamations, RH indisponible et les six slides. Pas de défaut critique de recouvrement, contenu absent ou illisibilité observé sur ces rendus de démonstration.
14. **Configuration** : 25 fichiers YAML de `config/` chargés par un parseur YAML ; règle publique de jeton personnel restreinte ajoutée avant le refus général.
15. **Livraison** : ZIP final rouvert, intégrité et empreintes SHA-256 du manifeste vérifiées, ainsi que la présence du thème cacao et des nouvelles ressources.

## Limites / non exécutés

- Aucun journal d’erreur de votre serveur n’est fourni. Les défauts de ressources/point d’entrée sont confirmés dans les sources, pas comme cause exclusive des deux erreurs sur votre installation.
- Aucun démarrage complet Symfony : `vendor/` et `bin/` sont absents du projet transmis. Pas de `lint:container`, de `lint:twig` avec Twig PHP, de compilation AssetMapper ou de test HTTP Symfony complet ici.
- Les rendus de page utilisent les vrais templates corrigés mais une base de test simplifiée ; le résultat dans votre mise en page complète doit être vérifié après installation.
- Les tests Doctrine/sécurité et schéma Réclamations utilisent des doubles ; les tests SQL utilisent PostgreSQL isolé, pas votre base ni votre serveur.
- Aucun déploiement LWS, SMTP réel, test WhatsApp ou validation Microsoft PowerPoint.
- Aucun stress test concurrent, gros fichier à limite mémoire ou test réel de permissions du compte PHP de production.
- Le tableau RH conserve les définitions métier et droits existants. Aucune donnée de démonstration n’est insérée dans les migrations ou l’application livrée.

**Conclusion : corrections de sources finalisées et contrôlées en environnement isolé ; recette sur votre installation nécessaire avant production.**
