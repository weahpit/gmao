# Destinations des 17 rubriques

Tous les liens passent par une connexion obligatoire. Les contrôleurs cibles conservent leurs habilitations. Les destinations sont des listes métier.

| Rubrique | Route par défaut |
|---|---|
| DA_CREATION | `da_mes_demandes` |
| DA_RECEPTION | `da_magasin` |
| DA_VALIDATION | `da_mes_demandes` |
| PDR_ALERTE | `app_inventaires` |
| PDR_RUPTURE | `app_inventaires` |
| BS_CREATION | `app_bons_a_signer` |
| BS_VALIDATION | `app_magasin_bons_valides` |
| BS_CLOTURE | `app_magasin_bons_valides` |
| DEC_CREATION | `app_sorties_stock` |
| DEC_VALIDATION | `app_bons_stock_signes` |
| DEC_CLOTURE | `app_bons_stock_signes` |
| DEC_INITIALISATION | `app_stock_initialisation` |
| DEC_RAPPORT_STOCK | `app_saisies_stock` |
| EMB_100 | `embarquements_index` |
| EMB_RAPPORT_HEBDO | `logistique_apurement_cv` |
| REU_INVITATION | `app_admin_reunions` |
| REU_COMPTE_RENDU | `app_admin_reunions` |

DA : direction pour DG, magasin pour PDR, demandes personnelles sinon. Bons PDR : signature pour DG à la création, bons signés ensuite ; bons validés magasin pour PDR. Réunions : administration réservée à ROLE_ADMIN.
