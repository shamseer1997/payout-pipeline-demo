<?php

namespace App\Services;

use App\Models\Agent;
use App\Models\Invoice;
use Carbon\CarbonImmutable;

/**
 * Builds one agent's invoice for one week.
 *
 * The totals come from aggregate SQL (SUM/COUNT) instead of loading
 * every sale into memory, so the cost stays flat as sales grow.
 * The (agent_id, period_start) unique key makes re-runs safe.
 */
class InvoiceBuilder
{
    public function build(Agent $agent, CarbonImmutable $periodStart): Invoice
    {
        $from = $periodStart->startOfDay();
        $until = $from->addWeek(); // exclusive upper bound

        $sales = $agent->sales()
            ->where('sold_at', '>=', $from)
            ->where('sold_at', '<', $until)
            ->selectRaw('COUNT(*) as sales_count, COALESCE(SUM(amount), 0) as sales_total')
            ->toBase()
            ->first();

        $collectionsTotal = (int) $agent->collections()
            ->where('collected_at', '>=', $from)
            ->where('collected_at', '<', $until)
            ->sum('amount');

        $salesTotal = (int) $sales->sales_total;
        $commissionTotal = intdiv($salesTotal * $agent->commission_rate_bp, 10_000);

        return Invoice::updateOrCreate(
            ['agent_id' => $agent->id, 'period_start' => $from->toDateString()],
            [
                'period_end' => $until->subDay()->toDateString(),
                'sales_count' => (int) $sales->sales_count,
                'sales_total' => $salesTotal,
                'commission_total' => $commissionTotal,
                'collections_total' => $collectionsTotal,
                'balance_due' => $salesTotal - $commissionTotal - $collectionsTotal,
                'generated_at' => now(),
            ],
        );
    }
}
