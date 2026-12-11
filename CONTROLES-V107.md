# Contrôles V107

- Analyse syntaxique PHP 8.4.28 : 574 sources/tests.
- Service réel de transition : ouverture Admin/AQ via authentification mémorisée, statut ouvert, verrouillage des rubriques, fermeture vers Relecture et réouverture sans déverrouillage, retour vers Préparation interdit, utilisateur ordinaire et AQ après clôture refusés ; autres écritures toujours soumises à authentification complète.
- Véritable contrôleur d’ouverture avec doubles : retour au détail, CSRF avant mutation, erreurs de workflow explicites, erreur de base simulée journalisée et retour 303 sans succès.
- Service réel du bloc de réunions avec repository doublé : 10 titres distincts, projection des champs utiles, état vide, compte bloqué sans lecture de données. Les requêtes de membership sont celles du repository V104 préservé.
- Véritable template Twig du bloc : titres en liens de détail, date/lieu/statut, accès à l’historique, échappement, états vide/erreur. Intégration du bloc dans le gadget et dans les autres tableaux de bord vérifiée structurellement.
- Chromium sur le rendu du vrai bloc : liens présents, affichages ordinateur/mobile, absence de débordement horizontal. Revue visuelle des deux captures : aucun chevauchement/clipping ou texte illisible. Les styles de démonstration encadrant ce bloc sont représentatifs, pas un tableau de bord Symfony exécuté.
- Régression V104/V106 de contrôleurs/services : notifications, inscription, historique, téléchargement privé et appartenance, création sans destinataire, dates et maintien de saisie, suppression Admin et transaction/fichiers.
- Régression V102/V103/V105/V106 : textes longs et pagination, workflow et rôles, couverture et export PPTX/PPSX natif/repli, classement/période de production, PDF TCPDF réel et publication/revision/rollback/intégrité.
- Archive cumulative réouverte : intégrité ZIP, empreintes et conservation des fichiers V106 non modifiés ; configuration privée, dépendances et caches exclus.

## Limites

Pas de conteneur Symfony complet, de DQL Doctrine ou de serveur LWS exécuté. Contrôleurs/repositories utilisent des doubles pour les scénarios locaux ; la compilation complète du conteneur/dashboard n’a pas été faite. Aucun journal de production fourni ne confirme la cause exacte du refus d’ouverture. Pas de nouvel essai SMTP. Les PDF de régression sont contrôlés par les tests natifs antérieurs, pas par une nouvelle revue visuelle exhaustive.
