<?php

namespace App\Http\Requests\Api;

use Illuminate\Validation\Rule;

class BassinRequest extends ApiResourceRequest
{
    protected function resourceRules(): array
    {
        return [
            'exploitation_id' => [
                'required', 'integer',
                Rule::exists('exploitations', 'id')->where(fn ($query) => $this->authenticatedUser()->constrainExploitations($query)),
            ],
            'nom' => ['required', 'string', 'max:255'],
            'type' => ['sometimes', Rule::in(['etang', 'vivier', 'bac', 'autre'])],
            'superficie_m2' => ['nullable', 'numeric', 'min:0'],
            'profondeur_m' => ['nullable', 'numeric', 'min:0'],
            'capacite_m3' => ['nullable', 'numeric', 'min:0'],
            'surface_eau_m2' => ['nullable', 'numeric', 'min:0'],
            'actif' => ['sometimes', 'boolean'],
            'observations' => ['nullable', 'string'],
        ];
    }
}
