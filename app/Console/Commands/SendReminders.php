<?php

namespace App\Console\Commands;

use App\Models\Asset;
use App\Services\ReminderSender;
use App\Services\TelegramClient;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

#[Signature('reminders:send')]
#[Description('Send the Telegram reminders that are due')]
class SendReminders extends Command
{
    public function handle(ReminderSender $sender, TelegramClient $telegram): int
    {
        if (! $telegram->isConfigured()) {
            $message = 'Reminders not sent: set TELEGRAM_BOT_TOKEN and TELEGRAM_CHAT_ID in .env.';
            Log::warning($message);
            $this->error($message);

            return self::FAILURE;
        }

        // Two overlapping runs could send the same reminder twice.
        $lock = Cache::lock('reminders:send', 3600);

        if (! $lock->get()) {
            $this->warn('Another run is already sending reminders.');

            return self::SUCCESS;
        }

        try {
            $totals = $sender->sendDue(function (Asset $asset, ?string $error): void {
                $error === null
                    ? $this->line("SENT    {$asset->name}")
                    : $this->warn("FAILED  {$asset->name}: {$error}");
            });
        } finally {
            $lock->release();
        }

        $this->info("Reminders sent: {$totals['sent']}, failed: {$totals['failed']}.");

        return $totals['failed'] === 0 ? self::SUCCESS : self::FAILURE;
    }
}
