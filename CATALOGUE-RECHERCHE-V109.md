# Catalogue de recherche V109

Les rôles sont contrôlés côté serveur. Les scopes de propriété décrits dans LISEZ-MOI-V109.md s’ajoutent aux rôles.

## Production — lots

Rôles : ROLE_ADMIN, ROLE_DG, ROLE_DL, ROLE_PRODUCTION, ROLE_LOGISTIQUE, ROLE_SHIPPING, AGENT_SHIPPING, ROLE_COORD_USINE. Hiérarchie Symfony prise en compte.

Champs : numero_lot, date_prod, qualite, origine, nb_sacs, pb_th, pn_th, poids_net_dispo, sacs_restants, sous_campagne, scission

Destination : fiche métier de consultation

## Production — ordres

Rôles : ROLE_ADMIN, ROLE_DG, ROLE_DL, ROLE_PRODUCTION, ROLE_LOGISTIQUE, ROLE_SHIPPING, AGENT_SHIPPING, ROLE_COORD_USINE. Hiérarchie Symfony prise en compte.

Champs : numero, date_creation, observation

Destination : fiche métier de consultation

## Production — produits

Rôles : ROLE_ADMIN, ROLE_DG, ROLE_DL, ROLE_PRODUCTION, ROLE_LOGISTIQUE, ROLE_SHIPPING, AGENT_SHIPPING, ROLE_COORD_USINE. Hiérarchie Symfony prise en compte.

Champs : libelle, nb_default, poids_net_default, tare_unite_default, poids_brut_default

Destination : fiche métier de consultation

## Réunions — reunions

Rôles : ROLE_USER. Hiérarchie Symfony prise en compte.

Champs : titre, objet, lieu, date_debut, date_fin, statut, cloturee_le

Destination : détail autorisé selon le lien au compte

## Courriers — courriers

Rôles : ROLE_ADMIN, ROLE_COURRIER. Hiérarchie Symfony prise en compte.

Champs : numero, objet, reference, correspondant, organisme, sens, statut, priorite, service, responsable, observation, suite_donnee, date_courrier, date_accuse

Destination : détail existant

## Maintenance — maintenance

Rôles : ROLE_USER. Hiérarchie Symfony prise en compte.

Champs : reference, sujet, description, statut, priorite, type, service, debut_prevu, fin_prevue, debut_reel, fin_reelle, arret_minutes, cause, compte_rendu

Destination : détail existant

## Logistique — logistique

Rôles : ROLE_ADMIN, ROLE_DG, ROLE_DL, ROLE_SHIPPING, ROLE_AGENT_SHIPPING, AGENT_SHIPPING, ROLE_LOGISTIQUE, ROLE_LOGISTIQU. Hiérarchie Symfony prise en compte.

Champs : numero_ot, tonnage, nb_tc, date_ot, date_embarquement, date_empotage, date_relevage, eta, poids_sigam, poids_vgm, adresse, remarques, booking, port_embarquement, numero_bl, date_bl, cloture, sous_campagne

Destination : fiche métier de consultation

## Stocks — stocks

Rôles : ROLE_ADMIN, ROLE_DG, ROLE_SAISIE_STOCK, ROLE_MAGASIN, ROLE_PDR, ROLE_LOGISTIQUE. Hiérarchie Symfony prise en compte.

Champs : rubrique, quantite, unite, nature, source, emplacement_libelle, service_libelle, motif, date_saisie

Destination : fiche métier de consultation

## Équipements — equipements

Rôles : ROLE_ADMIN, ROLE_DG, ROLE_TECHNICIAN, ROLE_PDR, ROLE_RESPONSABLE_MAINTENANCE. Hiérarchie Symfony prise en compte.

Champs : nom, code, modele, numero_serie, date_entree, stock_initial, stock_actuel, stock_final, qte, seuil

Destination : fiche métier de consultation

## Achats — achats

Rôles : ROLE_USER. Hiérarchie Symfony prise en compte.

Champs : numero, statut, service, demandeur, lignes, motif, type_traitement, fournisseur_nom, created_at, soumise_at, valide_at, commande_at, bon_sortie_ref

Destination : fiche métier de consultation

## Ressources humaines — employes

Rôles : ROLE_ADMIN, ROLE_DRH, ROLE_RH. Rôles directs du compte.

Champs : matricule, nom, prenoms, nationalite, statut, date_embauche, date_sortie, motif_sortie

Destination : détail existant

## Ressources humaines — formations

Rôles : ROLE_ADMIN, ROLE_DRH, ROLE_RH. Rôles directs du compte.

Champs : intitule, organisme, cout, date_debut, date_fin, lieu, description

Destination : fiche métier de consultation

## Réclamations — reclamations

Rôles : ROLE_ADMIN, ROLE_DG, ROLE_LOGISTIQUE. Hiérarchie Symfony prise en compte.

Champs : numero, objet, categorie, priorite, statut, cree_le, modifie_le, resolu_le, cloture_le

Destination : détail existant
