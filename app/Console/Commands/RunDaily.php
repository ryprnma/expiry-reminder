<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('reminders:daily')]
#[Description('Run the daily job: check SSL certificates, then send due reminders')]
class RunDaily extends Command
{
    public function handle(): int
    {
        // In this order, so that a renewed certificate does not trigger a reminder.
        $this->call('ssl:check');

        return $this->call('reminders:send');
    }
}
