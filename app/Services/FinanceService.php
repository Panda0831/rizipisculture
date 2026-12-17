<?php

namespace App\Services;

use App\Models\CycleElevage;
use App\Models\DistributionAliment;
use App\Models\Recolte;
use App\Models\Vente;

class FinanceService
{
    /**
     * Compute the margin over recorded feed costs; other operating costs are not represented.
     *
     * @return array{cycle_id: int, revenus_encaisses: float, depenses_alimentaires: float, autres_depenses: float, depenses_enregistrees: float, marge_enregistree: float, kilos_recoltes: float, cout_enregistre_par_kg_recolte: float|null}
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
        $autresDepenses = (float) $cycle->depenses()->sum('montant');
        $kilosRecoltes = (float) Recolte::query()
            ->where('cycle_elevage_id', $cycle->id)
            ->sum('quantite_kg');
        $depensesEnregistrees = $depensesAlimentaires + $autresDepenses;

        return [
            'cycle_id' => (int) $cycle->id,
            'revenus_encaisses' => round($revenus, 2),
            'depenses_alimentaires' => round($depensesAlimentaires, 2),
            'autres_depenses' => round($autresDepenses, 2),
            'depenses_enregistrees' => round($depensesEnregistrees, 2),
            'marge_enregistree' => round($revenus - $depensesEnregistrees, 2),
            'kilos_recoltes' => round($kilosRecoltes, 2),
            'cout_enregistre_par_kg_recolte' => $kilosRecoltes > 0 ? round($depensesEnregistrees / $kilosRecoltes, 2) : null,
        ];
    }
}
