<?php

// A SOCKS5 proxy for the tests, run as `php socks5.php <port>`: it takes the SOCKS handshake
// (no authentication) and a CONNECT to any host, and answers the HTTP request that follows itself
// with FAKE_EGRESS_BODY (a made-up IP from the documentation range by default), as a page that
// says the caller's IP would. It connects nowhere.

$port = (int) ($argv[1] ?? 0);
$body = getenv('FAKE_EGRESS_BODY') ?: '203.0.113.7';
$server = stream_socket_server("tcp://127.0.0.1:$port", $code, $message);
if ($server === false) {
    fwrite(STDERR, "fake socks5: can't listen on $port: $message\n");
    exit(1);
}
while ($client = @stream_socket_accept($server, -1)) {
    $greeting = (string) fread($client, 2);
    if (strlen($greeting) !== 2 || ord($greeting[1]) === 0) {
        fclose($client); // a readiness check: connected, closed
        continue;
    }
    fread($client, ord($greeting[1]));
    fwrite($client, "\x05\x00");
    $request = (string) fread($client, 4);
    $type = strlen($request) === 4 ? ord($request[3]) : 0;
    match ($type) {
        1 => fread($client, 4 + 2),
        3 => fread($client, ord((string) fread($client, 1)) + 2),
        4 => fread($client, 16 + 2),
        default => null,
    };
    fwrite($client, "\x05\x00\x00\x01\x00\x00\x00\x00\x00\x00");
    while (($line = fgets($client)) !== false && trim($line) !== '') {
        // the request's headers: read, not needed
    }
    fwrite($client, "HTTP/1.1 200 OK\r\nContent-Length: " . strlen($body) . "\r\nConnection: close\r\n\r\n$body");
    fclose($client);
}
