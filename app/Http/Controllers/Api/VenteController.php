<?php

namespace App\Http\Controllers\Api;

use App\Http\Requests\Api\VenteRequest;
use App\Models\Recolte;
use App\Models\User;
use App\Models\Vente;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class VenteController extends ApiResourceController
{
    protected string $modelClass = Vente::class;

    protected string $formRequestClass = VenteRequest::class;

    protected array $searchableFields = ['date_vente', 'client_nom', 'client_contact', 'mode_paiement', 'numero_facture', 'statut', 'notes'];

    public function store(Request $request): JsonResponse
    {
        return DB::transaction(fn (): JsonResponse => parent::store($request));
    }

    public function update(Request $request, int $id): JsonResponse
    {
        return DB::transaction(fn (): JsonResponse => parent::update($request, $id));
    }

    protected function query(User $user): Builder
    {
        return Vente::query()->whereHas(
            'recolte.cycleElevage.bassin.exploitation',
            fn (Builder $query) => $user->constrainExploitations($query),
        );
    }

    protected function validateBusinessRules(array $data, User $user, ?Model $record = null): void
    {
        $harvest = Recolte::query()
            ->with('cycleElevage')
            ->lockForUpdate()
            ->findOrFail($data['recolte_id']);
        $saleDate = Carbon::parse($data['date_vente'])->toDateString();
        if ($saleDate < $harvest->date_recolte->toDateString()) {
            $this->invalid('date_vente', 'La date de vente ne peut pas précéder la récolte associée.');
        }

        $this->validateEventDateInCycle($harvest->cycleElevage, $data['date_vente'], 'date_vente');

        $sales = $harvest->ventes()->where('statut', '!=', 'annulee');
        if ($record instanceof Vente) {
            $sales->where('ventes.id', '!=', $record->getKey());
        }

        $alreadySoldKg = (float) $sales->sum('quantite_kg');
        $quantityToSellKg = ($data['statut'] ?? 'en_attente') === 'annulee'
            ? 0
            : (float) $data['quantite_kg'];

        if (round($alreadySoldKg + $quantityToSellKg, 2) > (float) $harvest->quantite_kg) {
            $this->invalid('quantite_kg', 'La quantité vendue dépasse la quantité disponible pour cette récolte.');
        }
    }

    protected function prepareForStore(array $data, User $user): array
    {
        return $this->withTotal($data);
    }

    protected function prepareForUpdate(array $data, User $user, Model $record): array
    {
        return $this->withTotal(array_replace($record->getAttributes(), $data));
    }

    private function withTotal(array $data): array
    {
        $data['montant_total'] = round((float) $data['quantite_kg'] * (float) $data['prix_unitaire_kg'], 2);

        return $data;
    }
}
