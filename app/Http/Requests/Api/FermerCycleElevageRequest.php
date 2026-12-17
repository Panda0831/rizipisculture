<?php

namespace App\Http\Requests\Api;

use App\Models\CycleElevage;

class FermerCycleElevageRequest extends ApiResourceRequest
{
    protected function resourceRules(): array
    {
        $cycle = CycleElevage::query()->findOrFail($this->route('cycle'));

        return [
            'date_fin' => ['required', 'date', 'after_or_equal:'.$cycle->date_debut->toDateString(), 'before_or_equal:today'],
            'effectif_actuel' => ['prohibited'],
            'poids_moyen_fin_g' => ['nullable', 'numeric', 'min:0'],
        ];
    }
}
