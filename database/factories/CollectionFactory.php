<?php

namespace Database\Factories;

use App\Models\Agent;
use Illuminate\Database\Eloquent\Factories\Factory;

class CollectionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'agent_id' => Agent::factory(),
            'reference' => 'COL-'.$this->faker->unique()->bothify('########'),
            'amount' => $this->faker->numberBetween(1000, 50000),
            'collected_at' => $this->faker->dateTimeBetween('-14 days'),
        ];
    }
}
