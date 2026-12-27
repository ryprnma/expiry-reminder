<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_route_except_login_redirects_guests(): void
    {
        $asset = Asset::factory()->ssl()->create();
        $checked = 0;

        foreach (Route::getRoutes() as $route) {
            if (in_array($route->getName(), ['login', 'login.store'], true)) {
                continue;
            }

            $uri = str_replace('{asset}', (string) $asset->id, $route->uri());
            $this->call($route->methods()[0], $uri)->assertRedirect(route('login'));
            $checked++;
        }

        $this->assertGreaterThanOrEqual(9, $checked);
        $this->assertModelExists($asset);
    }

    public function test_there_is_no_public_registration(): void
    {
        $this->get('/register')->assertNotFound();
    }

    public function test_admin_can_log_in_and_out(): void
    {
        $user = User::factory()->create(['email' => 'admin@example.com']);

        $this->get('/login')->assertOk();
        $this->post('/login', ['email' => 'Admin@Example.com', 'password' => 'test-password'])->assertRedirect('/');
        $this->assertAuthenticatedAs($user);

        $this->post('/logout')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_repeated_failures_are_blocked_until_the_wait_is_over(): void
    {
        User::factory()->create(['email' => 'admin@example.com']);

        foreach (range(1, 5) as $attempt) {
            $this->post('/login', ['email' => 'admin@example.com', 'password' => 'wrong'])
                ->assertSessionHasErrors(['email' => 'The email or password is incorrect.']);
        }

        $this->followingRedirects()->from('/login')
            ->post('/login', ['email' => 'admin@example.com', 'password' => 'test-password'])
            ->assertSee('Too many login attempts');
        $this->assertGuest();

        $this->travel(301)->seconds();
        $this->post('/login', ['email' => 'admin@example.com', 'password' => 'test-password']);
        $this->assertAuthenticated();
    }

    public function test_malformed_login_input_is_rejected_cleanly(): void
    {
        $this->followingRedirects()->from('/login')
            ->post('/login', ['email' => ['x'], 'password' => ['x']])
            ->assertOk()
            ->assertSee('The email field is required.');
    }

    public function test_changing_the_password_ends_existing_sessions(): void
    {
        $user = User::factory()->create(['email' => 'admin@example.com']);
        $this->post('/login', ['email' => 'admin@example.com', 'password' => 'test-password']);
        $this->get('/')->assertOk();

        $user->update(['password' => 'another-password']);
        $this->app['auth']->forgetGuards();

        $this->get('/')->assertRedirect('/login');
    }

    public function test_command_creates_the_admin(): void
    {
        $this->artisan('admin:create')
            ->expectsQuestion('Email', 'Admin@Example.com')
            ->expectsQuestion('Password (at least 10 characters)', 'long-enough-password')
            ->expectsQuestion('Repeat password', 'long-enough-password')
            ->assertSuccessful();

        $this->assertDatabaseHas('users', ['email' => 'admin@example.com']);
        $this->assertDatabaseMissing('users', ['password' => 'long-enough-password']);
    }

    public function test_command_rejects_a_weak_password(): void
    {
        $this->artisan('admin:create')
            ->expectsQuestion('Email', 'admin@example.com')
            ->expectsQuestion('Password (at least 10 characters)', 'short')
            ->expectsQuestion('Repeat password', 'short')
            ->assertFailed();

        $this->assertDatabaseCount('users', 0);
    }

    public function test_command_updates_the_admin_instead_of_adding_a_second_one(): void
    {
        User::factory()->create(['email' => 'old@example.com']);

        $this->artisan('admin:create')
            ->expectsConfirmation('An admin account already exists. Replace its email and password?', 'yes')
            ->expectsQuestion('Email', 'new@example.com')
            ->expectsQuestion('Password (at least 10 characters)', 'long-enough-password')
            ->expectsQuestion('Repeat password', 'long-enough-password')
            ->assertSuccessful();

        $this->assertSame(['new@example.com'], User::pluck('email')->all());
    }
}
