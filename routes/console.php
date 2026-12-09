<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('appointments:send-reminders')->everyFifteenMinutes()->withoutOverlapping();
Schedule::command('appointments:expire-pending')->everyFifteenMinutes()->withoutOverlapping();
