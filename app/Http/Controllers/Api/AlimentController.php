<?php

namespace App\Http\Controllers\Api;

use App\Http\Requests\Api\AlimentRequest;
use App\Models\Aliment;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class AlimentController extends ApiResourceController
{
    protected string $modelClass = Aliment::class;

    protected string $formRequestClass = AlimentRequest::class;

    protected function query(User $user): Builder
    {
        return Aliment::query()->where(function ($query) use ($user): void {
            $query->whereNull('exploitation_id')
                ->orWhereHas('exploitation', fn (Builder $owner) => $owner->where('user_id', $user->id));
        });
    }

    protected function filterIndexQuery(Builder $query, Request $request): Builder
    {
        if ($request->boolean('owned_by_me')) {
            $query->whereNotNull('exploitation_id')
                ->whereHas('exploitation', fn (Builder $owner) => $owner->where('user_id', $request->user()->id));
        }

        return $query;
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
