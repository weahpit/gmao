# CITRAC GMAO — V91.1

## Mise à jour demandée
- Modèles des **17 rubriques** détaillés : objet, contexte métier, informations de référence, actions attendues, pièces jointes et précautions de lecture.
- Page : **en-têtes de tableaux gris**, **pastilles Choices bleues**, options disponibles bleu clair et sélection/survol bleu.
- Titre principal renforcé : 34 px sur ordinateur, graisse 800, texte anthracite et repère bleu. Sur écran étroit : 27 px. Titres des cinq sections également renforcés.
- « Voir le modèle e-mail détaillé » affiche le contenu intégral ainsi que l’objectif, les pièces jointes et la signification des variables.

## Modèles
Le document `docs/MODELES-EMAIL-V91_1.md` détaille les 17 modèles, regroupés par rubrique. Les mêmes contenus sont utilisés par la page, les messages de test et les envois métier. Les variables restent compatibles avec les événements V91 ; aucune information fictive n’est ajoutée aux envois. Les modèles sont consultables, pas éditables depuis la page.

La réception DA précise le moment configuré : après enregistrement ou après validation DG. Elle n’est pas une confirmation de réception physique des marchandises.

## Installation cumulative
Cette archive conserve les fonctions V91, V90, V89 et V88.1. Fusionner avec l’application existante sans supprimer les anciens fichiers publics, dépendances ou configurations. Cette archive n’est pas une installation autonome.

**Aucune nouvelle migration n’est ajoutée en V91.1.** Si V91 est déjà installée et ses migrations appliquées, fusionner les fichiers puis vider le cache :

```bash
php bin/console cache:clear --env=prod
php bin/console lint:container --env=prod
php bin/console lint:twig templates/admin/notifications/programmation.html.twig
```

Recharger ensuite la page avec Ctrl+F5 pour récupérer le nouveau style. Si V91 n’est pas encore installée, suivre d’abord `LISEZ-MOI-V91.md` pour les migrations et la planification des rapports et envois.

## Vérifications
- Syntaxe des fichiers PHP modifiés analysée avec un parseur compatible PHP 8.4 ; aucune exécution PHP.
- 17 modèles et descriptions présents ; variables vérifiées contre celles alimentées par les événements V91.
- 4 scénarios de rendu Twig : formulaire normal, sauvegarde invalide conservée, état indisponible, noms échappés.
- Navigateur sur données de démonstration : recherche, ajout et retrait Choices, pas de débordement horizontal à 1440 px et 390 px.
- Couleurs calculées vérifiées : en-têtes #e5e7eb, pastilles #1565c0 ; titre ordinateur 34 px / graisse 800.
- Inspection des cinq sections, du titre et du modèle d’invitation sur mobile.
- Archive cumulative contrôlée, sans suppression des fichiers V91.

**À valider sur le serveur :** conteneur Symfony réel, rendu avec le thème complet installé, envois SMTP, réception des e-mails et génération des rapports PDF. Les aperçus contrôlés ici reposent sur un formulaire de démonstration, pas sur votre instance de production.
