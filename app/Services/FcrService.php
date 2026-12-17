<?php

namespace App\Services;

use App\Models\CycleElevage;

class FcrService
{
    /**
     * Economic FCR = distributed feed / biomass gain.
     * Biomass gain includes harvested fish, recorded mortalities, and fish remaining at closure,
     * less the initial stocked biomass. Missing weights make the result unavailable.
     *
     * @return array<string, mixed>
     */
    public function calculer(CycleElevage $cycle): array
    {
        $motifs = [];
        if ($cycle->statut !== 'termine') {
            $motifs[] = 'Le cycle doit être clôturé.';
        }
        if ($cycle->poids_moyen_depart_g === null) {
            $motifs[] = 'Le poids moyen initial manque.';
        }

        $mortalites = $cycle->mortalites()->get(['nombre', 'poids_moyen_g']);
        if ($mortalites->contains(fn ($mortality) => $mortality->poids_moyen_g === null)) {
            $motifs[] = 'Le poids moyen manque pour au moins une mortalité.';
        }

        $effectifFinal = (int) ($cycle->effectif_actuel ?? 0);
        if ($effectifFinal > 0 && $cycle->poids_moyen_fin_g === null) {
            $motifs[] = 'Le poids moyen final des poissons restants manque.';
        }

        $alimentKg = (float) $cycle->distributionAliments()->sum('quantite_kg');
        $biomasseInitiale = $cycle->poids_moyen_depart_g === null
            ? null
            : $cycle->effectif_depart * (float) $cycle->poids_moyen_depart_g / 1000;
        $biomasseRecoltee = (float) $cycle->recoltes()->sum('quantite_kg');
        $biomasseMortalites = $mortalites->contains(fn ($mortality) => $mortality->poids_moyen_g === null)
            ? null
            : $mortalites->sum(fn ($mortality): float => $mortality->nombre * (float) $mortality->poids_moyen_g / 1000);
        $biomasseFinale = $effectifFinal === 0
            ? 0.0
            : ($cycle->poids_moyen_fin_g === null ? null : $effectifFinal * (float) $cycle->poids_moyen_fin_g / 1000);

        $gainBiomasse = $biomasseInitiale !== null && $biomasseMortalites !== null && $biomasseFinale !== null
            ? round($biomasseRecoltee + $biomasseMortalites + $biomasseFinale - $biomasseInitiale, 3)
            : null;
        if ($gainBiomasse !== null && $gainBiomasse <= 0) {
            $motifs[] = 'Le gain de biomasse calculé est nul ou négatif.';
        }
        if ($gainBiomasse === null) {
            $motifs[] = 'Les poids requis ne permettent pas de calculer le gain de biomasse.';
        }

        $fcrAvailable = $motifs === [];

        return [
            'cycle_id' => (int) $cycle->id,
            'fcr' => $fcrAvailable ? round($alimentKg / $gainBiomasse, 3) : null,
            'aliment_distribue_kg' => round($alimentKg, 2),
            'gain_biomasse_kg' => $gainBiomasse,
            'biomasse_initiale_kg' => $biomasseInitiale === null ? null : round($biomasseInitiale, 3),
            'biomasse_recoltee_kg' => round($biomasseRecoltee, 3),
            'biomasse_mortalites_kg' => $biomasseMortalites === null ? null : round($biomasseMortalites, 3),
            'biomasse_finale_kg' => $biomasseFinale === null ? null : round($biomasseFinale, 3),
            'disponible' => $fcrAvailable,
            'raisons_indisponibilite' => array_values(array_unique($motifs)),
        ];
    }
}
