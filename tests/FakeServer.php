<?php

declare(strict_types=1);

namespace Ackroyd\Tests;

use Safe\Exceptions\SafeExceptionInterface;
use Symfony\Component\Process\Process;

use function Safe\fclose;
use function Safe\fsockopen;
use function Safe\stream_socket_get_name;
use function Safe\stream_socket_server;

/** A fake server of tests/Fake in the background, on a free port, for one test. */
final class FakeServer
{
    private function __construct(private Process $process, public int $port)
    {
    }

    /** The fake SOCKS5 proxy (tests/Fake/socks5.php), answering every request with `$body`. */
    public static function socks5(string $body = '203.0.113.7'): self
    {
        $port = self::freePort();

        return self::started(
            new Process([PHP_BINARY, Folders::fake('socks5.php'), (string) $port], env: ['FAKE_EGRESS_BODY' => $body]),
            $port,
        );
    }

    /**
     * A PHP built-in server with one of the fakes' routers (`rabbitmq/router.php`).
     *
     * @param array<string, string> $env more environment for the router (`FAKE_FASTLY_LOG`)
     */
    public static function php(string $router, array $env = []): self
    {
        $port = self::freePort();

        return self::started(
            new Process([PHP_BINARY, '-S', "127.0.0.1:$port", Folders::fake($router)], env: $env === [] ? null : $env),
            $port,
        );
    }

    public static function freePort(): int
    {
        $socket = stream_socket_server('tcp://127.0.0.1:0');
        $name = stream_socket_get_name($socket, false);
        fclose($socket);

        return (int) substr($name, (int) strrpos($name, ':') + 1);
    }

    public function stop(): void
    {
        $this->process->stop(0);
    }

    private static function started(Process $process, int $port): self
    {
        $process->start();
        for ($try = 0; $try < 50; ++$try) {
            try {
                fclose(@fsockopen('127.0.0.1', $port));
                break;
            } catch (SafeExceptionInterface) {
                usleep(100_000);
            }
        }

        return new self($process, $port);
    }
}
