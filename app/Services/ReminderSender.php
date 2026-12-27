<?php

namespace App\Services;

use App\Exceptions\TelegramException;
use App\Models\Asset;
use App\Support\Money;
use Illuminate\Support\Facades\Log;

class ReminderSender
{
    /** Days before expiry on which a reminder is due, nearest first. */
    public const THRESHOLDS = [1, 7, 30];

    /** Stored as the threshold of the "already expired" reminder. */
    public const EXPIRED = 0;

    public function __construct(private readonly TelegramClient $telegram) {}

    /**
     * Send every due reminder.
     *
     * @param  (callable(Asset, ?string): void)|null  $onResult  Receives the error, or null on success.
     * @return array{sent: int, failed: int}
     */
    public function sendDue(?callable $onResult = null): array
    {
        $totals = ['sent' => 0, 'failed' => 0];

        foreach (Asset::query()->active()->whereNotNull('expires_at')->nearestFirst()->get() as $asset) {
            $threshold = $this->dueThreshold($asset);

            if ($threshold === null) {
                continue;
            }

            $error = null;

            try {
                $this->telegram->send($this->message($asset));

                // Recorded only after a successful send, so failures are retried.
                $asset->sentReminders()->create([
                    'threshold' => $threshold,
                    'expiry_date' => $asset->expires_at->toDateString(),
                    'sent_at' => now(),
                ]);
                $totals['sent']++;
            } catch (TelegramException $e) {
                $error = $e->getMessage();
                $totals['failed']++;
                Log::warning('Reminder not sent.', ['asset_id' => $asset->id, 'error' => $error]);
            }

            if ($onResult !== null) {
                $onResult($asset, $error);
            }
        }

        return $totals;
    }

    /**
     * The nearest threshold that applies now, or null when nothing is due or it
     * was already sent for this expiry date. Older missed thresholds are skipped.
     */
    public function dueThreshold(Asset $asset): ?int
    {
        $threshold = $this->currentThreshold($asset);

        if ($threshold === null) {
            return null;
        }

        $alreadySent = $asset->sentReminders()
            ->where('threshold', $threshold)
            ->where('expiry_date', $asset->expires_at->toDateString())
            ->exists();

        return $alreadySent ? null : $threshold;
    }

    private function currentThreshold(Asset $asset): ?int
    {
        if ($asset->expires_at === null) {
            return null;
        }

        if ($asset->isExpired()) {
            return self::EXPIRED;
        }

        foreach (self::THRESHOLDS as $threshold) {
            if ($asset->daysLeft() <= $threshold) {
                return $threshold;
            }
        }

        return null;
    }

    private function message(Asset $asset): string
    {
        $lines = [
            ($asset->isExpired() ? '🔴 ' : '🟠 ')."{$asset->name} {$asset->expiryText()}",
            '',
            "Type: {$asset->type->label()}",
        ];

        if ($asset->hostname !== null) {
            $lines[] = 'Host: '.$asset->hostname.($asset->isSsl() ? ":{$asset->port}" : '');
        }

        $lines[] = 'Expiry date: '.$asset->expires_at->format($asset->isSsl() ? 'j M Y, H:i T' : 'j M Y');

        if ($asset->vendor !== null) {
            $lines[] = "Vendor: {$asset->vendor}";
        }

        if ($asset->renewal_cost !== null) {
            $lines[] = 'Renewal cost: '.Money::format($asset->currency, $asset->renewal_cost);
        }

        if ($asset->checkFailed()) {
            $lines[] = '';
            $lines[] = 'Note: the last SSL check failed, so this date may be out of date.';
        }

        return implode("\n", $lines);
    }
}
