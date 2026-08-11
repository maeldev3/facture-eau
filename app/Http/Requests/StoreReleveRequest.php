<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreReleveRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'client_id' => ['required', 'exists:clients,id'],
            'mois' => ['required', 'integer', 'between:1,12'],
            'annee' => ['required', 'integer', 'digits:4'],
            // ancien_index est optionnel : si absent, calculé automatiquement depuis le dernier relevé
            'ancien_index' => ['nullable', 'numeric', 'min:0'],
            'nouvel_index' => ['required', 'numeric', 'min:0'],
            'date_releve' => ['nullable', 'date'],
            'remarque' => ['nullable', 'string'],
        ];
    }
}
