<?php

namespace App\Http\Controllers\Api;

use App\Http\Requests\Api\PrelevementEauRequest;
use App\Models\Bassin;
use App\Models\PrelevementEau;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class PrelevementEauController extends ApiResourceController
{
    protected string $modelClass = PrelevementEau::class;

    protected string $formRequestClass = PrelevementEauRequest::class;

    protected function query(User $user): Builder
    {
        return PrelevementEau::query()->whereHas(
            'bassin.exploitation',
            fn (Builder $query) => $query->where('user_id', $user->id),
        );
    }

    protected function validateBusinessRules(array $data, User $user, ?Model $record = null): void
    {
        if (! empty($data['cycle_elevage_id']) && ! Bassin::query()
            ->whereKey($data['bassin_id'])
            ->whereHas('cycleElevages', fn (Builder $query) => $query->whereKey($data['cycle_elevage_id']))
            ->exists()) {
            $this->invalid('cycle_elevage_id', 'Le cycle indiqué ne correspond pas au bassin sélectionné.');
        }
    }
}
