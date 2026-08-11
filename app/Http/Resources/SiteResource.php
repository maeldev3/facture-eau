<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SiteResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nom' => $this->nom,
            'agence' => $this->agence,
            'telephone' => $this->telephone,
            'email' => $this->email,
            'siege' => $this->siege,
            'adresse' => $this->adresse,
            'tarif_bp' => (float) $this->tarif_bp,
            'tarif_bs' => (float) $this->tarif_bs,
            'clients_count' => $this->whenCounted('clients'),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
