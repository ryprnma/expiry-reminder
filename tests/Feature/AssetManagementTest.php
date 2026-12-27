<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AssetManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-03-10 09:00:00');
        $this->actingAs(User::factory()->create());
    }

    public function test_a_domain_can_be_created_edited_and_deleted(): void
    {
        $this->get('/assets/create')->assertOk();
        $this->post('/assets', $this->domain())->assertRedirect('/assets')->assertSessionHasNoErrors();

        $asset = Asset::sole();
        $this->assertSame('2026-05-01 23:59:59', $asset->expires_at->toDateTimeString());
        $this->assertSame('USD', $asset->currency);
        $this->assertNull($asset->port);

        $this->get("/assets/{$asset->id}/edit")->assertOk()->assertSee('2026-05-01');
        $this->put("/assets/{$asset->id}", $this->domain(['name' => 'Renamed', 'expires_on' => '2027-05-01', 'is_active' => '0']))
            ->assertSessionHasNoErrors();

        $asset->refresh();
        $this->assertSame('Renamed', $asset->name);
        $this->assertSame('2027-05-01', $asset->expires_at->toDateString());
        $this->assertFalse($asset->is_active);

        $this->delete("/assets/{$asset->id}")->assertRedirect('/assets');
        $this->assertModelMissing($asset);
    }

    public function test_ssl_uses_port_443_by_default_and_ignores_a_manual_date(): void
    {
        $this->post('/assets', $this->ssl(['port' => '', 'expires_on' => '2030-01-01']))->assertSessionHasNoErrors();

        $asset = Asset::sole();
        $this->assertSame(443, $asset->port);
        $this->assertNull($asset->expires_at);
    }

    /**
     * @param  array<string, mixed>  $changes
     */
    #[DataProvider('invalidInput')]
    public function test_invalid_input_is_rejected(string $base, array $changes, string $field): void
    {
        $this->post('/assets', array_merge($this->{$base}(), $changes))->assertSessionHasErrors($field);
        $this->get('/assets/create')->assertOk();
        $this->assertDatabaseCount('assets', 0);
    }

    /**
     * @return array<string, array{string, array<string, mixed>, string}>
     */
    public static function invalidInput(): array
    {
        return [
            'missing name' => ['domain', ['name' => ''], 'name'],
            'name is an array' => ['domain', ['name' => ['x']], 'name'],
            'unknown type' => ['domain', ['type' => 'server'], 'type'],
            'type is an array' => ['domain', ['type' => ['ssl']], 'type'],
            'ssl without hostname' => ['ssl', ['hostname' => ''], 'hostname'],
            'hostname with scheme' => ['ssl', ['hostname' => 'https://www.example.com/'], 'hostname'],
            'hostname with port' => ['ssl', ['hostname' => 'www.example.com:443'], 'hostname'],
            'port out of range' => ['ssl', ['port' => '70000'], 'port'],
            'domain without date' => ['domain', ['expires_on' => ''], 'expires_on'],
            'impossible date' => ['domain', ['expires_on' => '2026-02-30'], 'expires_on'],
            'negative cost' => ['domain', ['renewal_cost' => '-1'], 'renewal_cost'],
            'cost without currency' => ['domain', ['currency' => ''], 'currency'],
            'malformed currency' => ['domain', ['currency' => 'US1'], 'currency'],
            'unknown cycle' => ['domain', ['renewal_cycle' => 'hourly'], 'renewal_cycle'],
        ];
    }

    public function test_changing_the_host_clears_the_old_certificate_result(): void
    {
        $asset = Asset::factory()->ssl()->expiringIn(50)->create(['last_checked_at' => now(), 'last_check_error' => 'Old error']);

        $this->put("/assets/{$asset->id}", $this->ssl(['name' => 'Same host', 'hostname' => 'www.example.com']));
        $this->assertNotNull($asset->refresh()->expires_at);

        $this->put("/assets/{$asset->id}", $this->ssl(['hostname' => 'other.example.com']));
        $asset->refresh();
        $this->assertNull($asset->expires_at);
        $this->assertNull($asset->last_checked_at);
        $this->assertNull($asset->last_check_error);
    }

    public function test_assets_can_be_searched_and_filtered(): void
    {
        Asset::factory()->create(['name' => 'Alpha domain']);
        Asset::factory()->expiringIn(5)->create(['name' => 'Bravo domain', 'vendor' => '100% Hosting']);
        Asset::factory()->ssl('shop.example.com')->expiringIn(-3)->create(['name' => 'Charlie cert', 'last_check_error' => 'Timed out']);
        Asset::factory()->ssl()->create(['name' => 'Delta cert', 'expires_at' => null, 'is_active' => false]);

        $this->assertListed([], ['Bravo', 'Charlie', 'Alpha', 'Delta']);
        $this->assertListed(['q' => 'SHOP.example'], ['Charlie']);
        $this->assertListed(['q' => '0% h'], ['Bravo']);
        $this->assertListed(['q' => '_'], []);
        $this->assertListed(['type' => 'ssl'], ['Charlie', 'Delta']);
        $this->assertListed(['status' => 'safe'], ['Alpha']);
        $this->assertListed(['status' => 'expiring_soon'], ['Bravo']);
        $this->assertListed(['status' => 'expired'], ['Charlie']);
        $this->assertListed(['status' => 'check_failed'], ['Charlie']);
        $this->assertListed(['status' => 'no_date'], ['Delta']);
        $this->assertListed(['active' => '0'], ['Delta']);
        $this->assertListed(['type' => 'ssl', 'active' => '1'], ['Charlie']);
        $this->assertListed(['type' => 'nonsense', 'status' => ['x'], 'q' => ['x']], ['Bravo', 'Charlie', 'Alpha', 'Delta']);
    }

    public function test_asset_text_is_escaped(): void
    {
        Asset::factory()->create(['name' => '<script>alert(1)</script>']);

        $this->get('/assets')->assertDontSee('<script>alert(1)</script>', false);
    }

    /**
     * @param  array<string, mixed>  $query
     * @param  list<string>  $expected
     */
    private function assertListed(array $query, array $expected): void
    {
        $names = $this->get(route('assets.index', $query))->assertOk()->viewData('assets')
            ->map(fn (Asset $asset) => explode(' ', $asset->name)[0])->all();

        $this->assertEqualsCanonicalizing($expected, $names, json_encode($query));
    }

    /**
     * @param  array<string, mixed>  $changes
     * @return array<string, mixed>
     */
    private function domain(array $changes = []): array
    {
        return [
            'name' => 'example.com', 'type' => 'domain', 'hostname' => 'example.com', 'expires_on' => '2026-05-01',
            'renewal_cost' => '12.50', 'currency' => 'usd', 'renewal_cycle' => 'yearly', 'is_active' => '1',
            ...$changes,
        ];
    }

    /**
     * @param  array<string, mixed>  $changes
     * @return array<string, mixed>
     */
    private function ssl(array $changes = []): array
    {
        return ['name' => 'Website', 'type' => 'ssl', 'hostname' => 'www.example.com', 'port' => '443', 'is_active' => '1', ...$changes];
    }
}
