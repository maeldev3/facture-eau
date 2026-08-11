<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreFactureRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            // Génération manuelle (sans passer par un relevé existant)
            'client_id' => ['required', 'exists:clients,id'],
            'mois' => ['required', 'integer', 'between:1,12'],
            'annee' => ['required', 'integer', 'digits:4'],
            'ancien_index' => ['required', 'numeric', 'min:0'],
            'nouvel_index' => ['required', 'numeric', 'gte:ancien_index'],
        ];
    }
}
