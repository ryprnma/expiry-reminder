<?php

namespace App\Console\Commands;

use App\Exceptions\TelegramException;
use App\Services\TelegramClient;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('telegram:test')]
#[Description('Send a test message to the configured Telegram chat')]
class TestTelegram extends Command
{
    public function handle(TelegramClient $telegram): int
    {
        try {
            $telegram->send('✅ Test message from '.config('app.name').'. Telegram reminders are working.');
        } catch (TelegramException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->info('Test message sent.');

        return self::SUCCESS;
    }
}
