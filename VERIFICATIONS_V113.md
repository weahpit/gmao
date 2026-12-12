# Vérifications V113 — 12 décembre 2026

## Contrôles locaux réussis

- Analyse syntaxique des **582 fichiers PHP** de la livraison, sous PHP 8.4.28 isolé ; contrôle syntaxique du script public de pagination/positionnement.
- Exécution des vrais services et méthodes PHP V113 avec doublures de Doctrine et repositories :
  - États : six états initiaux disponibles, création d’un état supplémentaire, refus des libellés invalides ou en doublon, validation d’un état libre sur le matériel et journalisation.
  - Conservation des blocages : utilisateur sans gestion, matériel affecté, matériel réformé et choix direct de « Affecté » refusés. Absence de migration : lecture des états historiques conservée, ajout refusé.
  - Rectangle : réduction sans déplacement, calcul exact en centièmes de pourcentage, journal avant/après, conflit de version, limites du plan, taille nulle et plan archivé refusés ; ancien formulaire de déplacement sans dimensions encore accepté en conservant la taille.
  - RH : CITRAC par défaut, IVCAO et Autres enregistrés, valeur invalide refusée ; méthodes réelles de création/modification testées, valeur conservée lors d’une ancienne soumission sans nouveau champ.
  - CV : ordre parent/exécutions/espace/parent, conversion g → kg, aucune valeur zéro artificielle dans l’espace, groupes et longueurs cohérents, options ApexCharts cohérentes.
  - Direction : récapitulatif premier dans le catalogue et premier malgré une ancienne préférence contraire.
- Migration réelle et requête d’ajout d’état capturée exécutées dans **PGlite**, moteur PostgreSQL embarqué : structures existantes à CITRAC, contrainte des trois structures, unicité d’état insensible à la casse, rollback transactionnel.
- Compilation Twig de quinze templates de rendu et de quatre templates supplémentaires concernés (base, tableau Direction, statistiques RH et fiche matériel). Dix pages rendues à partir des vrais templates : états, positionnement, parc, maintenance, réclamations, palettes, liste RH, formulaire RH, fiche RH et navigation commune. Présence des libellés, structure IVCAO sélectionnée, nouvelle colonne et poignée vérifiées.
- Contrôles dans **Chromium** avec le vrai script public : réduction du rectangle à la souris sans saisie de largeur/hauteur, déplacement, redimensionnement au clavier, Échap, réinitialisation, dimensions positives et plan contenu dans une largeur mobile de 390 px.
- Alignement de la ligne RH mesuré dans le navigateur : mêmes hauteurs et même position verticale que les autres onglets de la ligne.
- Rendu du vrai graphique **ApexCharts** à partir des options produites par PHP : colonnes de solde/consommation et espace entre groupes. Le test a utilisé la bibliothèque du CDN déjà référencé par l’application, téléchargée uniquement pour la recette locale ; elle n’est pas ajoutée à la livraison.
- Contrôle visuel des quatre modules, du positionnement, des écrans RH, de la rubrique états, de la navigation et du graphique. Corrections de priorité CSS pour les anciens bandeaux maintenance et palettes. Les couleurs des alertes et actions dangereuses restent ciblées séparément.
- Archive finale comparée fichier par fichier à la source de travail et à la base fournie. Aucun fichier de la base supprimé ; tous les fichiers nouveaux/modifiés sont listés dans `CHANGEMENTS_V113.txt`.

## Limites

La recette utilise des doubles Doctrine et un environnement PHP isolé : elle ne vérifie pas le conteneur Symfony réel, toutes les métadonnées ORM, les listeners, les attributs de sécurité ou la configuration du serveur. Les droits existants restent en place dans les contrôleurs ; effectuer les tests d’accès avec les vrais comptes.

Le SQL a été exécuté dans PGlite avec un schéma minimal, pas sur votre PostgreSQL de production. Le déploiement, la migration sur les données réelles et la concurrence Doctrine doivent être validés sur votre installation.

Les aperçus emploient les vrais templates, les feuilles CSS des modules et Bootstrap, mais une base de test allégée. Ils ne reproduisent pas toutes les surcharges du thème global et de la sidebar. Les anciennes interfaces maintenance ont reçu la densité commune mais n’ont pas toutes été rendues individuellement.

La rubrique structure a été ajoutée aux données du PDF de l’employé ; le générateur PDF de l’application n’a pas été exécuté ici. Les bons et exports existants ne sont pas reconstruits avec le style écran.

Aucune installation Symfony/LWS, connexion PostgreSQL serveur, envoi SMTP/Meta ou recette complète avec les équipements et employés réels n’a été effectuée. La procédure d’installation et la recette finale sur serveur sont dans `INSTALLATION_V113.md`.
