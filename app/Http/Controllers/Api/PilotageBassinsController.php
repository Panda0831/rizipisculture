<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Bassin;
use App\Models\PrelevementEau;
use App\Models\User;
use App\Services\FinanceService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PilotageBassinsController extends Controller
{
    public function __invoke(Request $request, FinanceService $financeService): JsonResponse
    {
        $user = $request->user();
        $isAgent = $user->role === User::ROLE_AGENT;

        $bassins = Bassin::query()
            ->whereHas('exploitation', fn (Builder $query) => $user->constrainExploitations($query))
            ->with([
                'exploitation:id,nom',
                'cycleEnCours.espece:id,nom_commun',
            ])
            ->orderBy('nom')
            ->get();

        $payload = $bassins->map(function (Bassin $bassin) use ($isAgent, $financeService): array {
            $samples = PrelevementEau::query()
                ->where('bassin_id', $bassin->id)
                ->orderByDesc('date_prelevement')
                ->limit(8)
                ->get(['id', 'date_prelevement', 'temperature_c', 'ph', 'oxygene_mg_l', 'ammoniac_mg_l']);

            $latest = $samples->first();
            $cycle = $bassin->cycleEnCours;
            $cycleData = null;

            if ($cycle) {
                $cycleData = [
                    'id' => $cycle->id,
                    'date_debut' => $cycle->date_debut?->toDateString(),
                    'effectif_depart' => (int) $cycle->effectif_depart,
                    'effectif_actuel' => (int) ($cycle->effectif_actuel ?? $cycle->effectif_depart),
                    'poids_moyen_depart_g' => $cycle->poids_moyen_depart_g !== null ? (float) $cycle->poids_moyen_depart_g : null,
                    'espece_nom' => $cycle->espece?->nom_commun ?? '—',
                    'jours_ecoules' => $cycle->date_debut ? max(0, (int) $cycle->date_debut->diffInDays(now())) : 0,
                ];

                if (! $isAgent) {
                    $finance = $financeService->margeSurAliments($cycle);
                    $cycleData['couts_engages'] = $finance['depenses_enregistrees'];
                    $cycleData['ventes_payees'] = $finance['revenus_encaisses'];
                }
            }

            return [
                'id' => $bassin->id,
                'nom' => $bassin->nom,
                'type' => $bassin->type,
                'superficie_m2' => $bassin->superficie_m2 !== null ? (float) $bassin->superficie_m2 : null,
                'profondeur_m' => $bassin->profondeur_m !== null ? (float) $bassin->profondeur_m : null,
                'capacite_m3' => $bassin->capacite_m3 !== null ? (float) $bassin->capacite_m3 : null,
                'actif' => (bool) $bassin->actif,
                'exploitation' => $bassin->exploitation,
                'cycle_actif' => $cycleData,
                'dernier_prelevement' => $latest ? [
                    'id' => $latest->id,
                    'date_prelevement' => $latest->date_prelevement?->toIso8601String(),
                    'temperature_c' => $latest->temperature_c !== null ? (float) $latest->temperature_c : null,
                    'ph' => $latest->ph !== null ? (float) $latest->ph : null,
                    'oxygene_mg_l' => $latest->oxygene_mg_l !== null ? (float) $latest->oxygene_mg_l : null,
                    'ammoniac_mg_l' => $latest->ammoniac_mg_l !== null ? (float) $latest->ammoniac_mg_l : null,
                    'alerte_critique' => $latest->alerte_qualite_eau !== null,
                ] : null,
                'tendance_oxygene' => $samples
                    ->filter(static fn (PrelevementEau $sample): bool => $sample->oxygene_mg_l !== null)
                    ->reverse()
                    ->values()
                    ->map(static fn (PrelevementEau $sample): array => [
                        'date' => $sample->date_prelevement?->format('d/m'),
                        'oxygene_mg_l' => (float) $sample->oxygene_mg_l,
                    ])
                    ->all(),
            ];
        })->values();

        return response()->json(['data' => $payload]);
    }
}
