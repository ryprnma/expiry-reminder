<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('reminders:daily')
    ->dailyAt(config('reminder.daily_at'))
    ->withoutOverlapping(60);
