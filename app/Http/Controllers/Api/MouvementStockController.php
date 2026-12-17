<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\MouvementStock;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class MouvementStockController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'type' => ['sometimes', Rule::in(['entree', 'sortie', 'restitution', 'ajustement', 'suppression'])],
            'search' => ['sometimes', 'nullable', 'string', 'max:100'],
        ]);
        $perPage = min(max($request->integer('per_page', 15), 1), 100);
        $user = $request->user();
        abort_unless($user->canManage(), 403);
        $query = MouvementStock::query()->where('user_id', $user->id);

        if (isset($filters['type'])) {
            $query->where('type', $filters['type']);
        }
        if (($search = trim((string) ($filters['search'] ?? ''))) !== '') {
            $query->where(function ($builder) use ($search): void {
                $term = '%'.$search.'%';
                $builder->where('aliment_nom', 'like', $term)
                    ->orWhere('description', 'like', $term)
                    ->orWhere('reference_type', 'like', $term);
            });
        }

        return response()->json($query->orderByDesc('created_at')->orderByDesc('id')->paginate($perPage));
    }
}
