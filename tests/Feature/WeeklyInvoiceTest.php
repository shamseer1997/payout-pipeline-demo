<?php

namespace Tests\Feature;

use App\Jobs\GenerateAgentInvoice;
use App\Models\Agent;
use App\Models\Collection;
use App\Models\Invoice;
use App\Models\Sale;
use App\Services\InvoiceBuilder;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class WeeklyInvoiceTest extends TestCase
{
    use RefreshDatabase;

    private CarbonImmutable $monday;

    protected function setUp(): void
    {
        parent::setUp();
        $this->monday = CarbonImmutable::parse('2026-03-02'); // a Monday
    }

    public function test_invoice_totals_only_include_the_billed_week(): void
    {
        $agent = Agent::factory()->create(['commission_rate_bp' => 1000]); // 10%

        // Inside the week, including both edges.
        Sale::factory()->for($agent)->create(['amount' => 10_000, 'sold_at' => '2026-03-02 00:00:00']);
        Sale::factory()->for($agent)->create(['amount' => 5_000, 'sold_at' => '2026-03-08 23:59:59']);
        // Outside the week on either side.
        Sale::factory()->for($agent)->create(['amount' => 99_999, 'sold_at' => '2026-03-01 23:59:59']);
        Sale::factory()->for($agent)->create(['amount' => 99_999, 'sold_at' => '2026-03-09 00:00:00']);

        Collection::factory()->for($agent)->create(['amount' => 4_000, 'collected_at' => '2026-03-04 12:00:00']);
        Collection::factory()->for($agent)->create(['amount' => 99_999, 'collected_at' => '2026-02-20 12:00:00']);

        $invoice = app(InvoiceBuilder::class)->build($agent, $this->monday);

        $this->assertSame('2026-03-02', $invoice->period_start);
        $this->assertSame('2026-03-08', $invoice->period_end);
        $this->assertSame(2, $invoice->sales_count);
        $this->assertSame(15_000, $invoice->sales_total);
        $this->assertSame(1_500, $invoice->commission_total);
        $this->assertSame(4_000, $invoice->collections_total);
        $this->assertSame(9_500, $invoice->balance_due);
    }

    public function test_an_agent_with_no_sales_gets_a_zero_invoice(): void
    {
        $agent = Agent::factory()->create();

        $invoice = app(InvoiceBuilder::class)->build($agent, $this->monday);

        $this->assertSame(0, $invoice->sales_count);
        $this->assertSame(0, $invoice->sales_total);
        $this->assertSame(0, $invoice->balance_due);
    }

    public function test_re_running_the_same_week_updates_instead_of_duplicating(): void
    {
        $agent = Agent::factory()->create(['commission_rate_bp' => 0]);
        Sale::factory()->for($agent)->create(['amount' => 1_000, 'sold_at' => '2026-03-03 10:00:00']);

        $builder = app(InvoiceBuilder::class);
        $builder->build($agent, $this->monday);
        $builder->build($agent, $this->monday);

        $this->assertSame(1, Invoice::count());

        // A late sale for the same week is picked up by the next run.
        Sale::factory()->for($agent)->create(['amount' => 500, 'sold_at' => '2026-03-05 10:00:00']);
        $builder->build($agent, $this->monday);

        $this->assertSame(1, Invoice::count());
        $this->assertSame(1_500, Invoice::first()->sales_total);
    }

    public function test_the_database_rejects_a_second_invoice_for_the_same_agent_and_week(): void
    {
        $agent = Agent::factory()->create();
        $row = [
            'agent_id' => $agent->id, 'period_start' => '2026-03-02', 'period_end' => '2026-03-08',
            'sales_count' => 0, 'sales_total' => 0, 'commission_total' => 0,
            'collections_total' => 0, 'balance_due' => 0, 'generated_at' => now(),
        ];

        Invoice::create($row);

        $this->expectException(QueryException::class);
        Invoice::create($row);
    }

    public function test_a_collection_reference_can_only_be_recorded_once(): void
    {
        $agent = Agent::factory()->create();
        Collection::factory()->for($agent)->create(['reference' => 'COL-0001']);

        $this->expectException(QueryException::class);
        Collection::factory()->for($agent)->create(['reference' => 'COL-0001']);
    }

    public function test_the_command_queues_one_job_per_active_agent(): void
    {
        Queue::fake();

        $active = Agent::factory()->count(3)->create();
        $inactive = Agent::factory()->inactive()->create();

        $this->artisan('invoices:generate', ['--week' => '2026-03-05'])
            ->expectsOutputToContain('Queued 3 invoice job(s) for the week starting 2026-03-02')
            ->assertSuccessful();

        Queue::assertPushed(GenerateAgentInvoice::class, 3);
        foreach ($active as $agent) {
            Queue::assertPushed(
                GenerateAgentInvoice::class,
                fn ($job) => $job->agentId === $agent->id && $job->periodStart === '2026-03-02',
            );
        }
        Queue::assertNotPushed(GenerateAgentInvoice::class, fn ($job) => $job->agentId === $inactive->id);
    }

    public function test_the_job_is_unique_per_agent_and_week(): void
    {
        $job = new GenerateAgentInvoice(42, '2026-03-02');

        $this->assertSame('42:2026-03-02', $job->uniqueId());
    }

    public function test_the_full_run_creates_an_invoice_for_each_active_agent(): void
    {
        // phpunit.xml runs the queue synchronously, so jobs execute inline.
        $agents = Agent::factory()->count(2)->create(['commission_rate_bp' => 500]);
        Agent::factory()->inactive()->create();

        foreach ($agents as $agent) {
            Sale::factory()->for($agent)->create(['amount' => 2_000, 'sold_at' => '2026-03-04 09:00:00']);
        }

        $this->artisan('invoices:generate', ['--week' => '2026-03-02'])->assertSuccessful();

        $this->assertSame(2, Invoice::count());
        $this->assertSame([100, 100], Invoice::orderBy('agent_id')->pluck('commission_total')->all());
    }
}
