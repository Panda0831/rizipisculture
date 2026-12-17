<?php

namespace Database\Factories;

use App\Models\CycleElevage;
use App\Models\DepenseCycle;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<DepenseCycle> */
class DepenseCycleFactory extends Factory
{
    public function definition(): array
    {
        return [
            'cycle_elevage_id' => CycleElevage::factory(),
            'date_depense' => fake()->dateTimeBetween('-3 months', 'now'),
            'categorie' => fake()->randomElement(['alevins', 'energie', 'main_oeuvre', 'transport', 'traitement', 'entretien', 'autre']),
            'description' => fake()->sentence(4),
            'montant' => fake()->randomFloat(2, 100, 100000),
        ];
    }

    public function forCycle(CycleElevage $cycle): static
    {
        return $this->state(fn () => [
            'cycle_elevage_id' => $cycle->id,
            'date_depense' => fake()->dateTimeBetween($cycle->date_debut, $cycle->date_fin ?? now()),
        ]);
    }
}
