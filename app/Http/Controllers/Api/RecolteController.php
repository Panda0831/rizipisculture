<?php

namespace App\Http\Controllers\Api;

use App\Http\Requests\Api\RecolteRequest;
use App\Models\CycleElevage;
use App\Models\Recolte;
use App\Models\User;
use App\Services\CycleEffectifService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

class RecolteController extends ApiResourceController
{
    protected string $modelClass = Recolte::class;

    protected string $formRequestClass = RecolteRequest::class;

    protected array $searchableFields = ['date_recolte', 'type', 'observations'];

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
