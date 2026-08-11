<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateReleveRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'ancien_index' => ['sometimes', 'numeric', 'min:0'],
            'nouvel_index' => ['sometimes', 'numeric', 'min:0'],
            'date_releve' => ['nullable', 'date'],
            'remarque' => ['nullable', 'string'],
        ];
    }
}
