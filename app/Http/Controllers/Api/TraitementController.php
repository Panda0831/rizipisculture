<?php

namespace App\Http\Controllers\Api;

use App\Http\Requests\Api\TraitementRequest;
use App\Models\Bassin;
use App\Models\CycleElevage;
use App\Models\Traitement;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class TraitementController extends ApiResourceController
{
    protected string $modelClass = Traitement::class;

    protected string $formRequestClass = TraitementRequest::class;

    protected array $searchableFields = ['date_traitement', 'produit', 'motif', 'dose', 'responsable', 'observations'];

    protected function query(User $user): Builder
    {
        return Traitement::query()->whereHas(
            'bassin.exploitation',
            fn (Builder $query) => $user->constrainExploitations($query),
        );
    }

    protected function validateBusinessRules(array $data, User $user, ?Model $record = null): void
    {
        if (! empty($data['cycle_elevage_id'])) {
            if (! Bassin::query()
                ->whereKey($data['bassin_id'])
                ->whereHas('cycleElevages', fn (Builder $query) => $query->whereKey($data['cycle_elevage_id']))
                ->exists()) {
                $this->invalid('cycle_elevage_id', 'Le cycle indiqué ne correspond pas au bassin sélectionné.');
            }

            $this->validateEventDateInCycle(
                CycleElevage::query()->findOrFail($data['cycle_elevage_id']),
                $data['date_traitement'],
                'date_traitement',
            );
        }
    }
}
