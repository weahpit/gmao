# Catalogue de recherche V110

Les contrôles de portée complètent les rôles ci-dessous. PARC_LECTURE appelle AccesParc ; VISITES_CONSULTER appelle le contrôle des visites. PDR AQ : EPI uniquement.

## Production — lots
- Champs : numero_lot, date_prod, qualite, origine, nb_sacs, pb_th, pn_th, poids_net_dispo, sacs_restants, sous_campagne, scission
- Habilitations : ROLE_ADMIN, ROLE_DG, ROLE_DL, ROLE_PRODUCTION, ROLE_LOGISTIQUE, ROLE_SHIPPING, AGENT_SHIPPING, ROLE_COORD_USINE

## Production — ordres
- Champs : numero, date_creation, observation
- Habilitations : ROLE_ADMIN, ROLE_DG, ROLE_DL, ROLE_PRODUCTION, ROLE_LOGISTIQUE, ROLE_SHIPPING, AGENT_SHIPPING, ROLE_COORD_USINE

## Production — produits
- Champs : libelle, nb_default, poids_net_default, tare_unite_default, poids_brut_default
- Habilitations : ROLE_ADMIN, ROLE_DG, ROLE_DL, ROLE_PRODUCTION, ROLE_LOGISTIQUE, ROLE_SHIPPING, AGENT_SHIPPING, ROLE_COORD_USINE

## Réunions — reunions
- Champs : titre, objet, lieu, date_debut, date_fin, statut, cloturee_le
- Habilitations : ROLE_USER

## Courriers — courriers
- Champs : numero, objet, reference, correspondant, organisme, sens, statut, priorite, service, responsable, observation, suite_donnee, date_courrier, date_accuse
- Habilitations : ROLE_ADMIN, ROLE_COURRIER

## Maintenance — maintenance
- Champs : reference, sujet, description, statut, priorite, type, service, debut_prevu, fin_prevue, debut_reel, fin_reelle, arret_minutes, cause, compte_rendu
- Habilitations : ROLE_USER

## Dossiers d’embarquement — logistique
- Champs : numero_ot, tonnage, nb_tc, date_ot, date_embarquement, date_empotage, date_relevage, eta, poids_sigam, poids_vgm, adresse, remarques, booking, port_embarquement, numero_bl, date_bl, cloture, sous_campagne
- Habilitations : ROLE_ADMIN, ROLE_DG, ROLE_DL, ROLE_SHIPPING, ROLE_AGENT_SHIPPING, AGENT_SHIPPING, ROLE_LOGISTIQUE, ROLE_LOGISTIQU

## Déchets et refonte — stocks
- Champs : rubrique, quantite, unite, nature, source, emplacement_libelle, service_libelle, motif, date_saisie
- Habilitations : ROLE_ADMIN, ROLE_DG, ROLE_SAISIE_STOCK, ROLE_MAGASIN, ROLE_PDR, ROLE_LOGISTIQUE

## PDR — equipements
- Champs : nom, code, modele, numero_serie, date_entree, stock_initial, stock_actuel, stock_final, qte, seuil
- Habilitations : ROLE_ADMIN, ROLE_DG, ROLE_DL, ROLE_PDR, ROLE_AQ, ROLE_RESP_AQ

## Demandes d’achat (DA) — achats
- Champs : numero, statut, service, demandeur, lignes, motif, type_traitement, fournisseur_nom, created_at, soumise_at, valide_at, commande_at, bon_sortie_ref
- Habilitations : ROLE_USER

## Ressources humaines — employes
- Champs : matricule, nom, prenoms, nationalite, statut, date_embauche, date_sortie, motif_sortie
- Habilitations : ROLE_ADMIN, ROLE_DRH, ROLE_RH

## Ressources humaines — formations
- Champs : intitule, organisme, cout, date_debut, date_fin, lieu, description
- Habilitations : ROLE_ADMIN, ROLE_DRH, ROLE_RH

## Visites — visites
- Champs : reference, visiteur_nom, visiteur_prenoms, visiteur_societe, personne_visitee, motif, heure_entree, heure_sortie, statut, observations
- Habilitations : VISITES_CONSULTER

## Visites — visiteurs
- Champs : nom, prenoms, societe, fonction
- Habilitations : VISITES_CONSULTER

## Palettes et sacherie — palettes
- Champs : proprietaire, famille, categorie, quantite, observation
- Habilitations : ROLE_ADMIN, ROLE_DG, ROLE_DL, ROLE_SAISIE_STOCK, ROLE_PDR

## Parc informatique — informatique
- Champs : designation, numero_inventaire, modele, numero_serie, categorie, etat, localisation, specifications, cpu, ram, os, domaine, disque_dur
- Habilitations : PARC_LECTURE

## Déchets et refonte — stocks_sorties
- Champs : rubrique, quantite, unite, nature, emplacement_libelle, service_libelle, motif, date_sortie, bon_reference, bon_statut
- Habilitations : ROLE_ADMIN, ROLE_DG, ROLE_SAISIE_STOCK, ROLE_MAGASIN, ROLE_PDR, ROLE_LOGISTIQUE

## Réclamations — reclamations
- Champs : numero, objet, categorie, priorite, statut, cree_le, modifie_le, resolu_le, cloture_le
- Habilitations : ROLE_ADMIN, ROLE_DG, ROLE_LOGISTIQUE
