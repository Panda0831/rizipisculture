<?php

namespace App\Services;

use App\Models\Aliment;
use App\Models\DistributionAliment;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StockService
{
    /** @param array<string, mixed> $data */
    public function createDistribution(array $data): DistributionAliment
    {
        return DB::transaction(function () use ($data): DistributionAliment {
            $aliment = Aliment::query()->lockForUpdate()->findOrFail($data['aliment_id']);
            $quantite = (float) $data['quantite_kg'];

            $this->ensureStock($aliment, $quantite);
            $aliment->decrement('stock_actuel', $quantite);

            return DistributionAliment::query()->create($this->withTotal($data));
        });
    }

    /** @param array<string, mixed> $data */
    public function updateDistribution(DistributionAliment $distribution, array $data): DistributionAliment
    {
        return DB::transaction(function () use ($distribution, $data): DistributionAliment {
            $distribution = DistributionAliment::query()->lockForUpdate()->findOrFail($distribution->id);
            $data = array_replace($distribution->getAttributes(), $data);
            $oldAlimentId = (int) $distribution->aliment_id;
            $newAlimentId = (int) $data['aliment_id'];
            $oldQuantity = (float) $distribution->quantite_kg;
            $newQuantity = (float) $data['quantite_kg'];

            $aliments = Aliment::query()
                ->whereIn('id', array_unique([$oldAlimentId, $newAlimentId]))
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');
            $oldAliment = $aliments->get($oldAlimentId);
            $newAliment = $aliments->get($newAlimentId);

            if (! $oldAliment || ! $newAliment) {
                throw ValidationException::withMessages(['aliment_id' => 'L’aliment indiqué est introuvable.']);
            }

            $available = (float) $newAliment->stock_actuel
                + ($oldAlimentId === $newAlimentId ? $oldQuantity : 0);
            if ($available < $newQuantity) {
                $this->insufficientStock($newAliment, $newQuantity, $available);
            }

            if ($oldAlimentId !== $newAlimentId) {
                $oldAliment->increment('stock_actuel', $oldQuantity);
                $newAliment->decrement('stock_actuel', $newQuantity);
            } else {
                $newAliment->stock_actuel = round($available - $newQuantity, 2);
                $newAliment->save();
            }

            $distribution->update($this->withTotal($data));

            return $distribution->refresh();
        });
    }

    public function deleteDistribution(DistributionAliment $distribution): void
    {
        DB::transaction(function () use ($distribution): void {
            $distribution = DistributionAliment::query()->lockForUpdate()->findOrFail($distribution->id);
            $aliment = Aliment::query()->lockForUpdate()->findOrFail($distribution->aliment_id);
            $aliment->increment('stock_actuel', (float) $distribution->quantite_kg);
            $distribution->delete();
        });
    }

    private function ensureStock(Aliment $aliment, float $quantite): void
    {
        $available = (float) $aliment->stock_actuel;
        if ($available < $quantite) {
            $this->insufficientStock($aliment, $quantite, $available);
        }
    }

    private function insufficientStock(Aliment $aliment, float $quantite, float $available): never
    {
        throw ValidationException::withMessages([
            'quantite_kg' => sprintf(
                'Stock insuffisant pour %s : %.2f kg disponibles, %.2f kg demandés.',
                $aliment->nom,
                $available,
                $quantite,
            ),
        ]);
    }

    /** @param array<string, mixed> $data @return array<string, mixed> */
    private function withTotal(array $data): array
    {
        $data['montant_total'] = round((float) $data['quantite_kg'] * (float) $data['prix_unitaire_kg'], 2);

        return $data;
    }
}
