<?php

namespace App\Http\Requests\Api;

use Illuminate\Validation\Rule;

class MortaliteRequest extends ApiResourceRequest
{
    protected function resourceRules(): array
    {
        $userId = $this->authenticatedUser()->id;

        return [
            'cycle_elevage_id' => [
                'required', 'integer',
                Rule::exists('cycle_elevages', 'id')->where(fn ($query) => $query->whereIn(
                    'bassin_id',
                    fn ($subquery) => $subquery->select('bassins.id')
                        ->from('bassins')
                        ->join('exploitations', 'exploitations.id', '=', 'bassins.exploitation_id')
                        ->where('exploitations.user_id', $userId),
                )),
            ],
            'date_deces' => ['required', 'date', 'before_or_equal:today'],
            'nombre' => ['required', 'integer', 'min:1'],
            'poids_moyen_g' => ['nullable', 'numeric', 'min:0'],
            'cause' => ['nullable', 'string', 'max:255'],
            'observations' => ['nullable', 'string'],
        ];
    }
}
