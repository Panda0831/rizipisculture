<?php

namespace App\Http\Controllers\Api;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class UserManagementController
{
    public function me(Request $request): JsonResponse
    {
        $user = $request->user()->load('exploitation:id,nom');

        return response()->json([
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role,
            'exploitation_id' => $user->exploitation_id,
            'exploitation' => $user->exploitation,
        ]);
    }

    public function index(Request $request): JsonResponse
    {
        Gate::forUser($request->user())->authorize('viewAny', User::class);

        return response()->json(User::query()->with('exploitation:id,nom')->orderBy('name')->paginate(25));
    }

    public function store(Request $request): JsonResponse
    {
        Gate::forUser($request->user())->authorize('create', User::class);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
            'role' => ['required', Rule::in([User::ROLE_MANAGER, User::ROLE_AGENT])],
            'exploitation_id' => ['nullable', 'integer', 'exists:exploitations,id'],
        ]);
        $user = User::query()->create($data);

        return response()->json($user->load('exploitation:id,nom'), 201);
    }

    public function update(Request $request, User $managedUser): JsonResponse
    {
        Gate::forUser($request->user())->authorize('update', $managedUser);
        $data = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'email' => ['sometimes', 'required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($managedUser->id)],
            'password' => ['sometimes', 'required', 'string', 'min:8'],
            'role' => ['sometimes', 'required', Rule::in([User::ROLE_MANAGER, User::ROLE_AGENT])],
            'exploitation_id' => ['sometimes', 'nullable', 'integer', 'exists:exploitations,id'],
        ]);
        $managedUser->update($data);

        return response()->json($managedUser->refresh()->load('exploitation:id,nom'));
    }
}
