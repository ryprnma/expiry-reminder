<?php

namespace App\Services;

use App\Exceptions\SslCheckException;
use Carbon\CarbonImmutable;

class CertificateReader
{
    /**
     * Read the expiry date of the certificate served at a host and port.
     *
     * Verification is off on purpose: expired and self-signed certificates must
     * still be readable. Nothing is sent over the connection.
     *
     * @throws SslCheckException
     */
    public function expiryDate(string $host, int $port): CarbonImmutable
    {
        $isIp = filter_var($host, FILTER_VALIDATE_IP) !== false;
        $isIpv6 = filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6) !== false;

        $context = stream_context_create(['ssl' => [
            'capture_peer_cert' => true,
            'verify_peer' => false,
            'verify_peer_name' => false,
            'allow_self_signed' => true,
            'SNI_enabled' => ! $isIp,
            'peer_name' => $host,
            // Accept old servers with weak keys; we only read a date.
            'security_level' => 0,
        ]]);

        $warnings = [];
        set_error_handler(function (int $level, string $message) use (&$warnings): bool {
            $warnings[] = $message;

            return true;
        });

        try {
            $socket = stream_socket_client(
                'ssl://'.($isIpv6 ? "[{$host}]" : $host).':'.$port,
                $errorCode,
                $errorMessage,
                config('reminder.ssl_timeout'),
                STREAM_CLIENT_CONNECT,
                $context,
            );
        } finally {
            restore_error_handler();
        }

        if ($socket === false) {
            throw new SslCheckException($this->describeFailure((string) $errorMessage, $warnings));
        }

        $certificate = stream_context_get_params($socket)['options']['ssl']['peer_certificate'] ?? null;
        fclose($socket);

        $details = $certificate ? openssl_x509_parse($certificate) : false;

        if (! isset($details['validTo_time_t'])) {
            throw new SslCheckException('The certificate could not be read.');
        }

        return CarbonImmutable::createFromTimestamp($details['validTo_time_t'], config('app.timezone'));
    }

    /**
     * @param  list<string>  $warnings
     */
    private function describeFailure(string $errorMessage, array $warnings): string
    {
        $reason = $errorMessage !== '' ? $errorMessage : ($warnings[0] ?? '');
        $reason = preg_replace('/^\w+\(\): /', '', $reason);
        $reason = trim(preg_replace('/\s+/', ' ', $reason));

        return $reason === ''
            ? 'Connection failed or timed out.'
            : mb_strimwidth("Connection failed: {$reason}", 0, 400, '...', 'UTF-8');
    }
}
