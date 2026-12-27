<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create());
    }

    public function test_it_shows_an_empty_state(): void
    {
        $this->get('/')->assertOk()->assertSee('There are no active assets yet.');
    }

    public function test_it_counts_active_assets_and_lists_the_nearest_first(): void
    {
        Asset::factory()->create(['name' => 'Safe']);
        Asset::factory()->ssl()->expiringIn(10)->create(['name' => 'Soon', 'last_check_error' => 'Timed out']);
        Asset::factory()->expiringIn(-1)->create(['name' => 'Expired']);
        Asset::factory()->ssl()->create(['name' => 'Unchecked', 'expires_at' => null]);
        Asset::factory()->expiringIn(2)->create(['name' => 'Inactive', 'is_active' => false]);

        $response = $this->get('/')->assertOk()
            ->assertViewHas('safeCount', 1)
            ->assertViewHas('soonCount', 1)
            ->assertViewHas('expiredCount', 1)
            ->assertViewHas('failedCount', 1)
            ->assertViewHas('noDateCount', 1)
            ->assertSee('Timed out');

        $this->assertSame(['Expired', 'Soon', 'Safe', 'Unchecked'], $response->viewData('assets')->pluck('name')->all());
    }

    public function test_it_totals_upcoming_costs_per_currency(): void
    {
        foreach ([[5, '10.10', 'USD'], [30, '0.20', 'USD'], [7, '150000', 'IDR'], [31, '99', 'USD'], [-1, '50', 'USD']] as [$days, $cost, $currency]) {
            Asset::factory()->expiringIn($days)->create(['renewal_cost' => $cost, 'currency' => $currency]);
        }
        Asset::factory()->expiringIn(3)->create(['renewal_cost' => '7', 'currency' => 'USD', 'is_active' => false]);

        $response = $this->get('/')->assertSee('USD 10.30')->assertSee('IDR 150,000');
        $this->assertSame(['IDR' => '150000.00', 'USD' => '10.30'], $response->viewData('costs')->all());
    }

    public function test_sample_data_is_added_only_once(): void
    {
        $this->seed(DatabaseSeeder::class);
        $count = Asset::count();
        $this->seed(DatabaseSeeder::class);

        $this->assertGreaterThan(0, $count);
        $this->assertSame($count, Asset::count());
        $this->get('/')->assertOk();
    }
}
