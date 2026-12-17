<?php

namespace App\Http\Controllers\Api;

use App\Http\Requests\Api\PrelevementEauRequest;
use App\Models\Bassin;
use App\Models\PrelevementEau;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class PrelevementEauController extends ApiResourceController
{
    protected string $modelClass = PrelevementEau::class;

    protected string $formRequestClass = PrelevementEauRequest::class;

    protected array $searchableFields = ['date_prelevement', 'observations'];

    protected function query(User $user): Builder
    {
        return PrelevementEau::query()->whereHas(
            'bassin.exploitation',
            fn (Builder $query) => $query->where('user_id', $user->id),
        );
    }

    protected function filterIndexQuery(Builder $query, Request $request): Builder
    {
        $filters = $request->validate(['bassin_id' => ['sometimes', 'integer', 'min:1']]);

        if (isset($filters['bassin_id'])) {
            $query->where('bassin_id', $filters['bassin_id'])
                ->orderByDesc('date_prelevement');
        }

        return $query;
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
