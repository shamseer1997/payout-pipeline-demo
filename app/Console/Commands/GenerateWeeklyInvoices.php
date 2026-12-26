<?php

namespace App\Console\Commands;

use App\Jobs\GenerateAgentInvoice;
use App\Models\Agent;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;

class GenerateWeeklyInvoices extends Command
{
    protected $signature = 'invoices:generate
        {--week= : Any date inside the week to bill (Y-m-d). Defaults to last week.}';

    protected $description = 'Queue one invoice job per active agent for a Monday-to-Sunday week';

    public function handle(): int
    {
        $date = $this->option('week')
            ? CarbonImmutable::parse($this->option('week'))
            : CarbonImmutable::now()->subWeek();

        $periodStart = $date->startOfWeek(CarbonImmutable::MONDAY)->toDateString();
        $queued = 0;

        // chunkById keeps memory flat however many agents there are.
        Agent::active()->select('id')->chunkById(200, function ($agents) use ($periodStart, &$queued) {
            foreach ($agents as $agent) {
                GenerateAgentInvoice::dispatch($agent->id, $periodStart);
                $queued++;
            }
        });

        $this->info("Queued {$queued} invoice job(s) for the week starting {$periodStart}.");

        return self::SUCCESS;
    }
}
