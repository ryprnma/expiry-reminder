<?php

namespace Tests\Feature;

use App\Enums\ExpiryStatus;
use App\Models\Asset;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ExpiryStatusTest extends TestCase
{
    use RefreshDatabase;

    #[DataProvider('dates')]
    public function test_status_is_calculated_from_the_expiry_date(?string $expiresAt, ExpiryStatus $expected, string $text): void
    {
        $this->travelTo('2026-03-10 09:00:00');
        $asset = Asset::factory()->create(['expires_at' => $expiresAt])->refresh();

        $this->assertSame($expected, $asset->status());
        $this->assertSame($text, $asset->expiryText());

        // The SQL filters must agree with the calculated status.
        foreach (ExpiryStatus::cases() as $status) {
            $this->assertSame($status === $expected, Asset::query()->withStatus($status)->exists(), $status->value);
        }
    }

    /**
     * @return array<string, array{?string, ExpiryStatus, string}>
     */
    public static function dates(): array
    {
        return [
            'no date' => [null, ExpiryStatus::NoDate, 'has no expiry date yet'],
            'expired last week' => ['2026-03-03 23:59:59', ExpiryStatus::Expired, 'expired 7 days ago'],
            'expired late last night' => ['2026-03-09 23:59:59', ExpiryStatus::Expired, 'expired yesterday'],
            'expired this second' => ['2026-03-10 09:00:00', ExpiryStatus::Expired, 'expired today'],
            'later today' => ['2026-03-10 09:00:01', ExpiryStatus::ExpiringSoon, 'expires today'],
            'early tomorrow' => ['2026-03-11 00:30:00', ExpiryStatus::ExpiringSoon, 'expires tomorrow'],
            '30 days' => ['2026-04-09 23:59:59', ExpiryStatus::ExpiringSoon, 'expires in 30 days'],
            '31 days' => ['2026-04-10 00:00:00', ExpiryStatus::Safe, 'expires in 31 days'],
        ];
    }
}
