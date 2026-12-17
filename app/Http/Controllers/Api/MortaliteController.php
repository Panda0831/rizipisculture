<?php

namespace App\Http\Controllers\Api;

use App\Http\Requests\Api\MortaliteRequest;
use App\Models\CycleElevage;
use App\Models\Mortalite;
use App\Models\User;
use App\Services\CycleEffectifService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

class MortaliteController extends ApiResourceController
{
    protected string $modelClass = Mortalite::class;

    protected string $formRequestClass = MortaliteRequest::class;

    protected array $searchableFields = ['date_deces', 'cause', 'observations'];

    protected function query(User $user): Builder
    {
        return Mortalite::query()->whereHas(
            'cycleElevage.bassin.exploitation',
            fn (Builder $query) => $user->constrainExploitations($query),
        );
    }

    protected function validateBusinessRules(array $data, User $user, ?Model $record = null): void
    {
        $cycle = CycleElevage::query()->findOrFail($data['cycle_elevage_id']);
        $this->validateEventDateInCycle($cycle, $data['date_deces'], 'date_deces');
        if ($cycle->statut !== 'en_cours') {
            return;
        }

        $decesExistants = $cycle->mortalites()->when($record, fn (Builder $query) => $query->where('id', '!=', $record->getKey()))->sum('nombre');
        $recoltesExistantes = $cycle->recoltes()->sum('nombre_poissons');
        $disponible = $cycle->effectif_depart - $decesExistants - $recoltesExistantes;
        if ($data['nombre'] > $disponible) {
            throw ValidationException::withMessages(['nombre' => 'La mortalité dépasse l’effectif restant du cycle.']);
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
