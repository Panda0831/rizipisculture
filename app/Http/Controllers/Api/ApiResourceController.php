<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\ApiResourceRequest;
use App\Models\CycleElevage;
use App\Models\DepenseCycle;
use App\Models\DistributionAliment;
use App\Models\Mortalite;
use App\Models\PrelevementEau;
use App\Models\Recolte;
use App\Models\Traitement;
use App\Models\User;
use App\Models\Vente;
use App\Services\DashboardCache;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

abstract class ApiResourceController extends Controller
{
    /** @var class-string<Model> */
    protected string $modelClass;

    /** @var class-string<ApiResourceRequest> */
    protected string $formRequestClass;

    /** @var list<string> */
    protected array $searchableFields = [];

    abstract protected function query(User $user): Builder;

    public function index(Request $request): JsonResponse
    {
        abort_unless($request->user()->isAdmin() || $request->user()->role === User::ROLE_MANAGER || $this->agentCanRead(), 403);
        $perPage = min(max($request->integer('per_page', 15), 1), 100);
        $filters = $request->validate(['search' => ['sometimes', 'nullable', 'string', 'max:100']]);
        $query = $this->filterIndexQuery($this->query($request->user()), $request);

        if (($search = trim((string) ($filters['search'] ?? ''))) !== '' && $this->searchableFields !== []) {
            $query->where(function (Builder $searchQuery) use ($search): void {
                foreach ($this->searchableFields as $field) {
                    $searchQuery->orWhere($field, 'like', '%'.$search.'%');
                }
            });
        }

        return response()->json($query->paginate($perPage));
    }

    public function store(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user->canManage() || ($user->role === User::ROLE_AGENT && $this->agentCanCreate()), 403);
        $data = $this->validatedInput();
        $this->validateBusinessRules($data, $user);
        $data = $this->prepareForStore($data, $user);
        $this->authorizeStore($user, $data);
        $modelClass = $this->modelClass;

        $record = DB::transaction(function () use ($modelClass, $data): Model {
            $record = $modelClass::query()->create($data);
            $this->afterStore($record);

            return $record;
        });
        app(DashboardCache::class)->forget((int) $user->id);

        return response()->json($record, 201);
    }

    public function show(Request $request, int $id): JsonResponse
    {
        abort_unless($request->user()->isAdmin() || $request->user()->role === User::ROLE_MANAGER || $this->agentCanRead(), 403);

        return response()->json($this->findForUser($request->user(), $id));
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        abort_unless($user->canManage(), 403);
        $record = $this->findForUser($user, $id);
        $this->authorizeUpdate($user, $record);
        $data = $this->validatedInput();
        $this->validateBusinessRules(array_replace($record->getAttributes(), $data), $user, $record);
        $data = $this->prepareForUpdate($data, $user, $record);
        $updated = DB::transaction(function () use ($record, $data): Model {
            $previous = $record->getAttributes();
            $record->update($data);
            $this->afterUpdate($record->refresh(), $previous);

            return $record->refresh();
        });
        app(DashboardCache::class)->forget((int) $user->id);

        return response()->json($updated);
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        abort_unless($user->canManage(), 403);
        $record = $this->findForUser($user, $id);
        $this->authorizeDestroy($user, $record);

        try {
            DB::transaction(function () use ($record): void {
                $this->beforeDestroy($record);
                $record->delete();
                $this->afterDestroy($record);
            });
        } catch (QueryException) {
            return response()->json([
                'message' => 'Cette ressource est encore utilisée et ne peut pas être supprimée.',
            ], 409);
        }
        app(DashboardCache::class)->forget((int) $user->id);

        return response()->json(null, 204);
    }

    protected function validateBusinessRules(array $data, User $user, ?Model $record = null): void
    {
        // Override in a resource controller when cross-field validation is needed.
    }

    protected function agentCanRead(): bool
    {
        return ! in_array($this->modelClass, [Vente::class, DepenseCycle::class], true);
    }

    protected function agentCanCreate(): bool
    {
        return in_array($this->modelClass, [
            DistributionAliment::class,
            Mortalite::class,
            PrelevementEau::class,
            Traitement::class,
            Recolte::class,
        ], true);
    }

    /** @return array<string, mixed> */
    protected function validatedInput(): array
    {
        /** @var ApiResourceRequest $request */
        $request = app($this->formRequestClass);

        return $request->validated();
    }

    /** @param array<string, mixed> $data */
    protected function authorizeStore(User $user, array $data): void {}

    protected function authorizeUpdate(User $user, Model $record): void {}

    protected function authorizeDestroy(User $user, Model $record): void {}

    protected function filterIndexQuery(Builder $query, Request $request): Builder
    {
        return $query;
    }

    protected function prepareForStore(array $data, User $user): array
    {
        return $data;
    }

    protected function prepareForUpdate(array $data, User $user, Model $record): array
    {
        return $data;
    }

    protected function afterStore(Model $record): void {}

    /** @param array<string, mixed> $previous */
    protected function afterUpdate(Model $record, array $previous): void {}

    protected function beforeDestroy(Model $record): void {}

    protected function afterDestroy(Model $record): void {}

    protected function findForUser(User $user, int $id): Model
    {
        return $this->query($user)->findOrFail($id);
    }

    protected function invalid(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }

    protected function validateEventDateInCycle(CycleElevage $cycle, string $date, string $field): void
    {
        $eventDate = Carbon::parse($date)->toDateString();
        if ($eventDate < $cycle->date_debut->toDateString()) {
            $this->invalid($field, 'La date de l’événement ne peut pas précéder le début du cycle.');
        }
        if ($cycle->date_fin !== null && $eventDate > $cycle->date_fin->toDateString()) {
            $this->invalid($field, 'La date de l’événement ne peut pas dépasser la clôture du cycle.');
        }
    }
}
