<?php

namespace App\Services;

use App\Exceptions\TelegramException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;
use Throwable;

class TelegramClient
{
    /** Longest rate-limit pause, in seconds, that we are willing to sit out. */
    private const MAX_RETRY_AFTER = 60;

    public function isConfigured(): bool
    {
        return filled(config('reminder.telegram.token')) && filled(config('reminder.telegram.chat_id'));
    }

    /**
     * @throws TelegramException
     */
    public function send(string $text): void
    {
        if (! $this->isConfigured()) {
            throw new TelegramException('Telegram is not configured. Set TELEGRAM_BOT_TOKEN and TELEGRAM_CHAT_ID in .env.');
        }

        $response = $this->post($text);

        if ($response->status() === 429) {
            $retryAfter = (int) $response->json('parameters.retry_after', 1);

            if ($retryAfter <= self::MAX_RETRY_AFTER) {
                Sleep::for(max(1, $retryAfter))->seconds();
                $response = $this->post($text);
            }
        }

        if (! $response->successful() || $response->json('ok') !== true) {
            $description = $response->json('description');

            throw new TelegramException($this->redact(sprintf(
                'Telegram rejected the message (HTTP %d): %s',
                $response->status(),
                is_string($description) ? $description : 'no details given',
            )));
        }
    }

    private function post(string $text): Response
    {
        $token = config('reminder.telegram.token');

        try {
            return Http::timeout(config('reminder.telegram.timeout'))
                ->acceptJson()
                ->post("https://api.telegram.org/bot{$token}/sendMessage", [
                    'chat_id' => config('reminder.telegram.chat_id'),
                    'text' => $text,
                ]);
        } catch (Throwable $e) {
            // The original exception contains the request URL, and so the token.
            // It is deliberately not chained, because loggers print the chain.
            throw new TelegramException($this->redact('Could not reach Telegram: '.$e->getMessage()));
        }
    }

    private function redact(string $message): string
    {
        $token = (string) config('reminder.telegram.token');
        $message = str_replace([$token, rawurlencode($token)], '[redacted]', $message);

        return preg_replace('~/bot[^/\s]+~', '/bot[redacted]', $message);
    }
}
