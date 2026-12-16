# Magasinage de lots — Version 122

## À quoi sert ce module

Le menu **Production → Magasinage de lots** cartographie chaque magasin de lots (Fèves, Masse, Beurre, Tourteaux) sous forme d'un plan délimité, sur lequel on dessine des casiers nommés (A1, A2, … P10).

Chaque casier indique en un coup d'œil :

- **en vert doux** : le casier contient un lot — nom du casier, numéro de lot et poids disponible ;
- **en rouge clair** : le casier est libre — seul le nom du casier est affiché.

Survolez un casier occupé pour ouvrir l'aperçu du lot (produit, qualité, campagne, propriétaire, poids net, nombre de sacs) accompagné de son historique de placements, déplacements et retraits.

## Mise en route

1. Appliquer la migration fournie (elle crée le plan, les casiers et le journal des mouvements, avec les contraintes d'unicité).
2. Ouvrir **Production → Magasinage de lots** : un plan est créé automatiquement au premier accès pour chaque magasin de type Fèves, Masse, Beurre ou Tourteaux.
3. Dessiner les casiers avec le bouton **Nouveau casier**, puis les positionner à la souris.

Si la migration n'a pas encore été appliquée, un écran d'installation explicite s'affiche au lieu d'une erreur.

## Manipulations du plan

- **Déplacer un casier** : le faire glisser, ou saisir ses coordonnées dans le panneau de droite. Le plan s'enregistre automatiquement (position en pourcentage, donc indépendante de la taille de l'écran).
- **Redimensionner un casier** : poignée en bas à droite, ou champs largeur/hauteur. Les dimensions restent dans les limites du plan.
- **Déplacer un lot** : glisser un casier occupé sur un casier libre (ou choisir le casier d'arrivée dans le formulaire). Le déplacement est journalisé automatiquement, avec le casier de départ et le casier d'arrivée.
- **Placer un lot** : sélectionner un casier libre, puis choisir un lot parmi les lots disponibles du magasin.
- **Retirer un lot** : bouton dédié dans le panneau du casier sélectionné ; le retrait est journalisé.
- **Supprimer un casier** : uniquement s'il est vide (un casier occupé doit d'abord être vidé).
- **Plein écran** : bouton dans la barre d'outils pour travailler sur le plan en grand.
- **Impression** : page d'impression dédiée, sans les contrôles d'écran, avec la légende et la synthèse du plan.

Les utilisateurs en lecture seule voient le plan et les détails, sans les actions de modification.

## Disponibilité à une date

Le bouton **Disponibilité** reconstitué l'état du magasin à une date donnée :

- pour aujourd'hui ou une date future, l'état actuel du plan est affiché ;
- pour une date passée, l'état est reconstitué à partir du journal des mouvements (placements, déplacements, retraits), avec le nombre de casiers occupés, le nombre de casiers libres et le poids disponible.

## Correctif V122.1

- Le lien du menu **Production → Magasinage de Lots** pointe désormais vers la bonne route : l'accès à `/production/magasinage` ne provoque plus d'erreur de génération d'URL.
- Les notifications de connexion et de déconnexion des utilisateurs sont maintenant **compactes**, avec un **fond vert doux** pour les connexions et un **fond rouge doux** pour les déconnexions ; elles restent empilées en bas à droite et se ferment d'un clic.

Après le déploiement, vider le cache de l'application pour que les nouvelles routes soient prises en compte.

## Correctif V122.2

- **Accès au module** : un compte disposant de l'un des profils autorisés (dont administrateur) ouvre désormais le Magasinage sans refus d'accès. Le contrôle vérifiait auparavant la présence simultanée de tous les profils.
- **Dossier d'embarquement** : les formules affectées à un dossier peuvent provenir de **CV de déblocage différents**, à condition de relever du même propriétaire. La contrainte « un seul CV de déblocage par dossier » est levée ; plusieurs CV d'exécution restent possibles.

## Correctif V122.3 — apurement des CV et poids fève

Pour les produits finis **masse, beurre et tourteaux**, la consommation imputée aux CV de déblocage et d'exécution est désormais convertie en poids fève :

**Poids fève = 1,25 × poids de la formule**

- les fèves et les autres produits restent à l'équivalent 1 pour 1 ;
- le tonnage de la formule reste stocké et affiché tel quel ; seule la consommation déduite des soldes est convertie ;
- la conversion s'applique au rapport d'apurement, à ses exports PDF et Excel, aux soldes des CV d'exécution, aux contrôles de volume lors de l'affectation des formules, ainsi qu'aux indicateurs du tableau de bord et de la supervision ;
- la colonne « Poids fève (kg) » du rapport indique la valeur retenue, avec un repère ×1,25 pour les produits finis.

Exemple : une formule de 10 000 kg de masse consomme 12 500 kg sur le CV concerné.

## Limites connues

- Le poids affiché pour une date passée est le **poids du lot au moment de sa mise en casier**, et non une pesée historique : le module ne conserve pas l'évolution du poids dans le temps.
- Le plan n'a pas d'échelle métrique : les casiers sont positionnés en pourcentage de la surface du plan, pour rester lisibles sur tous les écrans. Il ne remplace pas un plan d'architecte.
- Un lot ne peut être que dans un seul casier à la fois (contrainte d'unicité en base).
- La disponibilité historique suppose que les mouvements ont été saisis dans le module ; un casier créé après la date consultée n'apparaît pas sur cette date.

## Validation effectuée et non effectuée

Contrôlé : syntaxe PHP de l'ensemble des fichiers, rendu des gabarits, interactions de glisser-déposer et de redimensionnement, aperçu au survol, envoi des déplacements, et exécution de la migration et des requêtes de disponibilité sur une base PostgreSQL compatible.

Non réalisé : exécution sur un serveur Symfony complet avec PostgreSQL de production, et essai sur un poste utilisateur réel (navigateurs et imprimantes de l'établissement).
