<?php

namespace Tests\Feature;

use App\Exceptions\SslCheckException;
use App\Services\CertificateReader;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Uses a real TLS connection, but only to a server on 127.0.0.1.
 */
class CertificateReaderTest extends TestCase
{
    /** @var resource|null */
    private $process = null;

    protected function tearDown(): void
    {
        if (is_resource($this->process)) {
            proc_terminate($this->process);
            proc_close($this->process);
        }

        parent::tearDown();
    }

    #[DataProvider('validityPeriods')]
    public function test_it_reads_self_signed_certificates_even_when_expired(int $days): void
    {
        $port = $this->startServer((string) $days);

        $expiresAt = (new CertificateReader)->expiryDate('127.0.0.1', $port);

        $this->assertEqualsWithDelta(now()->addDays($days)->timestamp, $expiresAt->timestamp, 60);
        $this->assertSame('Asia/Jakarta', $expiresAt->getTimezone()->getName());
    }

    /**
     * @return array<string, array{int}>
     */
    public static function validityPeriods(): array
    {
        return ['valid' => [90], 'expired' => [-5]];
    }

    public function test_a_server_that_never_answers_times_out(): void
    {
        config(['reminder.ssl_timeout' => 1]);
        $port = $this->startServer('silent');
        $startedAt = microtime(true);

        try {
            (new CertificateReader)->expiryDate('127.0.0.1', $port);
            $this->fail('Expected the check to fail.');
        } catch (SslCheckException $e) {
            $this->assertStringContainsString('failed', $e->getMessage());
            $this->assertLessThan(3, microtime(true) - $startedAt);
        }
    }

    public function test_a_closed_port_gives_a_readable_error(): void
    {
        $socket = stream_socket_server('tcp://127.0.0.1:0');
        $port = (int) parse_url('tcp://'.stream_socket_get_name($socket, false), PHP_URL_PORT);
        fclose($socket);

        $this->expectException(SslCheckException::class);
        $this->expectExceptionMessage('Connection failed');

        (new CertificateReader)->expiryDate('127.0.0.1', $port);
    }

    private function startServer(string $mode): int
    {
        $this->process = proc_open(
            [PHP_BINARY, base_path('tests/Support/tls-server.php'), $mode],
            [1 => ['pipe', 'w']],
            $pipes,
        );

        return (int) fgets($pipes[1]);
    }
}
