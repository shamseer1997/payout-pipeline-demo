<?php

use Illuminate\Support\Facades\Schedule;

// Every Monday at 02:00, bill the week that just ended.
// withoutOverlapping() stops a slow run from starting a second copy.
Schedule::command('invoices:generate')
    ->weeklyOn(1, '02:00')
    ->withoutOverlapping();
