<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Aliment;
use App\Models\Bassin;
use App\Models\CycleElevage;
use App\Models\DepenseCycle;
use App\Models\DistributionAliment;
use App\Models\Exploitation;
use App\Models\User;
use App\Models\Vente;
use App\Services\DashboardCache;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function __invoke(Request $request, DashboardCache $cache): JsonResponse
    {
        $user = $request->user();
        $stats = $cache->remember((int) $user->id, function () use ($user): array {
            $activeCycles = CycleElevage::query()
                ->where('statut', 'en_cours')
                ->whereHas('bassin.exploitation', fn (Builder $query) => $user->constrainExploitations($query));

            $lowStock = Aliment::query()
                ->whereNotNull('exploitation_id')
                ->whereColumn('stock_actuel', '<=', 'stock_minimum')
                ->whereHas('exploitation', fn (Builder $query) => $user->constrainExploitations($query));

            $paidSales = Vente::query()
                ->where('statut', 'payee')
                ->whereHas('recolte.cycleElevage.bassin.exploitation', fn (Builder $query) => $user->constrainExploitations($query));

            $activeCycleRows = (clone $activeCycles)
                ->with(['bassin:id,nom', 'espece:id,nom_commun'])
                ->withSum('mortalites as mortalites_declarees', 'nombre')
                ->orderByDesc('date_debut')
                ->limit(6)
                ->get()
                ->map(static function (CycleElevage $cycle): array {
                    $mortalites = (int) ($cycle->mortalites_declarees ?? 0);
                    $depart = (int) $cycle->effectif_depart;
                    $actuel = (int) ($cycle->effectif_actuel ?? $depart);

                    return [
                        'id' => $cycle->id,
                        'bassin_nom' => $cycle->bassin?->nom ?? '—',
                        'espece_nom' => $cycle->espece?->nom_commun ?? '—',
                        'effectif_depart' => $depart,
                        'effectif_actuel' => $actuel,
                        'taux_mortalite_pourcent' => $depart > 0 ? round(($mortalites / $depart) * 100, 1) : 0.0,
                        'jours_ecoules' => max(0, (int) $cycle->date_debut->diffInDays(now())),
                    ];
                })
                ->values()
                ->all();

            $lowStockRows = (clone $lowStock)
                ->orderByRaw('stock_actuel - stock_minimum ASC')
                ->limit(5)
                ->get(['id', 'nom', 'stock_actuel', 'stock_minimum', 'unite'])
                ->map(static fn (Aliment $aliment): array => [
                    'id' => $aliment->id,
                    'nom' => $aliment->nom,
                    'stock_actuel' => (float) $aliment->stock_actuel,
                    'stock_minimum' => (float) $aliment->stock_minimum,
                    'unite' => $aliment->unite ?? 'kg',
                ])
                ->values()
                ->all();

            $startMonth = now()->startOfMonth()->subMonths(5);
            $monthlyBuckets = [];
            for ($offset = 0; $offset < 6; $offset++) {
                $month = (clone $startMonth)->addMonths($offset);
                $key = $month->format('Y-m');
                $monthlyBuckets[$key] = [
                    'mois' => $key,
                    'label' => $month->format('m/Y'),
                    'ventes_payees' => 0.0,
                    'couts_enregistres' => 0.0,
                ];
            }

            (clone $paidSales)
                ->whereDate('date_vente', '>=', $startMonth->toDateString())
                ->get(['date_vente', 'montant_total'])
                ->each(static function (Vente $vente) use (&$monthlyBuckets): void {
                    $key = Carbon::parse($vente->date_vente)->format('Y-m');
                    if (isset($monthlyBuckets[$key])) {
                        $monthlyBuckets[$key]['ventes_payees'] += (float) $vente->montant_total;
                    }
                });

            $distributions = DistributionAliment::query()
                ->whereHas('cycleElevage.bassin.exploitation', fn (Builder $query) => $user->constrainExploitations($query));

            (clone $distributions)
                ->whereDate('date_distribution', '>=', $startMonth->toDateString())
                ->get(['date_distribution', 'montant_total'])
                ->each(static function (DistributionAliment $distribution) use (&$monthlyBuckets): void {
                    $key = Carbon::parse($distribution->date_distribution)->format('Y-m');
                    if (isset($monthlyBuckets[$key])) {
                        $monthlyBuckets[$key]['couts_enregistres'] += (float) $distribution->montant_total;
                    }
                });

            $expenses = DepenseCycle::query()
                ->whereHas('cycleElevage.bassin.exploitation', fn (Builder $query) => $user->constrainExploitations($query));

            (clone $expenses)
                ->whereDate('date_depense', '>=', $startMonth->toDateString())
                ->get(['date_depense', 'montant'])
                ->each(static function (DepenseCycle $depense) use (&$monthlyBuckets): void {
                    $key = Carbon::parse($depense->date_depense)->format('Y-m');
                    if (isset($monthlyBuckets[$key])) {
                        $monthlyBuckets[$key]['couts_enregistres'] += (float) $depense->montant;
                    }
                });

            $evolutionMensuelle = array_map(static fn (array $bucket): array => [
                ...$bucket,
                'ventes_payees' => round($bucket['ventes_payees'], 2),
                'couts_enregistres' => round($bucket['couts_enregistres'], 2),
            ], array_values($monthlyBuckets));

            $categoryLabels = [
                'alimentation' => 'Alimentation',
                'alevins' => 'Alevins',
                'energie' => 'Énergie',
                'main_oeuvre' => 'Main-d’œuvre',
                'transport' => 'Transport',
                'traitement' => 'Traitement',
                'entretien' => 'Entretien',
                'autre' => 'Autre',
            ];
            $costBreakdown = [];
            $feedTotal = round((float) (clone $distributions)->sum('montant_total'), 2);
            if ($feedTotal > 0) {
                $costBreakdown[] = [
                    'categorie' => 'alimentation',
                    'label' => $categoryLabels['alimentation'],
                    'montant' => $feedTotal,
                ];
            }
            (clone $expenses)
                ->selectRaw('categorie, SUM(montant) as total')
                ->groupBy('categorie')
                ->orderByDesc('total')
                ->get()
                ->each(static function ($row) use (&$costBreakdown, $categoryLabels): void {
                    $montant = round((float) $row->total, 2);
                    if ($montant > 0) {
                        $costBreakdown[] = [
                            'categorie' => $row->categorie,
                            'label' => $categoryLabels[$row->categorie] ?? ucfirst((string) $row->categorie),
                            'montant' => $montant,
                        ];
                    }
                });

            return [
                'exploitations' => $user->constrainExploitations(Exploitation::query())->count(),
                'bassins' => Bassin::query()
                    ->whereHas('exploitation', fn (Builder $query) => $user->constrainExploitations($query))
                    ->count(),
                'cycles_en_cours' => (clone $activeCycles)->count(),
                'poissons_en_elevage' => (int) (clone $activeCycles)->sum(DB::raw('COALESCE(effectif_actuel, effectif_depart)')),
                'aliments_sous_seuil' => $lowStock->count(),
                'ventes_payees' => round((float) $paidSales->sum('montant_total'), 2),
                'cycles_actifs_detail' => $activeCycleRows,
                'aliments_critiques' => $lowStockRows,
                'evolution_mensuelle' => $evolutionMensuelle,
                'repartition_couts' => $costBreakdown,
            ];
        });

        if ($user->role === User::ROLE_AGENT) {
            unset($stats['ventes_payees'], $stats['evolution_mensuelle'], $stats['repartition_couts']);
        }

        return response()->json($stats);
    }
}
