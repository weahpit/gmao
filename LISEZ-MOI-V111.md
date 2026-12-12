# CITRAC PROCESS — V111 cumulative

## Correction demandée

« Mes réunions » ne s’affiche plus au-dessus du tableau de bord. Le bloc de secours et son chargement automatique ont été retirés.

Le gadget « Mes réunions » est conservé uniquement dans la rubrique de tableau de bord « Mon espace ». Sa désactivation ou son masquage ne déclenche plus de bloc supplémentaire en tête de page. Les liens personnels, téléchargements des CR publiés, menus et fonctionnalités V110 sont conservés.

## Installation

Fusionner avec votre installation sans supprimer vos fichiers de configuration, images, documents et données. Aucune nouvelle migration ni dépendance.

Vider le cache : `php bin/console cache:clear --env=prod`, puis actualiser avec Ctrl+F5.

## Vérifications

Contrôle structurel : bloc supérieur et chargement de secours absents ; une seule inclusion de la liste, dans le gadget me_reunions ; gadget défini uniquement pour MON_ESPACE ; navigation V110 inchangée. Analyse syntaxique PHP effectuée sur la version cumulative. Aucun test sur le serveur de production.

Recette : ouvrir un tableau de bord métier et vérifier l’absence du bloc supérieur ; choisir « Mon espace » et vérifier le gadget ; le masquer ou le désactiver et constater qu’aucun bloc de secours ne réapparaît.
