<?php

namespace App\Http\Controllers\Api;

use App\Http\Requests\Api\BassinRequest;
use App\Models\Bassin;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

class BassinController extends ApiResourceController
{
    protected string $modelClass = Bassin::class;

    protected string $formRequestClass = BassinRequest::class;

    protected array $searchableFields = ['nom', 'type', 'observations'];

    protected function query(User $user): Builder
    {
        return Bassin::query()->whereHas('exploitation', fn (Builder $query) => $user->constrainExploitations($query));
    }
}
