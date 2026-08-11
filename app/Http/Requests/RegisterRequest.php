<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nom' => ['required', 'string', 'max:255'],
            'prenom' => ['nullable', 'string', 'max:255'],
            'email' => ['required', 'email', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'site_id' => ['nullable', 'exists:sites,id'],
            // Volontairement PAS de champ "role" ici : l'inscription publique ne
            // doit jamais permettre de choisir son propre rôle (un attaquant
            // pourrait sinon s'auto-déclarer "admin" voire "superadmin" et
            // contourner toute l'isolation par site). Le rôle est forcé côté
            // serveur dans AuthController::register().
        ];
    }
}
