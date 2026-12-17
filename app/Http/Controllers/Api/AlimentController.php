<?php

namespace App\Http\Controllers\Api;

use App\Http\Requests\Api\AlimentRequest;
use App\Http\Requests\Api\RestockAlimentRequest;
use App\Models\Aliment;
use App\Models\User;
use App\Services\DashboardCache;
use App\Services\MouvementStockService;
use App\Services\StockService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AlimentController extends ApiResourceController
{
    protected string $modelClass = Aliment::class;

    protected string $formRequestClass = AlimentRequest::class;

    protected array $searchableFields = ['nom', 'type', 'unite'];

    protected function query(User $user): Builder
    {
        return Aliment::query()->where(function ($query) use ($user): void {
            $query->whereNull('exploitation_id')
                ->orWhereHas('exploitation', fn (Builder $owner) => $user->constrainExploitations($owner));
        });
    }

    protected function filterIndexQuery(Builder $query, Request $request): Builder
    {
        if ($request->boolean('owned_by_me')) {
            $query->whereNotNull('exploitation_id')
                ->whereHas('exploitation', fn (Builder $owner) => $request->user()->constrainExploitations($owner));
        }

        return $query;
    }

    public function restock(RestockAlimentRequest $request, int $aliment): JsonResponse
    {
        $user = $request->user();
        abort_unless($user->canManage(), 403);

        $record = $this->query($user)->findOrFail($aliment);
        abort_unless($record->exploitation_id !== null, 403);

        $data = $request->validated();
        $restocked = app(StockService::class)->restock(
            $record,
            (float) $data['quantite_kg'],
            $data['description'] ?? null,
        );
        app(DashboardCache::class)->forget((int) $user->id);

        return response()->json($restocked);
    }

    protected function afterStore(Model $record): void
    {
        $stock = (float) $record->stock_actuel;
        if ($stock > 0) {
            app(MouvementStockService::class)->enregistrer(
                $record, 'entree', 0, $stock, 'Stock initial à la création', 'aliment', $record->id,
            );
        }
    }

    protected function afterUpdate(Model $record, array $previous): void
    {
        $stockAvant = (float) ($previous['stock_actuel'] ?? 0);
        $stockApres = (float) $record->stock_actuel;
        if ($stockAvant !== $stockApres) {
            app(MouvementStockService::class)->enregistrer(
                $record, 'ajustement', $stockAvant, $stockApres,
                'Ajustement manuel du stock', 'aliment', $record->id,
            );
        }
    }

    protected function beforeDestroy(Model $record): void
    {
        $stock = (float) $record->stock_actuel;
        if ($stock > 0) {
            app(MouvementStockService::class)->enregistrer(
                $record, 'suppression', $stock, 0, 'Stock restant à la suppression de l’aliment', 'aliment', $record->id,
            );
        }
    }

    protected function authorizeUpdate(User $user, Model $record): void
    {
        abort_unless($record->exploitation_id !== null, 403);
    }

    protected function authorizeDestroy(User $user, Model $record): void
    {
        abort_unless($record->exploitation_id !== null, 403);
    }
}
