<?php

namespace App\Http\Controllers\Api;

use App\Models\Recolte;
use App\Models\CycleElevage;
use App\Models\User;
use App\Services\CycleEffectifService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class RecolteController extends ApiResourceController
{
    protected string $modelClass = Recolte::class;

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
            'date_recolte' => ['required', 'date'],
            'type' => ['sometimes', Rule::in(['partielle', 'totale'])],
            'quantite_kg' => ['required', 'numeric', 'gt:0'],
            'nombre_poissons' => ['nullable', 'integer', 'min:0'],
            'poids_moyen_g' => ['nullable', 'numeric', 'min:0'],
            'prix_vente_unitaire_kg' => ['nullable', 'numeric', 'min:0'],
            'observations' => ['nullable', 'string'],
        ];
    }

    protected function query(User $user): Builder
    {
        return Recolte::query()->whereHas(
            'cycleElevage.bassin.exploitation',
            fn (Builder $query) => $query->where('user_id', $user->id),
        );
    }

    protected function validateBusinessRules(array $data, User $user, ?Model $record = null): void
    {
        if (empty($data['nombre_poissons'])) return;

        $cycle = CycleElevage::query()->findOrFail($data['cycle_elevage_id']);
        if ($cycle->statut !== 'en_cours') return;

        $deces = $cycle->mortalites()->sum('nombre');
        $recoltes = $cycle->recoltes()
            ->when($record, fn (Builder $query) => $query->where('id', '!=', $record->getKey()))
            ->sum('nombre_poissons');
        $disponible = $cycle->effectif_depart - $deces - $recoltes;
        if ($data['nombre_poissons'] > $disponible) {
            throw ValidationException::withMessages(['nombre_poissons' => 'La récolte dépasse l’effectif restant du cycle.']);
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
