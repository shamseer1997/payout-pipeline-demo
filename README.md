# Weekly payout pipeline (Laravel 12 demo)

[![tests](../../actions/workflows/tests.yml/badge.svg)](../../actions/workflows/tests.yml)

A small, self-contained Laravel 12 app showing how I build a **weekly invoice run for sales agents**
that stays fast as data grows and is safe to run twice.

It is a simplified, rebuilt version of a pattern I used in production. The code here was written
from scratch for this demo, and all data is fictional.

## The problem

Field agents record sales and hand over cash collections all week. Every Monday each agent needs an
invoice: sales, commission, cash already collected, and the balance still due.

The naive version loops over every agent, loads every sale into PHP and adds it up in one long
request. It works for 20 agents and breaks at a few hundred: timeouts, memory errors, and a half-finished
run that leaves some agents billed twice and others not at all.

## The approach

| Concern | How it is handled |
| --- | --- |
| Speed | Totals come from aggregate SQL (`COUNT`/`SUM`) backed by `(agent_id, sold_at)` indexes, not PHP loops. |
| Memory | The command walks agents with `chunkById(200)` and only dispatches jobs. |
| Isolation | One queued job per agent ([`GenerateAgentInvoice`](app/Jobs/GenerateAgentInvoice.php)), retried on its own if it fails. |
| Duplicate jobs | The job is `ShouldBeUnique`, keyed on agent + week. |
| Duplicate invoices | A unique key on `(agent_id, period_start)` plus `updateOrCreate`: re-running a week updates the invoice. |
| Duplicate payments | `collections.reference` is unique, so a retried device request cannot record the same cash twice. |
| Overlapping runs | The scheduler entry uses `withoutOverlapping()`. |
| Money | Stored as integers in minor units (cents/fils). Commission is in basis points. |

```
Scheduler (Mon 02:00)
  └─ invoices:generate        chunks active agents, dispatches jobs
       └─ GenerateAgentInvoice (one per agent, unique per agent+week)
            └─ InvoiceBuilder  aggregate SQL → updateOrCreate(invoice)
```

Key files:

- [`app/Console/Commands/GenerateWeeklyInvoices.php`](app/Console/Commands/GenerateWeeklyInvoices.php)
- [`app/Jobs/GenerateAgentInvoice.php`](app/Jobs/GenerateAgentInvoice.php)
- [`app/Services/InvoiceBuilder.php`](app/Services/InvoiceBuilder.php)
- [`routes/console.php`](routes/console.php)
- [`tests/Feature/WeeklyInvoiceTest.php`](tests/Feature/WeeklyInvoiceTest.php)

## What the tests prove

- Only sales and collections inside the Monday-to-Sunday week are counted, edges included.
- Commission and balance are calculated correctly, and an agent with no sales gets a zero invoice.
- Running the same week twice leaves one invoice, and a late sale is picked up on the next run.
- The database itself rejects a second invoice for the same agent and week, and a reused collection reference.
- The command queues exactly one job per active agent and skips inactive agents.
- A full run (sync queue) produces one invoice per active agent.

One of these tests caught a real portability bug while I was building this: with a `date` cast, SQLite
stores `2026-03-02 00:00:00`, so the `updateOrCreate` lookup on `2026-03-02` missed and tried to insert a
duplicate. MySQL hides that by normalising date columns. The period columns are now plain `Y-m-d` values.

## Run it

Requires PHP 8.2+ and Composer.

```bash
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed          # 50 fictional agents, two weeks of sales
php artisan invoices:generate       # bills last week
php artisan queue:work --stop-when-empty
php artisan test
```

Bill a specific week with `php artisan invoices:generate --week=2026-03-05` (any date inside that week).

## Production notes

In production this runs on a Linux VPS: cron calls `schedule:run` every minute, Supervisor keeps
queue workers alive, failed jobs are logged and can be retried with `queue:retry`, and the database is
backed up on a schedule. With Redis as the queue and cache driver, add `onOneServer()` to the schedule
if more than one server runs the scheduler.

## Need something similar?

I build and rescue Laravel business systems: billing, payouts, reporting, APIs and the servers they run on.
Contact me through my [GitHub profile](https://github.com/shamseer1997).
