# V121 — « Mes rubriques personnelles »

## 1. Déplacement dans Mon espace
- Les deux entrées « Mes rubriques » ont été retirées du menu latéral ; le menu ne contient plus aucun lien vers cette page.
- Un encart « Mes rubriques personnelles » est ajouté en haut de **Mon espace · Mes réunions** (`/mon-espace/reunions`), avec un bouton « Ouvrir mes rubriques ».
- Un bouton direct figure aussi sur **Mon profil**.

## 2. Nouvelle adresse
- Adresse principale : `/mon-espace/mes-rubriques` (l’ancienne adresse reste acceptée en alias).
- L’entrée de menu n’est plus nécessaire : la page est accessible depuis Mon espace pour tout compte connecté.

## 3. Pourquoi la page ne s’ouvrait pas
Trois causes possibles, toutes traitées :
1. **Session non « pleinement » authentifiée** (connexion mémorisée, second facteur en cours) : l’ancien contrôle exigeait une authentification complète et renvoyait vers la connexion. Il suffit désormais d’être connecté.
2. **Compte non invité** : l’ancienne page renvoyait une erreur 403. Elle affiche maintenant un message expliquant que la page s’ouvrira dès la première invitation, avec un retour vers Mon espace.
3. **Migrations non appliquées ou profil absent** : l’ancienne page renvoyait une erreur 503 ou 500. Elle s’ouvre désormais en consultation (champ désactivé) avec un message indiquant la migration à appliquer ; le profil est créé automatiquement à la première ouverture pour un participant invité.

## 4. Comportement attendu
- Participant invité : la page s’ouvre avec le formulaire, 30 rubriques maximum, 1 minimum, pas de doublon, protection contre les modifications concurrentes.
- Compte non invité : message d’information, aucun formulaire.
- Colonne de révision absente : consultation seule, enregistrement refusé avec message clair.
- Toute erreur technique est journalisée et remplacée par un message lisible, jamais une page blanche.

## 5. À faire côté serveur
- Appliquer les migrations V101 puis V119 si ce n’est pas déjà fait, puis vider le cache.
- Aucune modification de configuration n’est nécessaire.
