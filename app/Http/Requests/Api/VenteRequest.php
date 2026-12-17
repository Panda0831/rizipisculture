<?php

namespace App\Http\Requests\Api;

use Illuminate\Validation\Rule;

class VenteRequest extends ApiResourceRequest
{
    protected function resourceRules(): array
    {
        $exploitationIds = $this->accessibleExploitationIds();

        return [
            'recolte_id' => [
                'required', 'integer',
                Rule::exists('recoltes', 'id')->where(fn ($query) => $query->whereIn(
                    'cycle_elevage_id',
                    fn ($subquery) => $subquery->select('cycle_elevages.id')
                        ->from('cycle_elevages')
                        ->join('bassins', 'bassins.id', '=', 'cycle_elevages.bassin_id')
                        ->join('exploitations', 'exploitations.id', '=', 'bassins.exploitation_id')
                        ->when($exploitationIds !== null, fn ($scope) => $scope->whereIn('exploitations.id', $exploitationIds)),
                )),
            ],
            'date_vente' => ['required', 'date', 'before_or_equal:today'],
            'client_nom' => ['required', 'string', 'max:255'],
            'client_contact' => ['nullable', 'string', 'max:255'],
            'quantite_kg' => ['required', 'numeric', 'gt:0'],
            'prix_unitaire_kg' => ['required', 'numeric', 'min:0'],
            'mode_paiement' => ['sometimes', Rule::in(['especes', 'cheque', 'virement', 'autre'])],
            'statut' => ['sometimes', Rule::in(['en_attente', 'payee', 'annulee'])],
            'numero_facture' => ['nullable', 'string', 'max:50'],
            'notes' => ['nullable', 'string'],
        ];
    }
}
