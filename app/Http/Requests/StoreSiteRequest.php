<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreSiteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nom' => ['required', 'string', 'max:255'],
            'agence' => ['nullable', 'string', 'max:255'],
            'telephone' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:255'],
            'siege' => ['nullable', 'string', 'max:255'],
            'adresse' => ['nullable', 'string'],
            'tarif_bp' => ['required', 'numeric', 'min:0'],
            'tarif_bs' => ['required', 'numeric', 'min:0'],
        ];
    }
}
