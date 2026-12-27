<?php

namespace Tests\Feature;

use App\Exceptions\SslCheckException;
use App\Models\Asset;
use App\Models\User;
use App\Services\CertificateReader;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery\MockInterface;
use RuntimeException;
use Tests\TestCase;

class SslCheckTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-03-10 09:00:00');
        $this->mock(CertificateReader::class, function (MockInterface $mock): void {
            $mock->shouldReceive('expiryDate')->andReturnUsing(fn (string $host) => match ($host) {
                'ok.example.com' => CarbonImmutable::parse('2026-06-01 12:00:00', 'Asia/Jakarta'),
                'down.example.com' => throw new SslCheckException('Connection timed out'),
                'broken.example.com' => throw new RuntimeException('Something odd'),
            });
        });
    }

    public function test_check_now_stores_the_certificate_date(): void
    {
        $asset = Asset::factory()->ssl('ok.example.com')->create(['expires_at' => null, 'last_check_error' => 'Old error']);

        $this->actingAs(User::factory()->create())
            ->post("/assets/{$asset->id}/check")
            ->assertRedirect()
            ->assertSessionHas('success');

        $asset->refresh();
        $this->assertSame('2026-06-01 12:00:00', $asset->expires_at->toDateTimeString());
        $this->assertSame('2026-03-10 09:00:00', $asset->last_checked_at->toDateTimeString());
        $this->assertNull($asset->last_check_error);
    }

    public function test_a_failed_check_keeps_the_old_date(): void
    {
        $asset = Asset::factory()->ssl('down.example.com')->create(['expires_at' => '2026-04-01 08:00:00']);

        $this->actingAs(User::factory()->create())
            ->post("/assets/{$asset->id}/check")
            ->assertSessionHas('error');

        $asset->refresh();
        $this->assertSame('2026-04-01 08:00:00', $asset->expires_at->toDateTimeString());
        $this->assertSame('Connection timed out', $asset->last_check_error);
        $this->assertNotNull($asset->last_checked_at);
        $this->get('/')->assertSee('Check failed')->assertSee('Connection timed out');
    }

    public function test_one_failing_host_does_not_stop_the_others(): void
    {
        Asset::factory()->ssl('down.example.com')->create();
        Asset::factory()->ssl('broken.example.com')->create();
        $ok = Asset::factory()->ssl('ok.example.com')->create();
        $inactive = Asset::factory()->ssl('ok.example.com')->create(['is_active' => false]);

        $this->artisan('ssl:check')->assertSuccessful();

        $this->assertSame('2026-06-01', $ok->refresh()->expires_at->toDateString());
        $this->assertNull($inactive->refresh()->last_checked_at);
        $this->assertSame(2, Asset::query()->withFailedCheck()->count());
    }

    public function test_only_ssl_assets_can_be_checked(): void
    {
        $asset = Asset::factory()->create();

        $this->actingAs(User::factory()->create())->post("/assets/{$asset->id}/check")->assertNotFound();
    }
}
