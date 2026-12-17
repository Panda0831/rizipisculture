<?php

namespace App\Http\Requests\Api;

use Illuminate\Validation\Rule;

class DistributionAlimentRequest extends ApiResourceRequest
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
            'aliment_id' => [
                'required', 'integer',
                Rule::exists('aliments', 'id')->where(fn ($query) => $query
                    ->whereNotNull('exploitation_id')
                    ->whereIn('exploitation_id', fn ($subquery) => $subquery
                        ->select('id')->from('exploitations')
                        ->when($exploitationIds !== null, fn ($scope) => $scope->whereIn('id', $exploitationIds)))),
            ],
            'date_distribution' => ['required', 'date', 'before_or_equal:today'],
            'quantite_kg' => ['required', 'numeric', 'gt:0'],
            'prix_unitaire_kg' => ['required', 'numeric', 'min:0'],
            'heure' => ['nullable', 'date_format:H:i'],
            'observations' => ['nullable', 'string'],
        ];
    }
}
