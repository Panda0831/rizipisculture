<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class CarnetSanitaireController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'bassin_id' => ['sometimes', 'integer', 'min:1'],
            'type' => ['sometimes', Rule::in(['prelevement', 'traitement'])],
            'search' => ['sometimes', 'nullable', 'string', 'max:100'],
        ]);
        $perPage = min(max($request->integer('per_page', 15), 1), 100);
        $user = $request->user();

        $samples = DB::table('prelevement_eaux')
            ->join('bassins', 'bassins.id', '=', 'prelevement_eaux.bassin_id')
            ->join('exploitations', 'exploitations.id', '=', 'bassins.exploitation_id')
            ->when(! $user->isAdmin(), fn (Builder $query) => $query->where(function (Builder $scope) use ($user): void {
                $scope->where('exploitations.user_id', $user->id);
                if ($user->exploitation_id !== null) {
                    $scope->orWhere('exploitations.id', $user->exploitation_id);
                }
            }))
            ->selectRaw("'prelevement' as type, prelevement_eaux.id, prelevement_eaux.date_prelevement as date, bassins.id as bassin_id, bassins.nom as bassin_nom, prelevement_eaux.observations as observations, prelevement_eaux.oxygene_mg_l as oxygene_mg_l, NULL as produit, NULL as motif, NULL as avec_arret_recolte, NULL as duree_jours");

        $treatments = DB::table('traitements')
            ->join('bassins', 'bassins.id', '=', 'traitements.bassin_id')
            ->join('exploitations', 'exploitations.id', '=', 'bassins.exploitation_id')
            ->when(! $user->isAdmin(), fn (Builder $query) => $query->where(function (Builder $scope) use ($user): void {
                $scope->where('exploitations.user_id', $user->id);
                if ($user->exploitation_id !== null) {
                    $scope->orWhere('exploitations.id', $user->exploitation_id);
                }
            }))
            ->selectRaw("'traitement' as type, traitements.id, traitements.date_traitement as date, bassins.id as bassin_id, bassins.nom as bassin_nom, traitements.observations as observations, NULL as oxygene_mg_l, traitements.produit as produit, traitements.motif as motif, traitements.avec_arret_recolte as avec_arret_recolte, traitements.duree_jours as duree_jours");

        if (isset($filters['bassin_id'])) {
            $samples->where('bassins.id', $filters['bassin_id']);
            $treatments->where('bassins.id', $filters['bassin_id']);
        }
        if (($filters['type'] ?? null) === 'prelevement') {
            $treatments->whereRaw('1 = 0');
        } elseif (($filters['type'] ?? null) === 'traitement') {
            $samples->whereRaw('1 = 0');
        }

        $events = $samples->unionAll($treatments);
        $query = DB::query()->fromSub($events, 'carnet_sanitaire');

        if (($search = trim((string) ($filters['search'] ?? ''))) !== '') {
            $query->where(function (Builder $builder) use ($search): void {
                $term = '%'.$search.'%';
                $builder->where('bassin_nom', 'like', $term)
                    ->orWhere('observations', 'like', $term)
                    ->orWhere('produit', 'like', $term)
                    ->orWhere('motif', 'like', $term)
                    ->orWhere('date', 'like', $term);
            });
        }

        return response()->json($query->orderByDesc('date')->orderByDesc('id')->paginate($perPage));
    }
}
