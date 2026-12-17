<?php

namespace App\Services;

use App\Models\Aliment;
use App\Models\DistributionAliment;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StockService
{
    public function restock(Aliment $aliment, float $quantite, ?string $description = null): Aliment
    {
        return DB::transaction(function () use ($aliment, $quantite, $description): Aliment {
            $aliment = Aliment::query()->lockForUpdate()->findOrFail($aliment->id);
            $stockAvant = (float) $aliment->stock_actuel;
            $stockApres = round($stockAvant + $quantite, 2);

            if ($stockApres > 99999999.99) {
                throw ValidationException::withMessages([
                    'quantite_kg' => 'Le réapprovisionnement dépasse la capacité de stock autorisée.',
                ]);
            }

            $aliment->update(['stock_actuel' => $stockApres]);
            app(MouvementStockService::class)->enregistrer(
                $aliment->refresh(),
                'entree',
                $stockAvant,
                $stockApres,
                $description ? 'Réapprovisionnement : '.$description : 'Réapprovisionnement du stock',
                'restock_aliment',
                $aliment->id,
            );

            return $aliment->refresh();
        });
    }

    /** @param array<string, mixed> $data */
    public function createDistribution(array $data): DistributionAliment
    {
        return DB::transaction(function () use ($data): DistributionAliment {
            $aliment = Aliment::query()->lockForUpdate()->findOrFail($data['aliment_id']);
            $quantite = (float) $data['quantite_kg'];

            $this->ensureStock($aliment, $quantite);
            $stockAvant = (float) $aliment->stock_actuel;
            $aliment->decrement('stock_actuel', $quantite);
            $distribution = DistributionAliment::query()->create($this->withTotal($data));
            app(MouvementStockService::class)->enregistrer(
                $aliment->refresh(), 'sortie', $stockAvant, (float) $aliment->stock_actuel,
                'Distribution d’aliment', 'distribution_aliment', $distribution->id,
            );

            return $distribution;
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
                $oldStockBefore = (float) $oldAliment->stock_actuel;
                $newStockBefore = (float) $newAliment->stock_actuel;
                $oldAliment->increment('stock_actuel', $oldQuantity);
                $newAliment->decrement('stock_actuel', $newQuantity);
                app(MouvementStockService::class)->enregistrer(
                    $oldAliment->refresh(), 'restitution', $oldStockBefore, (float) $oldAliment->stock_actuel,
                    'Changement d’aliment dans une distribution', 'distribution_aliment', $distribution->id,
                );
                app(MouvementStockService::class)->enregistrer(
                    $newAliment->refresh(), 'sortie', $newStockBefore, (float) $newAliment->stock_actuel,
                    'Distribution d’aliment', 'distribution_aliment', $distribution->id,
                );
            } else {
                $stockBefore = (float) $newAliment->stock_actuel;
                $newAliment->stock_actuel = round($available - $newQuantity, 2);
                $newAliment->save();
                $movementType = $newQuantity > $oldQuantity ? 'sortie' : 'restitution';
                app(MouvementStockService::class)->enregistrer(
                    $newAliment->refresh(), $movementType, $stockBefore, (float) $newAliment->stock_actuel,
                    'Ajustement de quantité dans une distribution', 'distribution_aliment', $distribution->id,
                );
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
            $stockAvant = (float) $aliment->stock_actuel;
            $aliment->increment('stock_actuel', (float) $distribution->quantite_kg);
            app(MouvementStockService::class)->enregistrer(
                $aliment->refresh(), 'restitution', $stockAvant, (float) $aliment->stock_actuel,
                'Suppression d’une distribution', 'distribution_aliment', $distribution->id,
            );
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
