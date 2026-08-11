<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ClientResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'ref_client' => $this->ref_client,
            'code_client' => $this->code_client,
            'nom' => $this->nom,
            'prenom' => $this->prenom,
            'nom_complet' => $this->nom_complet,
            'adresse' => $this->adresse,
            'fokontany' => $this->fokontany,
            'telephone' => $this->telephone,
            'email' => $this->email,
            'categorie' => $this->categorie,
            'ref_compteur' => $this->ref_compteur,
            'is_solvable' => (bool) $this->is_solvable,
            'is_active' => (bool) $this->is_active,
            'site' => new SiteResource($this->whenLoaded('site')),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
