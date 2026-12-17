<?php

namespace App\Http\Controllers\Api;

use App\Http\Requests\Api\PrelevementEauRequest;
use App\Jobs\StoreCriticalOxygenNotification;
use App\Models\Bassin;
use App\Models\CycleElevage;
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
            fn (Builder $query) => $user->constrainExploitations($query),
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
        if (! empty($data['cycle_elevage_id'])) {
            if (! Bassin::query()
                ->whereKey($data['bassin_id'])
                ->whereHas('cycleElevages', fn (Builder $query) => $query->whereKey($data['cycle_elevage_id']))
                ->exists()) {
                $this->invalid('cycle_elevage_id', 'Le cycle indiqué ne correspond pas au bassin sélectionné.');
            }

            $this->validateEventDateInCycle(
                CycleElevage::query()->findOrFail($data['cycle_elevage_id']),
                $data['date_prelevement'],
                'date_prelevement',
            );
        }
    }

    protected function afterStore(Model $record): void
    {
        $this->queueCriticalOxygenNotification($record);
    }

    protected function afterUpdate(Model $record, array $previous): void
    {
        $wasCritical = isset($previous['oxygene_mg_l']) && (float) $previous['oxygene_mg_l'] < 3;
        if (! $wasCritical) {
            $this->queueCriticalOxygenNotification($record);
        }
    }

    private function queueCriticalOxygenNotification(Model $record): void
    {
        if (! $record instanceof PrelevementEau || $record->oxygene_mg_l === null || (float) $record->oxygene_mg_l >= 3) {
            return;
        }

        $record->loadMissing('bassin.exploitation');
        StoreCriticalOxygenNotification::dispatch(
            (int) $record->bassin->exploitation->user_id,
            [
                'type' => 'oxygene_critique',
                'prelevement_id' => (int) $record->id,
                'bassin_id' => (int) $record->bassin_id,
                'date_prelevement' => $record->date_prelevement?->toISOString(),
                'oxygene_mg_l' => (float) $record->oxygene_mg_l,
                'message' => 'Oxygène dissous inférieur au seuil critique de 3 mg/L.',
            ],
        );
    }
}
