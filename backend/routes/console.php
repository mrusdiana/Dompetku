<?php

use Illuminate\Support\Facades\Schedule;

// Butuh cron di server: * * * * * php artisan schedule:run (PRD FR-6.4).
Schedule::command('recurring:run')->dailyAt('00:05');
