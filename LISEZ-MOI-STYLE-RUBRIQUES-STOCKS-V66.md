# V66 — Palettes et Sacherie : rubriques et contraste

## Changements
- Entrées et Sortie : retrait des points de stock (cartes de totaux et tableaux de soldes).
  Le formulaire est maintenant la première rubrique ; la sélection de la ligne de stock
  est conservée, car nécessaire à l’enregistrement du mouvement.
- Inventaire et Consultation : points de stock et soldes conservés.
- Les quatre pages reprennent le principe des rubriques Embarquement : bandeau bleu
  soutenu, icône, grand titre blanc, contenu en carte et ouverture/fermeture au clic.
- Titres, libellés, textes, champs et boutons plus contrastés ; entrée verte et sortie
  rouge, fond clair et séparations renforcées. Mise en page mobile conservée.
- Les rubriques de saisie et de suivi sont ouvertes au chargement. Les rubriques
  administratives de reprise et d’ajout de ligne restent fermées par défaut.
- Aucune modification des quantités, calculs, opérations, rôles, CSRF ou validation DG/guérite.

## Installation
Sauvegarder le projet puis fusionner les fichiers avec l’installation existante.
Conserver la configuration locale, les images et les fichiers absents de cette archive.
Aucune migration supplémentaire si la V63 est déjà installée.

```bash
php bin/console cache:clear
php bin/console lint:twig templates/stocks_emballages
```
Recharger avec Ctrl+F5. La feuille de style dédiée porte une version pour éviter un ancien cache.

## Vérification locale
Vérifier les quatre pages, l’ouverture/fermeture des rubriques, la saisie d’une entrée,
la sortie et son circuit DG/guérite, puis les soldes dans Consultation et Inventaire.
Les contrôles préparatoires portent sur le contenu, les formulaires et l’affichage
mobile/bureau ; PHP/Symfony et PostgreSQL ne sont pas exécutés ici.

## Conservation et retour arrière
V65 et V64 conservées : menu à quatre pages, sécurité, CV, PDF d’embarquement, photos,
styles et circuit PDR. Seul le template partagé est modifié ; une feuille de style
isolée au module et cette notice sont ajoutées.
Pour revenir à V65, restaurer son template stocks_emballages/index.html.twig.
Les archives antérieures ne sont pas remplacées.
