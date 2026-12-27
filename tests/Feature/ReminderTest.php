<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\SentReminder;
use App\Services\CertificateReader;
use Carbon\CarbonImmutable;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Log\Events\MessageLogged;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;
use Mockery\MockInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ReminderTest extends TestCase
{
    use RefreshDatabase;

    private const TOKEN = '000000:fake-token-for-tests';

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-03-10 08:00:00');
        config(['reminder.telegram.token' => self::TOKEN, 'reminder.telegram.chat_id' => '12345']);
    }

    #[DataProvider('thresholds')]
    public function test_the_nearest_threshold_is_used(int $daysLeft, ?int $expected): void
    {
        $this->fakeTelegram();
        Asset::factory()->expiringIn($daysLeft)->create();

        $this->artisan('reminders:send')->assertSuccessful();

        $this->assertSame($expected === null ? [] : [$expected], SentReminder::pluck('threshold')->all());
        Http::assertSentCount($expected === null ? 0 : 1);
    }

    /**
     * @return array<string, array{int, ?int}>
     */
    public static function thresholds(): array
    {
        return [
            '31 days' => [31, null],
            '30 days' => [30, 30],
            '8 days' => [8, 30],
            '7 days' => [7, 7],
            '2 days' => [2, 7],
            '1 day' => [1, 1],
            'today' => [0, 1],
            'expired' => [-1, 0],
            'expired long ago' => [-200, 0],
        ];
    }

    public function test_daily_runs_send_each_threshold_exactly_once(): void
    {
        $this->fakeTelegram();
        Asset::factory()->expiringIn(32)->create();
        $sentOn = [];

        foreach (range(0, 40) as $day) {
            $before = SentReminder::count();
            $this->artisan('reminders:send');
            $this->artisan('reminders:send');

            if (SentReminder::count() > $before) {
                $sentOn[] = 32 - $day;
            }

            $this->travel(1)->days();
        }

        $this->assertSame([30, 7, 1, -1], $sentOn);
        Http::assertSentCount(4);
    }

    public function test_missed_thresholds_are_skipped_after_downtime(): void
    {
        $this->fakeTelegram();
        Asset::factory()->expiringIn(31)->create();

        $this->artisan('reminders:send');
        $this->travel(30)->days();
        $this->artisan('reminders:send');

        $this->assertSame([1], SentReminder::pluck('threshold')->all());
        Http::assertSentCount(1);
    }

    public function test_reminders_start_again_after_renewal(): void
    {
        $this->fakeTelegram();
        $asset = Asset::factory()->expiringIn(7)->create();
        $this->artisan('reminders:send');

        $asset->update(['expires_at' => today()->addDays(37)->endOfDay()]);
        $this->artisan('reminders:send');
        Http::assertSentCount(1);

        $this->travel(30)->days();
        $this->artisan('reminders:send');
        Http::assertSentCount(2);
    }

    public function test_a_failed_send_is_not_recorded_and_is_retried(): void
    {
        Http::fake(['api.telegram.org/*' => Http::sequence()
            ->push(['ok' => false, 'description' => 'Bad Gateway'], 502)
            ->push(['ok' => true])]);
        Asset::factory()->expiringIn(7)->create();

        $this->artisan('reminders:send')->assertFailed();
        $this->assertDatabaseCount('sent_reminders', 0);

        $this->travel(1)->days();
        $this->artisan('reminders:send')->assertSuccessful();
        $this->assertDatabaseCount('sent_reminders', 1);
    }

    public function test_one_failed_send_does_not_stop_the_others(): void
    {
        Http::fake(['api.telegram.org/*' => Http::sequence()
            ->push(['ok' => false, 'description' => 'Bad Request'], 400)
            ->push(['ok' => true])]);
        Asset::factory()->expiringIn(1)->create();
        $second = Asset::factory()->expiringIn(7)->create();

        $this->artisan('reminders:send')->assertFailed();

        $this->assertSame([$second->id], SentReminder::pluck('asset_id')->all());
    }

    public function test_a_rate_limited_send_waits_and_tries_again(): void
    {
        Sleep::fake();
        Http::fake(['api.telegram.org/*' => Http::sequence()
            ->push(['ok' => false, 'parameters' => ['retry_after' => 3]], 429)
            ->push(['ok' => true])]);
        Asset::factory()->expiringIn(7)->create();

        $this->artisan('reminders:send')->assertSuccessful();

        Sleep::assertSlept(fn ($duration) => (int) $duration->totalSeconds === 3);
        $this->assertDatabaseCount('sent_reminders', 1);
    }

    public function test_the_token_never_reaches_the_log_or_the_console(): void
    {
        $logged = [];
        Event::listen(MessageLogged::class, function (MessageLogged $event) use (&$logged): void {
            $logged[] = $event->message.print_r($event->context, true);
        });
        Http::fake(fn (Request $request) => throw new ConnectionException('cURL error 28: Timed out for '.$request->url()));
        Asset::factory()->expiringIn(7)->create();

        $this->assertSame(1, Artisan::call('reminders:send'));
        $output = Artisan::output();
        $this->assertSame(1, Artisan::call('telegram:test'));
        $output .= Artisan::output();

        $this->assertNotEmpty($logged);
        $this->assertStringContainsString('cURL error 28', $output);
        $this->assertStringNotContainsString('fake-token', $output.implode('', $logged));
    }

    public function test_inactive_assets_get_no_reminders(): void
    {
        $this->fakeTelegram();
        Asset::factory()->expiringIn(1)->create(['is_active' => false]);

        $this->artisan('reminders:send')->assertSuccessful();

        Http::assertNothingSent();
    }

    public function test_the_message_describes_the_asset(): void
    {
        $this->fakeTelegram();
        Asset::factory()->ssl('www.example.com', 8443)->expiringIn(7)->create([
            'name' => 'Main <site>', 'vendor' => 'Sample CA', 'renewal_cost' => '49', 'currency' => 'USD', 'last_check_error' => 'Timed out',
        ]);

        $this->artisan('reminders:send');

        Http::assertSent(fn (Request $request) => $request['chat_id'] === '12345'
            && str_contains($request['text'], 'Main <site> expires in 7 days')
            && str_contains($request['text'], 'www.example.com:8443')
            && str_contains($request['text'], '17 Mar 2026')
            && str_contains($request['text'], 'USD 49')
            && str_contains($request['text'], 'last SSL check failed'));
    }

    public function test_missing_configuration_is_reported(): void
    {
        config(['reminder.telegram.token' => null]);
        Asset::factory()->expiringIn(1)->create();

        $this->artisan('reminders:send')->expectsOutputToContain('TELEGRAM_BOT_TOKEN')->assertFailed();
        $this->artisan('telegram:test')->expectsOutputToContain('TELEGRAM_BOT_TOKEN')->assertFailed();

        Http::assertNothingSent();
        $this->assertDatabaseCount('sent_reminders', 0);
    }

    public function test_the_test_command_sends_a_message(): void
    {
        $this->fakeTelegram();

        $this->artisan('telegram:test')->assertSuccessful();

        Http::assertSentCount(1);
    }

    public function test_the_daily_run_checks_certificates_before_sending(): void
    {
        $this->fakeTelegram();
        $this->mock(CertificateReader::class, function (MockInterface $mock): void {
            $mock->shouldReceive('expiryDate')->once()->andReturn(CarbonImmutable::parse('2027-03-10', 'Asia/Jakarta'));
        });
        Asset::factory()->ssl()->expiringIn(1)->create();

        $this->artisan('reminders:daily')->assertSuccessful();

        Http::assertNothingSent();
    }

    public function test_the_daily_run_is_scheduled_in_the_configured_timezone(): void
    {
        $event = collect($this->app->make(Schedule::class)->events())
            ->sole(fn ($event) => str_contains($event->command, 'reminders:daily'));

        $this->assertSame('0 8 * * *', $event->expression);
        $this->assertSame('Asia/Jakarta', (string) $event->timezone);
    }

    private function fakeTelegram(): void
    {
        Http::fake(['api.telegram.org/*' => Http::response(['ok' => true])]);
    }
}
