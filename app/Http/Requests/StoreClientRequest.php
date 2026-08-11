<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreClientRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'ref_client' => ['required', 'string', 'max:100', 'unique:clients,ref_client'],
            'code_client' => ['required', 'string', 'max:100', 'unique:clients,code_client'],
            'nom' => ['required', 'string', 'max:255'],
            'prenom' => ['nullable', 'string', 'max:255'],
            'adresse' => ['nullable', 'string'],
            'fokontany' => ['nullable', 'string', 'max:255'],
            'telephone' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:255'],
            'categorie' => ['required', 'in:BP,BS'],
            'ref_compteur' => ['nullable', 'string', 'max:100'],
            'site_id' => ['required', 'exists:sites,id'],
            'is_solvable' => ['boolean'],
            'is_active' => ['boolean'],
        ];
    }
}
