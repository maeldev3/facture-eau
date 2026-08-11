<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class FactureResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'numero_facture' => $this->numero_facture,
            'mois' => $this->mois,
            'annee' => $this->annee,
            'ancien_index' => (float) $this->ancien_index,
            'nouvel_index' => (float) $this->nouvel_index,
            'consommation' => (float) $this->consommation,
            'prix_unitaire' => (float) $this->prix_unitaire,
            'categorie' => $this->categorie,
            'consommation_ht' => (float) $this->consommation_ht,
            'redevance_renouvellement' => (float) $this->redevance_renouvellement,
            'redevance_assainissement' => (float) $this->redevance_assainissement,
            'redevance_branchement_social' => (float) $this->redevance_branchement_social,
            'taxe_communale' => (float) $this->taxe_communale,
            'compte_commun' => (float) $this->compte_commun,
            'location_compteur' => (float) $this->location_compteur,
            'sur_consommation_qte' => (float) $this->sur_consommation_qte,
            'sur_consommation_montant' => (float) $this->sur_consommation_montant,
            'total_ttc' => (float) $this->total_ttc,
            'montant_paye' => (float) $this->montant_paye,
            'reste_a_payer' => $this->reste_a_payer,
            'date_facture' => $this->date_facture,
            'date_echeance' => $this->date_echeance,
            'statut' => $this->statut,
            'client' => new ClientResource($this->whenLoaded('client')),
            'site' => new SiteResource($this->whenLoaded('site')),
            'created_at' => $this->created_at,
        ];
    }
}
