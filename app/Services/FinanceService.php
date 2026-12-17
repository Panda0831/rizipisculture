<?php

namespace App\Services;

use App\Models\CycleElevage;
use App\Models\DistributionAliment;
use App\Models\Vente;

class FinanceService
{
    /**
     * Compute the margin over recorded feed costs; other operating costs are not represented.
     *
     * @return array{cycle_id: int, revenus_encaisses: float, depenses_alimentaires: float, marge_sur_aliments: float}
     */
    public function margeSurAliments(CycleElevage $cycle): array
    {
        $revenus = (float) Vente::query()
            ->where('statut', 'payee')
            ->whereHas('recolte', fn ($query) => $query->where('cycle_elevage_id', $cycle->id))
            ->sum('montant_total');

        $depensesAlimentaires = (float) DistributionAliment::query()
            ->where('cycle_elevage_id', $cycle->id)
            ->sum('montant_total');

        return [
            'cycle_id' => (int) $cycle->id,
            'revenus_encaisses' => round($revenus, 2),
            'depenses_alimentaires' => round($depensesAlimentaires, 2),
            'marge_sur_aliments' => round($revenus - $depensesAlimentaires, 2),
        ];
    }
}
