<?php

namespace App\Http\Controllers\Api;

use App\Http\Requests\Api\CycleElevageRequest;
use App\Http\Requests\Api\CycleIndexRequest;
use App\Http\Requests\Api\FermerCycleElevageRequest;
use App\Models\CycleElevage;
use App\Models\DistributionAliment;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CycleElevageController extends ApiResourceController
{
    protected string $modelClass = CycleElevage::class;

    protected string $formRequestClass = CycleElevageRequest::class;

    protected function query(User $user): Builder
    {
        return CycleElevage::query()->whereHas(
            'bassin.exploitation',
            fn (Builder $query) => $query->where('user_id', $user->id),
        );
    }

    protected function filterIndexQuery(Builder $query, Request $request): Builder
    {
        $filters = app(CycleIndexRequest::class)->validated();

        if (isset($filters['bassin_id'])) {
            $query->where('bassin_id', $filters['bassin_id']);
        }
        if (isset($filters['exploitation_id'])) {
            $query->whereHas('bassin', fn (Builder $builder) => $builder->where('exploitation_id', $filters['exploitation_id']));
        }

        return $query;
    }

    public function consommation(Request $request, int $cycle): JsonResponse
    {
        $record = $this->query($request->user())->findOrFail($cycle);
        $feeds = DistributionAliment::query()
            ->where('cycle_elevage_id', $record->id)
            ->join('aliments', 'aliments.id', '=', 'distribution_aliments.aliment_id')
            ->selectRaw('distribution_aliments.aliment_id, aliments.nom as aliment_nom, COUNT(*) as nombre_distributions, SUM(distribution_aliments.quantite_kg) as quantite_totale_kg, SUM(distribution_aliments.montant_total) as montant_total, MAX(distribution_aliments.date_distribution) as derniere_distribution')
            ->groupBy('distribution_aliments.aliment_id', 'aliments.nom')
            ->orderBy('aliments.nom')
            ->get()
            ->map(static fn ($feed): array => [
                'aliment_id' => (int) $feed->aliment_id,
                'aliment_nom' => $feed->aliment_nom,
                'nombre_distributions' => (int) $feed->nombre_distributions,
                'quantite_totale_kg' => (float) $feed->quantite_totale_kg,
                'montant_total' => (float) $feed->montant_total,
                'derniere_distribution' => $feed->derniere_distribution,
            ]);

        return response()->json([
            'cycle_id' => $record->id,
            'nombre_distributions' => $feeds->sum('nombre_distributions'),
            'quantite_totale_kg' => round($feeds->sum('quantite_totale_kg'), 2),
            'montant_total' => round($feeds->sum('montant_total'), 2),
            'aliments' => $feeds->values(),
        ]);
    }

    public function fermer(Request $request, int $cycle): JsonResponse
    {
        $record = $this->query($request->user())->findOrFail($cycle);
        $data = app(FermerCycleElevageRequest::class)->validated();

        $closed = DB::transaction(function () use ($record, $data): CycleElevage {
            $locked = CycleElevage::query()->whereKey($record->getKey())->lockForUpdate()->firstOrFail();
            if ($locked->statut !== 'en_cours') {
                $this->invalid('cycle', 'Ce cycle est déjà fermé ou annulé.');
            }

            $locked->update([
                'date_fin' => $data['date_fin'],
                'effectif_actuel' => $data['effectif_actuel'],
                'statut' => 'termine',
            ]);

            return $locked->refresh();
        });

        return response()->json($closed);
    }

    protected function validateBusinessRules(array $data, User $user, ?Model $record = null): void
    {
        if ($record === null || ($data['statut'] ?? null) === 'en_cours') {
            $activeCycleExists = CycleElevage::query()
                ->where('bassin_id', $data['bassin_id'])
                ->where('statut', 'en_cours')
                ->when($record, fn (Builder $query) => $query->where('id', '!=', $record->getKey()))
                ->exists();

            if ($activeCycleExists) {
                $this->invalid('bassin_id', 'Ce bassin possède déjà un cycle d’élevage en cours.');
            }
        }
    }

    protected function prepareForStore(array $data, User $user): array
    {
        $data['statut'] = 'en_cours';
        $data['date_fin'] = null;
        $data['effectif_actuel'] ??= $data['effectif_depart'];

        return $data;
    }
}
