# Contrôles locaux V108

## Effectués

- Analyse syntaxique PHP 8.4.28 : 576 sources/tests.
- Exécution du véritable service de correction avec doubles de base/sécurité : première et seconde correction préservent la contribution initiale ; normalisation distingue origine connue, ancienne fiche corrigée inconnue et fiche non corrigée.
- Véritable service d’ordre : enregistrement avec authentification mémorisée, rangs et suppression du rang ; régression V105 (plage, liste, migration, restrictions de clôture et rollback). Base isolée PGlite : SQL PostgreSQL UPSERT crée un profil absent, actualise un profil existant et permet NULL ; contraintes, migrations V101/V105 et filtres de production contrôlés.
- Véritable service de CR avec TCPDF réel : génération/publication avec authentification mémorisée, version/retrait de publication à la régénération, conflits, échec transactionnel, intégrité du PDF et contrôle de clôture.
- PDF réel deux pages : extraction vérifiée pour la valeur initiale, la valeur corrigée, les observations, l’additif et l’avertissement historique. Repli sans définition de police DejaVu et logo inexistant exécuté ; extraction des mêmes contenus vérifiée.
- Revue visuelle des deux pages du PDF complet : pas de chevauchement, contenu manquant, clipping ou texte illisible. Le PDF de repli est contrôlé par extraction, sans revue visuelle supplémentaire.
- Régression V107 : transitions Admin/AQ mémorisées, verrouillage, ouverture/fermeture et tableau de bord limité aux réunions du compte. Contrôleur réel d’ouverture testé avec doubles (CSRF, redirection et gestion des erreurs).
- Régression V104/V106 des contrôleurs, repository et services avec doubles : notifications, lecture privée/appartenance, création sans destinataire et maintien de saisie, suppression transactionnelle, téléchargement du CR publié.
- Régression V102/V103/V105 : exports PPTX/PPSX natifs et repli, couverture, textes longs/pagination et services RH.
- Archive réouverte, contrôle CRC et SHA-256 des fichiers ajoutés/modifiés. Aucun fichier V107 supprimé. Configuration privée, dépendances et caches exclus.

## Limites

Pas de conteneur Symfony complet compilé, de serveur LWS exécuté, de session navigateur sur votre application ou de test SMTP réel. Les contrôleurs spécifiques V108 d’ordre et de génération ont été vérifiés structurellement/syntaxiquement ; leurs branches complètes ne sont pas couvertes par un nouveau test HTTP. Les services correspondants sont exécutés avec doubles ; le SQL UPSERT est aussi exécuté dans PostgreSQL isolé. Les modifications Twig de correction sont vérifiées structurellement, sans rendu Symfony complet. Aucun journal de production n’a confirmé la cause de votre échec de génération. Une recette sur votre serveur reste nécessaire.
