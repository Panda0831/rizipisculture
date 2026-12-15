<?php

namespace App\Http\Controllers\Api;

use App\Models\Mortalite;
use App\Models\CycleElevage;
use App\Models\User;
use App\Services\CycleEffectifService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\Rule;

class MortaliteController extends ApiResourceController
{
    protected string $modelClass = Mortalite::class;

    protected function rules(User $user): array
    {
        return [
            'cycle_elevage_id' => [
                'required', 'integer',
                Rule::exists('cycle_elevages', 'id')->where(fn ($query) => $query->whereIn(
                    'bassin_id',
                    fn ($subquery) => $subquery->select('bassins.id')
                        ->from('bassins')
                        ->join('exploitations', 'exploitations.id', '=', 'bassins.exploitation_id')
                        ->where('exploitations.user_id', $user->id),
                )),
            ],
            'date_deces' => ['required', 'date'],
            'nombre' => ['required', 'integer', 'min:1'],
            'cause' => ['nullable', 'string', 'max:255'],
            'observations' => ['nullable', 'string'],
        ];
    }

    protected function query(User $user): Builder
    {
        return Mortalite::query()->whereHas(
            'cycleElevage.bassin.exploitation',
            fn (Builder $query) => $query->where('user_id', $user->id),
        );
    }

    protected function validateBusinessRules(array $data, User $user, ?Model $record = null): void
    {
        $cycle = CycleElevage::query()->findOrFail($data['cycle_elevage_id']);
        if ($cycle->statut !== 'en_cours') return;

        $decesExistants = $cycle->mortalites()->when($record, fn (Builder $query) => $query->where('id', '!=', $record->getKey()))->sum('nombre');
        $recoltesExistantes = $cycle->recoltes()->sum('nombre_poissons');
        $disponible = $cycle->effectif_depart - $decesExistants - $recoltesExistantes;
        if ($data['nombre'] > $disponible) {
            throw ValidationException::withMessages(['nombre' => 'La mortalité dépasse l’effectif restant du cycle.']);
        }
    }

    protected function afterStore(Model $record): void { app(CycleEffectifService::class)->recalculer($record->cycle_elevage_id); }

    protected function afterUpdate(Model $record, array $previous): void
    {
        $service = app(CycleEffectifService::class);
        $service->recalculer((int) $previous['cycle_elevage_id']);
        if ((int) $previous['cycle_elevage_id'] !== (int) $record->cycle_elevage_id) $service->recalculer($record->cycle_elevage_id);
    }

    protected function afterDestroy(Model $record): void { app(CycleEffectifService::class)->recalculer($record->cycle_elevage_id); }
}
