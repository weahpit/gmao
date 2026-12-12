# CITRAC PROCESS — V103 cumulative

## Export PPSX des rubriques de réunion

Cette version conserve les fichiers et correctifs V102 et remplace l’export des champs isolés par de vrais tableaux PowerPoint éditables, un participant par diapositive lorsque son contenu tient dans la page.

- Colonnes : Rubrique, Valeur, Observation, Additif.
- Un participant ne partage jamais sa diapositive avec un autre.
- Tableaux volumineux : continuation numérotée avec répétition du participant et des en-têtes.
- Champs très longs : fragments répartis sur les suites, avec conservation exacte du texte. Un mot peut être réparti entre deux suites.
- Cabosses, fèves, tablette de chocolat et contenant de cacao : motifs vectoriels discrets, sans téléchargement externe.
- Logo officiel PNG/JPEG toujours obligatoire et conservé dans chaque diapositive. Aucun logo de démonstration n’est ajouté au projet.
- Participants sans rubrique : tableau explicatif, statut de validation conservé.
- Limite inchangée de 500 diapositives, refus explicite au-delà.
- Extension ZIP PHP et solution de repli V102 conservées.

## Mise à jour

1. Sauvegarder l’installation et sa base de données.
2. Fusionner le contenu du dossier CitracGmao_V103 avec le projet existant. Ne pas effacer les médias, bibliothèques ou fichiers de configuration déjà présents sur le serveur.
3. Conserver votre configuration locale et vos secrets : aucun fichier `.env*` n’est livré.
4. Aucune nouvelle migration ni dépendance pour V103. Les migrations historiques, notamment Réunions V101 et celles nécessaires à V102, doivent déjà être appliquées.
5. Vider le cache Symfony de production selon votre procédure habituelle.
6. Dans les rubriques d’une réunion, choisir le logo officiel puis générer un nouveau PPSX. Les exports déjà enregistrés ne sont pas réécrits.
7. Vérifier un participant simple et un tableau volumineux dans votre PowerPoint.

## Périmètre de validation

Contrôles locaux du PHP réel et génération native/repli ; lecture XML et rendu LibreOffice de diapositives représentatives. Pas de validation sur votre serveur Symfony/LWS, pas d’envoi SMTP et pas de recette Microsoft PowerPoint en direct. Voir CONTROLES-V103.md.
