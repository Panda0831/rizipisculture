<?php

namespace App\Http\Controllers\Api;

use App\Models\Aliment;
use App\Models\DistributionAliment;
use App\Models\User;
use App\Services\StockService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class DistributionAlimentController extends ApiResourceController
{
    protected string $modelClass = DistributionAliment::class;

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
            'aliment_id' => [
                'required', 'integer',
                Rule::exists('aliments', 'id')->where(fn ($query) => $query
                    ->whereNotNull('exploitation_id')
                    ->whereIn('exploitation_id', fn ($subquery) => $subquery
                        ->select('id')->from('exploitations')->where('user_id', $user->id))),
            ],
            'date_distribution' => ['required', 'date'],
            'quantite_kg' => ['required', 'numeric', 'gt:0'],
            'prix_unitaire_kg' => ['required', 'numeric', 'min:0'],
            'heure' => ['nullable', 'date_format:H:i'],
            'observations' => ['nullable', 'string'],
        ];
    }

    protected function query(User $user): Builder
    {
        return DistributionAliment::query()->whereHas(
            'cycleElevage.bassin.exploitation',
            fn (Builder $query) => $query->where('user_id', $user->id),
        );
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
        $data = $request->validate($this->rules($user));
        $this->validateBusinessRules($data, $user);

        $distribution = app(StockService::class)->createDistribution($data);

        return response()->json($distribution, 201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        $record = $this->findForUser($user, $id);
        $this->authorizeUpdate($user, $record);
        $rules = $this->rules($user);

        foreach ($rules as $field => $fieldRules) {
            $rules[$field] = array_map(
                static fn (mixed $rule): mixed => $rule === 'required' ? 'sometimes' : $rule,
                (array) $fieldRules,
            );
        }

        $data = $request->validate($rules);
        $this->validateBusinessRules(array_replace($record->getAttributes(), $data), $user, $record);
        $distribution = app(StockService::class)->updateDistribution($record, $data);

        return response()->json($distribution);
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        $record = $this->findForUser($user, $id);
        $this->authorizeDestroy($user, $record);

        try {
            app(StockService::class)->deleteDistribution($record);
        } catch (QueryException) {
            return response()->json([
                'message' => 'Cette ressource est encore utilisée et ne peut pas être supprimée.',
            ], 409);
        }

        return response()->json(null, 204);
    }
}
