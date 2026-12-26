<?php

namespace Database\Factories;

use App\Models\Agent;
use Illuminate\Database\Eloquent\Factories\Factory;

class SaleFactory extends Factory
{
    public function definition(): array
    {
        return [
            'agent_id' => Agent::factory(),
            'amount' => $this->faker->numberBetween(500, 20000),
            'sold_at' => $this->faker->dateTimeBetween('-14 days'),
        ];
    }
}
