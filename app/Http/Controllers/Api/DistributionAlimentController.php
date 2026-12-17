<?php

namespace App\Http\Controllers\Api;

use App\Http\Requests\Api\DistributionAlimentRequest;
use App\Models\Aliment;
use App\Models\CycleElevage;
use App\Models\DistributionAliment;
use App\Models\User;
use App\Services\DashboardCache;
use App\Services\StockService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DistributionAlimentController extends ApiResourceController
{
    protected string $modelClass = DistributionAliment::class;

    protected string $formRequestClass = DistributionAlimentRequest::class;

    protected array $searchableFields = ['date_distribution', 'heure', 'observations'];

    protected function query(User $user): Builder
    {
        return DistributionAliment::query()->whereHas(
            'cycleElevage.bassin.exploitation',
            fn (Builder $query) => $user->constrainExploitations($query),
        );
    }

    protected function validateBusinessRules(array $data, User $user, ?Model $record = null): void
    {
        $cycle = CycleElevage::query()->findOrFail($data['cycle_elevage_id']);
        $this->validateEventDateInCycle($cycle, $data['date_distribution'], 'date_distribution');
    }

    protected function authorizeUpdate(User $user, Model $record): void
    {
        abort_unless(Aliment::query()->whereKey($record->aliment_id)
            ->whereHas('exploitation', fn (Builder $query) => $query->where('user_id', $user->id))
            ->exists(), 403);
    }

    protected function authorizeDestroy(User $user, Model $record): void
    {
        abort_unless(Aliment::query()->whereKey($record->aliment_id)
            ->whereHas('exploitation', fn (Builder $query) => $query->where('user_id', $user->id))
            ->exists(), 403);
    }

    public function store(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user->canManage() || $user->role === User::ROLE_AGENT, 403);
        $data = $this->validatedInput();
        $this->validateBusinessRules($data, $user);

        $distribution = app(StockService::class)->createDistribution($data);
        app(DashboardCache::class)->forget((int) $user->id);

        return response()->json($distribution, 201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        abort_unless($user->canManage(), 403);
        $record = $this->findForUser($user, $id);
        $this->authorizeUpdate($user, $record);
        $data = $this->validatedInput();
        $this->validateBusinessRules(array_replace($record->getAttributes(), $data), $user, $record);
        $distribution = app(StockService::class)->updateDistribution($record, $data);
        app(DashboardCache::class)->forget((int) $user->id);

        return response()->json($distribution);
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        abort_unless($user->canManage(), 403);
        $record = $this->findForUser($user, $id);
        $this->authorizeDestroy($user, $record);

        try {
            app(StockService::class)->deleteDistribution($record);
        } catch (QueryException) {
            return response()->json([
                'message' => 'Cette ressource est encore utilisée et ne peut pas être supprimée.',
            ], 409);
        }
        app(DashboardCache::class)->forget((int) $user->id);

        return response()->json(null, 204);
    }
}
