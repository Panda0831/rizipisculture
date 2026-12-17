<?php

namespace App\Services;

use App\Models\CycleElevage;

class CyclePerformanceService
{
    /** @return array{cycle_id: int, effectif_depart: int, mortalites_declarees: int, taux_mortalite_pourcent: float|null} */
    public function calculer(CycleElevage $cycle): array
    {
        $effectifDepart = (int) $cycle->effectif_depart;
        $mortalites = (int) $cycle->mortalites()->sum('nombre');

        return [
            'cycle_id' => (int) $cycle->id,
            'effectif_depart' => $effectifDepart,
            'mortalites_declarees' => $mortalites,
            'taux_mortalite_pourcent' => $effectifDepart > 0 ? round($mortalites / $effectifDepart * 100, 2) : null,
        ];
    }
}
