<?php

namespace App\Http\Controllers\Api;

use App\Models\Aliment;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AlimentController extends ApiResourceController
{
    protected string $modelClass = Aliment::class;

    protected function rules(User $user): array
    {
        return [
            'exploitation_id' => [
                'required', 'integer',
                Rule::exists('exploitations', 'id')->where('user_id', $user->id),
            ],
            'nom' => ['required', 'string', 'max:255'],
            'type' => ['nullable', 'string', 'max:100'],
            'proteines_pourcent' => ['nullable', 'numeric', 'between:0,100'],
            'prix_unitaire' => ['nullable', 'numeric', 'min:0'],
            'unite' => ['sometimes', 'string', 'max:20'],
            'stock_actuel' => ['sometimes', 'numeric', 'min:0'],
            'stock_minimum' => ['sometimes', 'numeric', 'min:0'],
        ];
    }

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
