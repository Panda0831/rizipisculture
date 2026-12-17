<?php

namespace App\Http\Requests\Api;

use Illuminate\Validation\Rule;

class CycleElevageRequest extends ApiResourceRequest
{
    protected function resourceRules(): array
    {
        $exploitationIds = $this->accessibleExploitationIds();
        $userId = $this->authenticatedUser()->id;
        $updating = $this->isMethod('PUT') || $this->isMethod('PATCH');

        return [
            'bassin_id' => $updating ? ['prohibited'] : [
                'required', 'integer',
                Rule::exists('bassins', 'id')->where(fn ($query) => $query->whereIn(
                    'exploitation_id', fn ($subquery) => $subquery->select('id')->from('exploitations')
                        ->when($exploitationIds !== null, fn ($scope) => $scope->whereIn('id', $exploitationIds)),
                )),
            ],
            'espece_id' => $updating ? ['prohibited'] : [
                'required', 'integer',
                Rule::exists('especes', 'id')->where(fn ($query) => $query
                    ->whereNull('user_id')
                    ->orWhere('user_id', $userId)),
            ],
            'date_debut' => $updating ? ['prohibited'] : ['required', 'date', 'before_or_equal:today'],
            'date_fin' => ['prohibited'],
            'poids_moyen_fin_g' => ['prohibited'],
            'statut' => ['prohibited'],
            'effectif_depart' => $updating ? ['prohibited'] : ['required', 'integer', 'min:0'],
            'effectif_actuel' => ['prohibited'],
            'poids_moyen_depart_g' => $updating ? ['prohibited'] : ['nullable', 'numeric', 'min:0'],
            'densite_alevins_m2' => $updating ? ['prohibited'] : ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string'],
        ];
    }
}
