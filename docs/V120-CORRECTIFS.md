# CITRAC — Version 120

## 1. Menus latéraux (sidebar) dépliables pour tous les profils

Le dépliage des sous-menus était géré par un script inséré dans la page, en double avec un autre gestionnaire pour certains profils : chaque clic ouvrait puis refermait le groupe, d’où l’impression de menus figés. Un accès à un élément absent de la page interrompait aussi le script pour les profils non logistiques.

- Nouveau gestionnaire unique, chargé séparément et protégé contre une double exécution.
- Un clic ouvre, un second ferme ; un seul groupe ouvert à la fois.
- Le groupe contenant la page en cours s’ouvre automatiquement.
- L’état ouvert/fermé est mémorisé pendant la navigation.
- Accessible au clavier (Entrée/Espace), attributs `aria-expanded`/`aria-controls`.
- Les sous-menus longs défilent au lieu d’être coupés ; animation désactivée si le système le demande.

## 2. Clôture des CV

- Bouton **Clôturer** sur chaque CV de déblocage et chaque CV d’exécution, avec motif facultatif (255 caractères) et confirmation explicite.
- La clôture est **refusée** si un dossier d’embarquement encore ouvert référence le CV, ou si le solde est négatif. Un message nomme les OT concernés.
- Clôturer un CV de déblocage clôture de fait ses exécutions : aucune nouvelle exécution ni formule ne peut y être rattachée.
- **Réouverture** possible par l’Admin et le DG uniquement, avec confirmation ; une exécution ne peut être réouverte que si son déblocage est ouvert.
- Un CV clôturé ou **totalement consommé** disparaît des listes de travail : gestion des CV, choix du CV parent lors des créations rapides, choix des CV d’exécution et des formules dans les dossiers.
- Un lien « Afficher aussi les CV clôturés ou épuisés » (Admin/DG) permet de les revoir avec un badge, sans les réintroduire dans les choix de création.
- L’historique reste intact : volumes, formules, dossiers, apurement et rapports ne sont ni modifiés ni supprimés.

## Mise à jour

`php bin/console doctrine:migrations:migrate --no-interaction` applique `Version20261216093000` : colonnes `cloture_le`, `cloture_par`, `motif_cloture` et index sur les deux tables CV. Le retour arrière est refusé si des CV sont clôturés.

## Vérifications

- Analyse syntaxique de 602 fichiers PHP.
- Tests métier : refus sur dossier ouvert et solde négatif, double clôture, cascade déblocage → exécution, réouverture, motif nettoyé, listes actives, blocage des créations et modifications sur CV clôturé, migration et retour arrière.
- Base PostgreSQL embarquée : colonnes et index, clôture sans altération des volumes, filtre des listes actives.
- Rendu du gabarit CV (badges actif/consommé/clôturé, formulaires de clôture et réouverture, filtre Admin).
- Navigateur : chaque clic ouvre ou ferme une seule fois, accordéon, ouverture du groupe actif, état restauré après rechargement, aucune erreur JavaScript.

Aucun test n’a été exécuté sur une installation Symfony/PostgreSQL de production.
