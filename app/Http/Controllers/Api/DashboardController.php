<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Aliment;
use App\Models\Bassin;
use App\Models\CycleElevage;
use App\Models\Exploitation;
use App\Models\Vente;
use App\Services\DashboardCache;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function __invoke(Request $request, DashboardCache $cache): JsonResponse
    {
        $user = $request->user();
        $stats = $cache->remember((int) $user->id, function () use ($user): array {
            $activeCycles = CycleElevage::query()
                ->where('statut', 'en_cours')
                ->whereHas('bassin.exploitation', fn (Builder $query) => $query->where('user_id', $user->id));

            $lowStock = Aliment::query()
                ->whereNotNull('exploitation_id')
                ->whereColumn('stock_actuel', '<=', 'stock_minimum')
                ->whereHas('exploitation', fn (Builder $query) => $query->where('user_id', $user->id));

            $paidSales = Vente::query()
                ->where('statut', 'payee')
                ->whereHas('recolte.cycleElevage.bassin.exploitation', fn (Builder $query) => $query->where('user_id', $user->id));

            return [
                'exploitations' => Exploitation::query()->where('user_id', $user->id)->count(),
                'bassins' => Bassin::query()
                    ->whereHas('exploitation', fn (Builder $query) => $query->where('user_id', $user->id))
                    ->count(),
                'cycles_en_cours' => (clone $activeCycles)->count(),
                'poissons_en_elevage' => (int) (clone $activeCycles)->sum(DB::raw('COALESCE(effectif_actuel, effectif_depart)')),
                'aliments_sous_seuil' => $lowStock->count(),
                'ventes_payees' => round((float) $paidSales->sum('montant_total'), 2),
            ];
        });

        return response()->json($stats);
    }
}
