<?php

namespace App\Http\Requests\Api;

class EspeceRequest extends ApiResourceRequest
{
    protected function resourceRules(): array
    {
        return [
            'nom_commun' => ['required', 'string', 'max:255'],
            'nom_scientifique' => ['nullable', 'string', 'max:255'],
            'nom_local' => ['nullable', 'string', 'max:255'],
            'temperature_min' => ['nullable', 'numeric'],
            'temperature_max' => ['nullable', 'numeric'],
            'ph_min' => ['nullable', 'numeric', 'between:0,14'],
            'ph_max' => ['nullable', 'numeric', 'between:0,14'],
            'description' => ['nullable', 'string'],
        ];
    }
}
