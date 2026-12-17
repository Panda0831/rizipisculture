<?php

namespace App\Http\Requests\Api;

use Illuminate\Validation\Rule;

class DepenseCycleRequest extends ApiResourceRequest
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
            'date_depense' => ['required', 'date', 'before_or_equal:today'],
            'categorie' => ['required', Rule::in(['alevins', 'energie', 'main_oeuvre', 'transport', 'traitement', 'entretien', 'autre'])],
            'description' => ['required', 'string', 'max:255'],
            'montant' => ['required', 'numeric', 'min:0.01'],
        ];
    }
}
