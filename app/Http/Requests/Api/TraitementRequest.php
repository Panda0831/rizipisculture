<?php

namespace App\Http\Requests\Api;

use Illuminate\Validation\Rule;

class TraitementRequest extends ApiResourceRequest
{
    protected function resourceRules(): array
    {
        $userId = $this->authenticatedUser()->id;

        return [
            'bassin_id' => [
                'required', 'integer',
                Rule::exists('bassins', 'id')->where(fn ($query) => $query->whereIn(
                    'exploitation_id', fn ($subquery) => $subquery->select('id')->from('exploitations')->where('user_id', $userId),
                )),
            ],
            'cycle_elevage_id' => ['nullable', 'integer', 'exists:cycle_elevages,id'],
            'date_traitement' => ['required', 'date', 'before_or_equal:today'],
            'produit' => ['required', 'string', 'max:255'],
            'motif' => ['required', 'string'],
            'dose' => ['nullable', 'string', 'max:100'],
            'quantite_appliquee' => ['nullable', 'string', 'max:100'],
            'duree_jours' => ['nullable', 'integer', 'min:0'],
            'avec_arret_recolte' => ['sometimes', 'boolean'],
            'responsable' => ['nullable', 'string', 'max:255'],
            'observations' => ['nullable', 'string'],
        ];
    }
}
