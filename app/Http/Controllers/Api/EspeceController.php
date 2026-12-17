<?php

namespace App\Http\Controllers\Api;

use App\Http\Requests\Api\EspeceRequest;
use App\Models\Espece;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class EspeceController extends ApiResourceController
{
    protected string $modelClass = Espece::class;

    protected string $formRequestClass = EspeceRequest::class;

    protected array $searchableFields = ['nom_commun', 'nom_scientifique', 'nom_local', 'description'];

    protected function query(User $user): Builder
    {
        return Espece::query()->where(fn (Builder $query) => $query
            ->whereNull('user_id')
            ->orWhere('user_id', $user->id));
    }

    protected function prepareForStore(array $data, User $user): array
    {
        return [...$data, 'user_id' => $user->id];
    }

    protected function authorizeUpdate(User $user, Model $record): void
    {
        abort_unless((int) $record->user_id === $user->id, 403);
    }

    protected function authorizeDestroy(User $user, Model $record): void
    {
        abort_unless((int) $record->user_id === $user->id, 403);
    }
}
