<?php

namespace App\Services;

use App\Models\CycleElevage;
use Illuminate\Support\Facades\DB;

class CycleEffectifService
{
    public function recalculer(int $cycleId): void
    {
        DB::transaction(function () use ($cycleId): void {
            $cycle = CycleElevage::query()->whereKey($cycleId)->lockForUpdate()->first();
            if (! $cycle || $cycle->statut !== 'en_cours') {
                return;
            }

            $deces = (int) $cycle->mortalites()->sum('nombre');
            $poissonsRecoltes = (int) $cycle->recoltes()->sum('nombre_poissons');
            $cycle->update(['effectif_actuel' => max(0, $cycle->effectif_depart - $deces - $poissonsRecoltes)]);
        });
    }
}
