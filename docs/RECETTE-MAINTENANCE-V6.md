# Recette V6 Maintenance — à exécuter sur une copie de test

## Préparation

- Appliquer la migration V6 sur une base copiée, pas directement en production.
- Préparer : un demandeur, deux techniciens, un magasinier, un responsable ; un équipement et deux pièces avec stocks connus.
- Confirmer les soldes physiques et familles avant le test.
- Noter les ID, références, quantités et prix. Utiliser des fichiers d'essai sans données personnelles.
- Enregistrer les résultats réels et les messages d'erreur. Les cases ci-dessous ne sont pas cochées par la livraison.

## Tests PHPUnit préparés

```bash
php bin/phpunit tests/Gmao
# Ou le lanceur PHPUnit effectivement installé dans votre projet :
vendor/bin/phpunit tests/Gmao
```

17 tests unitaires préparés : transitions, motif de rejet, clôture interdite, planification, compte rendu, valeurs entières, dates, coûts nets, périodicités et ancrage fin de mois. Leur exécution ne remplace pas les tests de base/concurrence suivants.

## 1. Navigation et présentation

- [ ] `/maintenance`, liste, demande, détail, équipements, planning, préventif et reprise fonctionnent.
- [ ] Production, logistique, supervision, RH, courrier et stocks cacao fonctionnent comme avant.
- [ ] Les anciennes pages maintenance fonctionnent avec la surcouche ; aucun script manquant supplémentaire.
- [ ] En mobile 390 px / tablette / ordinateur : pas de contenu coupé, formulaires utilisables, défilement horizontal local des tableaux.
- [ ] Les bibliothèques et images présentes sur votre installation ne sont pas effacées par la fusion.

## 2. Droits et CSRF

- [ ] Non connecté : les nouvelles routes sont refusées/redirigées par le pare-feu.
- [ ] Le demandeur voit uniquement ses demandes, même en saisissant l'ID d'un autre dossier.
- [ ] Le technicien non affecté ne peut pas modifier, même avec un POST fabriqué.
- [ ] Le technicien affecté peut travailler, mais ne peut pas accepter/rejeter/clôturer à la place du responsable.
- [ ] Le magasinier peut réaliser les opérations PDR sans valider techniquement l'intervention.
- [ ] Jeton absent/incorrect : refus, aucune écriture.
- [ ] Tentative de joindre une tâche/réservation d'un autre dossier : refus.
- [ ] Changement d'affectation pendant un enregistrement : droits revérifiés sous verrou.

## 3. Circuit d'intervention

- [ ] Demande avec sujet, description, priorité, service et équipement : référence aléatoire, demandeur réel, trace datée.
- [ ] Acceptation : vraie fiche créée dans `maintenance.fiche_intervention`, un seul lien.
- [ ] Rejet sans motif : refus ; avec motif : dossier verrouillé.
- [ ] Planifier sans équipement/technicien/dates : refus.
- [ ] Fin avant ou égale au début : refus.
- [ ] Affectation et dates : informations du dossier et de la fiche concordantes.
- [ ] Deux dossiers avec le même technicien sur une plage chevauchante : refus.
- [ ] Deux responsables planifiant simultanément le même technicien : un seul créneau accepté ; transaction conflictuelle refusée.
- [ ] Démarrage, suspension, reprise : dates et historique cohérents.
- [ ] À valider sans rapport ou avec tâche obligatoire ouverte : refus.
- [ ] Retour du responsable vers En cours : motif conservé et fin réelle remise à vide.
- [ ] Clôture avec réservation restante : refus.
- [ ] Clôture complète : validateur/date enregistrés, dossier et traces verrouillés.
- [ ] Modification de la fiche reprise par l'ancien écran : refus explicite, pas de désynchronisation silencieuse.

## 4. Pièces PDR — exemple chiffré

Base initiale : 10 pièces physiques ; prix réservation 1 500 FCFA ; dossier accepté.

- [ ] Réserver 6 : physique 10, disponible 4, réservation restante 6.
- [ ] Un second dossier tente de réserver 5 : refus, aucun changement.
- [ ] Consommer 4 : physique 6, disponible 4, réservation restante 2, consommation 4, coût 6 000 FCFA, vrai mouvement sortie 4.
- [ ] Retourner 1 : physique 7, disponible 5, consommation brute 4, retour 1, coût net 4 500 FCFA, vrai mouvement entrée 1.
- [ ] Retourner encore 4 : refus, car consommation nette disponible au retour 3.
- [ ] Libérer 2 : physique 7, disponible 7, réservation restante 0.
- [ ] Quantité zéro/négative/fractionnaire : refus.
- [ ] Deux réservations simultanées dépassant ensemble le physique : jamais de surréservation.
- [ ] Sortie stock par l'ancienne API sous le niveau réservé : refus côté serveur/trigger.
- [ ] Correction du stock famille sous les réservations cumulées : refus.
- [ ] Tentative de modifier/supprimer un mouvement GMAO dans l'ancien gestionnaire : refus ; utiliser un retour.
- [ ] Erreur après une écriture intermédiaire : transaction annulée, physique/réservation/mouvements restent cohérents.
- [ ] Écart ancien entre stock article/famille identifié et corrigé par inventaire avant les opérations, sans réconciliation automatique cachée.

## 5. Temps, frais et achats

- [ ] 90 minutes à 5 000 FCFA/h = 7 500 FCFA.
- [ ] Frais complémentaires 2 000 FCFA et pièces nettes 4 500 FCFA : total 14 000 FCFA.
- [ ] Une DA liée n'ajoute pas automatiquement un coût une deuxième fois.
- [ ] La DA apparaît dans la file magasinier existante, puis suit la validation DG et commande/service existants.
- [ ] Son lien et son statut restent visibles dans le dossier maintenance.
- [ ] Réception/stock des pièces reçues réalisés dans les écrans existants, puis réservation/consommation maintenance unique ; pas de double sortie.
- [ ] Libellé trop long, montant négatif ou hors limites : refus.

## 6. Documents et QR

- [ ] Dépôt PDF, JPEG/PNG et vrai DOCX sans macro : accepté.
- [ ] Fichier de plus de 10 Mo, fichier actif renommé, macro VBA ou document invalide : refus.
- [ ] Dossier privé non inscriptible / limites PHP dépassées : message permettant le diagnostic.
- [ ] Téléchargement via un autre demandeur : refus.
- [ ] Aucun document directement accessible sous `public`.
- [ ] Échec de transaction après déplacement : pas de document orphelin.
- [ ] QR généré par la bibliothèque réellement installée : image PNG lisible.
- [ ] Scanner avec deux téléphones : URL exacte de la fiche équipement et domaine de production correct.
- [ ] Déconnecté après scan : authentification requise ; reconnecté : fiche lisible selon les droits.
- [ ] Bibliothèque QR indisponible : réponse 503, lien de fiche utilisable ; ne pas annoncer une étiquette QR fonctionnelle dans cet état.

## 7. Préventif

- [ ] Plan associé à un équipement exact, famille existante conservée.
- [ ] Échéances quotidiennes/hebdomadaires/mensuelles et intervalle corrects.
- [ ] 31 janvier → 28 février → 31 mars ; année bissextile testée.
- [ ] Commande à date invalide : refus.
- [ ] Génération due : une fiche et un dossier, statut occurrence PROGRAMME, pas FAIT.
- [ ] Relance de la commande : aucune fiche dupliquée.
- [ ] Deux générations en parallèle : aucune duplication.
- [ ] Clôture validée du dossier préventif : occurrence FAIT, date réelle enregistrée.
- [ ] Anciennes occurrences déjà liées : non régénérées ; leurs états historiques sont vérifiés manuellement.
- [ ] Compteur manuel enregistré, mais aucune génération au compteur n'est attendue dans cette V6.

## 8. Indicateurs et rapports

- [ ] Totaux des statuts et retards conformes aux dossiers réellement présents.
- [ ] Temps, frais et pièces nets recalculés avec les valeurs du test.
- [ ] Pannes récurrentes limitées aux correctifs clôturés V6 ; arrêt moyen non présenté comme un MTBF.
- [ ] Rapport imprimable complet : sujet, équipement, demandeur, planning, techniciens, diagnostic, travaux, pièces, tâches, temps, frais, validation.
- [ ] Impression papier / PDF navigateur testée sur une fiche courte et une fiche longue.
- [ ] Sauvegarde/restauration inclut les documents privés en même temps que la base.

## Feu vert production

À donner par votre responsable après migration et recette sur l'installation réelle. La vérification syntaxique et les fixtures de présentation livrées ne constituent pas un feu vert production.
