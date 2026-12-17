<?php

namespace App\Http\Controllers\Api;

use App\Http\Requests\Api\DepenseCycleRequest;
use App\Models\CycleElevage;
use App\Models\DepenseCycle;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class DepenseCycleController extends ApiResourceController
{
    protected string $modelClass = DepenseCycle::class;

    protected string $formRequestClass = DepenseCycleRequest::class;

    protected array $searchableFields = ['categorie', 'description', 'date_depense'];

    protected function query(User $user): Builder
    {
        return DepenseCycle::query()->whereHas(
            'cycleElevage.bassin.exploitation',
            fn (Builder $query) => $user->constrainExploitations($query),
        );
    }

    protected function validateBusinessRules(array $data, User $user, ?Model $record = null): void
    {
        $cycle = CycleElevage::query()->findOrFail($data['cycle_elevage_id']);
        $this->validateEventDateInCycle($cycle, $data['date_depense'], 'date_depense');
    }
}
