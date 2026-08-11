<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateClientRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $client = $this->route('client');

        return [
            'ref_client' => ['sometimes', 'required', 'string', 'max:100', Rule::unique('clients', 'ref_client')->ignore($client)],
            'code_client' => ['sometimes', 'required', 'string', 'max:100', Rule::unique('clients', 'code_client')->ignore($client)],
            'nom' => ['sometimes', 'required', 'string', 'max:255'],
            'prenom' => ['nullable', 'string', 'max:255'],
            'adresse' => ['nullable', 'string'],
            'fokontany' => ['nullable', 'string', 'max:255'],
            'telephone' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:255'],
            'categorie' => ['sometimes', 'required', 'in:BP,BS'],
            'ref_compteur' => ['nullable', 'string', 'max:100'],
            'site_id' => ['sometimes', 'required', 'exists:sites,id'],
            'is_solvable' => ['boolean'],
            'is_active' => ['boolean'],
        ];
    }
}
