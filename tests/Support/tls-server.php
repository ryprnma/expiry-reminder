<?php

/*
 * Local server for CertificateReaderTest. Prints its port, then serves one client.
 *
 * Usage: php tls-server.php <validity in days, may be negative> | silent
 */

$mode = $argv[1];
$options = [];

if ($mode !== 'silent') {
    $config = ['config' => __DIR__.'/openssl.cnf', 'digest_alg' => 'sha256', 'private_key_bits' => 2048];
    $key = openssl_pkey_new($config);
    $request = openssl_csr_new(['commonName' => 'self-signed.example.com'], $key, $config);
    $certificate = openssl_csr_sign($request, null, $key, max((int) $mode, 1), $config);
    openssl_x509_export($certificate, $certificatePem);

    if ((int) $mode < 0) {
        // PHP no longer signs with negative days, so write the past date into the
        // certificate. This breaks its signature, which the reader does not check.
        $der = base64_decode(preg_replace('/-----[^-]+-----|\s/', '', $certificatePem));
        $der = str_replace(openssl_x509_parse($certificate)['validTo'], gmdate('ymdHis\Z', time() + (int) $mode * 86400), $der);
        $certificatePem = "-----BEGIN CERTIFICATE-----\n".chunk_split(base64_encode($der), 64, "\n")."-----END CERTIFICATE-----\n";
    }

    openssl_pkey_export($key, $keyPem, null, $config);

    $pemFile = tempnam(sys_get_temp_dir(), 'tls');
    file_put_contents($pemFile, $certificatePem.$keyPem);
    register_shutdown_function(fn () => @unlink($pemFile));
    $options = ['ssl' => ['local_cert' => $pemFile]];
}

$server = stream_socket_server('tcp://127.0.0.1:0', $code, $message, STREAM_SERVER_BIND | STREAM_SERVER_LISTEN, stream_context_create($options));
echo parse_url('tcp://'.stream_socket_get_name($server, false), PHP_URL_PORT).PHP_EOL;

$client = stream_socket_accept($server, 10);

if ($mode === 'silent') {
    // Accept the connection but never answer the TLS handshake.
    sleep(5);
} elseif ($client !== false) {
    @stream_socket_enable_crypto($client, true, STREAM_CRYPTO_METHOD_TLS_SERVER);
    @fread($client, 1);
}
