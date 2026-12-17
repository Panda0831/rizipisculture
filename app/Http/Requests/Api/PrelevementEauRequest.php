<?php

namespace App\Http\Requests\Api;

use Illuminate\Validation\Rule;

class PrelevementEauRequest extends ApiResourceRequest
{
    protected function resourceRules(): array
    {
        $exploitationIds = $this->accessibleExploitationIds();

        return [
            'bassin_id' => [
                'required', 'integer',
                Rule::exists('bassins', 'id')->where(fn ($query) => $query->whereIn(
                    'exploitation_id', fn ($subquery) => $subquery->select('id')->from('exploitations')
                        ->when($exploitationIds !== null, fn ($scope) => $scope->whereIn('id', $exploitationIds)),
                )),
            ],
            'cycle_elevage_id' => ['nullable', 'integer', 'exists:cycle_elevages,id'],
            'date_prelevement' => ['required', 'date', 'before_or_equal:today'],
            'temperature_c' => ['nullable', 'numeric'],
            'ph' => ['nullable', 'numeric', 'between:0,14'],
            'oxygene_mg_l' => ['nullable', 'numeric', 'min:0'],
            'ammoniac_mg_l' => ['nullable', 'numeric', 'min:0'],
            'nitrites_mg_l' => ['nullable', 'numeric', 'min:0'],
            'nitrates_mg_l' => ['nullable', 'numeric', 'min:0'],
            'transparence_cm' => ['nullable', 'integer', 'min:0'],
            'observations' => ['nullable', 'string'],
        ];
    }
}
