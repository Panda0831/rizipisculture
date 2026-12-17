<?php

namespace App\Http\Controllers\Api;

use App\Http\Requests\Api\RecolteRequest;
use App\Models\CycleElevage;
use App\Models\Recolte;
use App\Models\User;
use App\Services\CycleEffectifService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RecolteController extends ApiResourceController
{
    protected string $modelClass = Recolte::class;

    protected string $formRequestClass = RecolteRequest::class;

    protected array $searchableFields = ['date_recolte', 'type', 'observations'];

    public function update(Request $request, int $id): JsonResponse
    {
        return DB::transaction(fn (): JsonResponse => parent::update($request, $id));
    }

    protected function query(User $user): Builder
    {
        return Recolte::query()->whereHas(
            'cycleElevage.bassin.exploitation',
            fn (Builder $query) => $user->constrainExploitations($query),
        );
    }

    protected function validateBusinessRules(array $data, User $user, ?Model $record = null): void
    {
        $cycle = CycleElevage::query()->findOrFail($data['cycle_elevage_id']);
        $this->validateEventDateInCycle($cycle, $data['date_recolte'], 'date_recolte');

        if ($record instanceof Recolte) {
            $harvest = Recolte::query()->lockForUpdate()->findOrFail($record->getKey());
            $soldKg = (float) $harvest->ventes()
                ->where('statut', '!=', 'annulee')
                ->sum('quantite_kg');

            if (round($soldKg, 2) > (float) $data['quantite_kg']) {
                throw ValidationException::withMessages([
                    'quantite_kg' => 'La quantité récoltée ne peut pas être inférieure aux ventes non annulées déjà enregistrées.',
                ]);
            }
        }

        if (empty($data['nombre_poissons'])) {
            return;
        }

        if ($cycle->statut !== 'en_cours') {
            return;
        }

        $deces = $cycle->mortalites()->sum('nombre');
        $recoltes = $cycle->recoltes()
            ->when($record, fn (Builder $query) => $query->where('id', '!=', $record->getKey()))
            ->sum('nombre_poissons');
        $disponible = $cycle->effectif_depart - $deces - $recoltes;
        if ($data['nombre_poissons'] > $disponible) {
            throw ValidationException::withMessages(['nombre_poissons' => 'La récolte dépasse l’effectif restant du cycle.']);
        }
    }

    protected function afterStore(Model $record): void
    {
        app(CycleEffectifService::class)->recalculer($record->cycle_elevage_id);
    }

    protected function afterUpdate(Model $record, array $previous): void
    {
        $service = app(CycleEffectifService::class);
        $service->recalculer((int) $previous['cycle_elevage_id']);
        if ((int) $previous['cycle_elevage_id'] !== (int) $record->cycle_elevage_id) {
            $service->recalculer($record->cycle_elevage_id);
        }
    }

    protected function afterDestroy(Model $record): void
    {
        app(CycleEffectifService::class)->recalculer($record->cycle_elevage_id);
    }
}
