<?php

namespace Database\Seeders;

use App\Models\Agent;
use App\Models\Collection;
use App\Models\Sale;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /** Demo data only: 50 fictional agents with two weeks of sales. */
    public function run(): void
    {
        Agent::factory()->count(45)->create()->each(function (Agent $agent) {
            Sale::factory()->count(40)->for($agent)->create();
            Collection::factory()->count(3)->for($agent)->create();
        });

        Agent::factory()->count(5)->inactive()->create();
    }
}
