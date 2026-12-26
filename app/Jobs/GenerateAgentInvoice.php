<?php

namespace App\Jobs;

use App\Models\Agent;
use App\Services\InvoiceBuilder;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * One job per agent per week. A failure for one agent is retried on its
 * own and never blocks the rest of the run.
 */
class GenerateAgentInvoice implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public array $backoff = [10, 60];

    /** Drop duplicate dispatches for the same agent and week for an hour. */
    public int $uniqueFor = 3600;

    public function __construct(
        public int $agentId,
        public string $periodStart,
    ) {}

    public function uniqueId(): string
    {
        return "{$this->agentId}:{$this->periodStart}";
    }

    public function handle(InvoiceBuilder $builder): void
    {
        $agent = Agent::find($this->agentId);

        if ($agent === null) {
            return; // agent removed after dispatch
        }

        $builder->build($agent, CarbonImmutable::parse($this->periodStart));
    }
}
