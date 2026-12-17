<?php

namespace App\Http\Requests\Api;

use Illuminate\Validation\Rule;

class AlimentRequest extends ApiResourceRequest
{
    protected function resourceRules(): array
    {
        return [
            'exploitation_id' => [
                'required', 'integer',
                Rule::exists('exploitations', 'id')->where(fn ($query) => $this->authenticatedUser()->constrainExploitations($query)),
            ],
            'nom' => ['required', 'string', 'max:255'],
            'type' => ['nullable', 'string', 'max:100'],
            'proteines_pourcent' => ['nullable', 'numeric', 'between:0,100'],
            'prix_unitaire' => ['nullable', 'numeric', 'min:0'],
            'unite' => ['sometimes', 'string', 'max:20'],
            'stock_actuel' => ['sometimes', 'numeric', 'min:0'],
            'stock_minimum' => ['sometimes', 'numeric', 'min:0'],
        ];
    }
}
