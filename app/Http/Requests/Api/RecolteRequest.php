<?php

namespace App\Http\Requests\Api;

use Illuminate\Validation\Rule;

class RecolteRequest extends ApiResourceRequest
{
    protected function resourceRules(): array
    {
        $exploitationIds = $this->accessibleExploitationIds();

        return [
            'cycle_elevage_id' => [
                'required', 'integer',
                Rule::exists('cycle_elevages', 'id')->where(fn ($query) => $query->whereIn(
                    'bassin_id',
                    fn ($subquery) => $subquery->select('bassins.id')
                        ->from('bassins')
                        ->join('exploitations', 'exploitations.id', '=', 'bassins.exploitation_id')
                        ->when($exploitationIds !== null, fn ($scope) => $scope->whereIn('exploitations.id', $exploitationIds)),
                )),
            ],
            'date_recolte' => ['required', 'date', 'before_or_equal:today'],
            'type' => ['sometimes', Rule::in(['partielle', 'totale'])],
            'quantite_kg' => ['required', 'numeric', 'gt:0'],
            'nombre_poissons' => ['nullable', 'integer', 'min:0'],
            'poids_moyen_g' => ['nullable', 'numeric', 'min:0'],
            'prix_vente_unitaire_kg' => ['nullable', 'numeric', 'min:0'],
            'observations' => ['nullable', 'string'],
        ];
    }
}
