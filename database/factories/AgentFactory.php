<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class AgentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'code' => 'AG-'.$this->faker->unique()->numerify('#####'),
            'name' => $this->faker->name(),
            'commission_rate_bp' => $this->faker->randomElement([500, 750, 1000]),
            'is_active' => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(['is_active' => false]);
    }
}
