<?php

namespace App\Services;

use App\Models\Aliment;
use App\Models\MouvementStock;

class MouvementStockService
{
    public function enregistrer(
        Aliment $aliment,
        string $type,
        float $stockAvant,
        float $stockApres,
        string $description,
        ?string $referenceType = null,
        ?int $referenceId = null,
    ): void {
        $quantite = round(abs($stockApres - $stockAvant), 2);
        if ($quantite === 0.0) {
            return;
        }

        MouvementStock::query()->create([
            'user_id' => auth()->id() ?? $aliment->exploitation?->user_id,
            'aliment_id' => $aliment->id,
            'aliment_nom' => $aliment->nom,
            'type' => $type,
            'quantite_kg' => $quantite,
            'stock_avant' => round($stockAvant, 2),
            'stock_apres' => round($stockApres, 2),
            'reference_type' => $referenceType,
            'reference_id' => $referenceId,
            'description' => $description,
            'created_at' => now(),
        ]);
    }
}
