<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ReleveResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'mois' => $this->mois,
            'annee' => $this->annee,
            'ancien_index' => (float) $this->ancien_index,
            'nouvel_index' => (float) $this->nouvel_index,
            'consommation' => (float) $this->consommation,
            'date_releve' => $this->date_releve,
            'remarque' => $this->remarque,
            'client' => new ClientResource($this->whenLoaded('client')),
            'site' => new SiteResource($this->whenLoaded('site')),
            'a_une_facture' => (bool) $this->whenLoaded('facture', fn () => $this->facture !== null, false),
            'created_at' => $this->created_at,
        ];
    }
}
