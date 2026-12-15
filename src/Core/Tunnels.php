<?php

declare(strict_types=1);

namespace Ackroyd\Core;

use Ackroyd\Core\Error\ToolMissing;
use Ackroyd\Core\Error\TunnelFailed;
use Ackroyd\Core\Error\TunnelNotFound;
use DateTimeImmutable;
use DateTimeZone;
use RuntimeException;
use Safe\Exceptions\SafeExceptionInterface;
use Tkotosz\NoThrow\NoThrow;

use function Safe\fclose;
use function Safe\file_get_contents;
use function Safe\file_put_contents;
use function Safe\glob;
use function Safe\json_decode;
use function Safe\json_encode;
use function Safe\proc_close;
use function Safe\stream_socket_get_name;
use function Safe\unlink;

/**
 * The background SSH connections Ackroyd starts, and their state between runs. Each is an SSH
 * control master (`ssh -f -N -M -S <socket>`): `-O check` asks whether it is up, `-O exit` ends
 * it. `ssh` is run without a shell, found on the PATH or named by `ACKROYD_SSH`; its error output
 * goes to a log file beside the state, since the connection outlives this process.
 */
final readonly class Tunnels
{
    public const string SETTING = 'ACKROYD_SSH';

    #[NoThrow]
    public function __construct(private string $ssh, private Home $home)
    {
    }

    /**
     * A SOCKS proxy through the environment (`ssh -D`) on the given local port, or a free one.
     *
     * @throws RuntimeException when its state can't be written
     */
    public function openProxy(Target $target, string $address, ?int $localPort = null): Tunnel|TunnelFailed|ToolMissing
    {
        $port = $localPort ?? $this->freePort();
        if ($port instanceof TunnelFailed) {
            return $port;
        }

        return $this->open('proxy', $target, $address, $port, ['-D', "127.0.0.1:$port"]);
    }

    /**
     * A local port forwarded to a host and port the environment reaches (`ssh -L`): the given
     * local port, or a free one.
     *
     * @param string $kind what it opens (`rabbitmq`), as `cloud:tunnel:list` shows it
     * @param string $remoteHost the host, as the environment resolves it (`localhost` is the node)
     * @throws RuntimeException when its state can't be written
     */
    public function forward(
        string $kind,
        Target $target,
        string $address,
        string $remoteHost,
        int $remotePort,
        ?int $localPort = null,
    ): Tunnel|TunnelFailed|ToolMissing {
        $port = $localPort ?? $this->freePort();
        if ($port instanceof TunnelFailed) {
            return $port;
        }

        return $this->open($kind, $target, $address, $port, ['-L', "127.0.0.1:$port:$remoteHost:$remotePort"]);
    }

    /**
     * Every tunnel kept, each checked: up or not, oldest first.
     *
     * @return list<OpenTunnel>
     * @throws RuntimeException when the state can't be read
     */
    public function all(): array
    {
        $open = [];
        foreach ($this->kept() as $tunnel) {
            $open[] = new OpenTunnel($tunnel, $this->alive($tunnel));
        }
        usort(
            $open,
            static fn (OpenTunnel $a, OpenTunnel $b): int
                => [$a->tunnel->openedAt, $a->tunnel->id] <=> [$b->tunnel->openedAt, $b->tunnel->id],
        );

        return $open;
    }

    /**
     * Ends a tunnel and forgets it; one already down is only forgotten.
     *
     * @throws RuntimeException when its state can't be removed
     */
    public function close(string $id): Tunnel|TunnelNotFound|TunnelFailed
    {
        $tunnel = null;
        foreach ($this->kept() as $kept) {
            if ($kept->id === $id) {
                $tunnel = $kept;
            }
        }
        if ($tunnel === null) {
            return new TunnelNotFound($id);
        }
        if ($this->alive($tunnel)) {
            $ended = $this->ssh(['-S', $this->socket($id), '-O', 'exit', $tunnel->address]);
            if ($ended['code'] !== 0) {
                return new TunnelFailed("close $id", $ended['code'], $ended['said']);
            }
        }
        $this->forget($id);

        return $tunnel;
    }

    /**
     * @param list<string> $forward the forwarding options (`-D 127.0.0.1:1080`, `-L …`)
     * @throws RuntimeException when its state can't be written
     */
    private function open(
        string $kind,
        Target $target,
        string $address,
        int $port,
        array $forward,
    ): Tunnel|TunnelFailed|ToolMissing {
        $id = bin2hex(random_bytes(4));
        $log = $this->folder() . "/$id.log";
        $started = $this->ssh(
            ['-f', '-N', '-M', '-S', $this->socket($id), '-o', 'ExitOnForwardFailure=yes', ...$forward, $address],
            $log,
        );
        if ($started['code'] !== 0) {
            $this->forget($id);
        }
        if ($started['code'] === 127 || $started['code'] === 126) {
            return new ToolMissing('ssh', $this->ssh, self::SETTING);
        }
        if ($started['code'] !== 0) {
            return new TunnelFailed("open a $kind to $address", $started['code'], $started['said']);
        }
        $tunnel = new Tunnel(
            $id,
            $kind,
            $target,
            $address,
            $port,
            new DateTimeImmutable('now', new DateTimeZone('UTC'))->format('Y-m-d\TH:i:s\Z'),
        );
        try {
            file_put_contents($this->folder() . "/$id.json", json_encode($tunnel->toArray(), JSON_PRETTY_PRINT));
        } catch (SafeExceptionInterface $failed) {
            throw new RuntimeException("Can't keep the tunnel $id: {$failed->getMessage()}", previous: $failed);
        }

        return $tunnel;
    }

    private function alive(Tunnel $tunnel): bool
    {
        return file_exists($this->socket($tunnel->id))
            && $this->ssh(['-S', $this->socket($tunnel->id), '-O', 'check', $tunnel->address])['code'] === 0;
    }

    /**
     * @return list<Tunnel>
     * @throws RuntimeException when the state can't be read
     */
    private function kept(): array
    {
        try {
            $files = glob($this->folder() . '/*.json');
            $tunnels = [];
            foreach ($files as $file) {
                $data = json_decode(file_get_contents($file), true);
                $tunnel = is_array($data) ? Tunnel::fromArray($data) : null;
                if ($tunnel === null) {
                    throw new RuntimeException("$file is not a tunnel Ackroyd kept");
                }
                $tunnels[] = $tunnel;
            }

            return $tunnels;
        } catch (SafeExceptionInterface $failed) {
            throw new RuntimeException("Can't read the tunnels kept: {$failed->getMessage()}", previous: $failed);
        }
    }

    /** @throws RuntimeException */
    private function forget(string $id): void
    {
        try {
            foreach (['json', 'log'] as $extension) {
                $file = $this->folder() . "/$id.$extension";
                if (is_file($file)) {
                    unlink($file);
                }
            }
        } catch (SafeExceptionInterface $failed) {
            throw new RuntimeException("Can't forget the tunnel $id: {$failed->getMessage()}", previous: $failed);
        }
    }

    /** @throws RuntimeException */
    private function folder(): string
    {
        return $this->home->folder('tunnels');
    }

    #[NoThrow]
    private function socket(string $id): string
    {
        return "{$this->home->path}/tunnels/$id.sock";
    }

    /** A port nothing listens on, from the system: bind port 0 on the loopback, read it, let go. */
    private function freePort(): int|TunnelFailed
    {
        // @phpstan-ignore theCodingMachineSafe.function (false is an answer here: no port, said as a TunnelFailed)
        $server = @stream_socket_server('tcp://127.0.0.1:0', $code, $message);
        if ($server === false) {
            return new TunnelFailed('find a free local port', (int) $code, (string) $message);
        }
        $name = stream_socket_get_name($server, false);
        fclose($server);

        return (int) substr($name, (int) strrpos($name, ':') + 1);
    }

    /**
     * Runs `ssh` with its input from /dev/null and its output and error output into a log file
     * (or a temporary one): a background connection keeps them open after this process ends, so
     * they can't be pipes this process waits on.
     *
     * @param list<string> $arguments
     * @return array{code: int, said: string}
     */
    private function ssh(array $arguments, ?string $log = null): array
    {
        $temporary = $log === null;
        $log ??= sys_get_temp_dir() . '/ackroyd-ssh-' . bin2hex(random_bytes(6)) . '.log';
        // Safe's proc_open takes one string, run by a shell; a list runs no shell
        // @phpstan-ignore theCodingMachineSafe.function
        $process = @proc_open(
            [$this->ssh, ...$arguments],
            [0 => ['file', '/dev/null', 'r'], 1 => ['file', $log, 'a'], 2 => ['file', $log, 'a']],
            $pipes,
        );
        if ($process === false) {
            return ['code' => 127, 'said' => "can't run $this->ssh"];
        }
        $code = proc_close($process);
        try {
            $said = is_file($log) ? trim(file_get_contents($log)) : '';
            if ($temporary && is_file($log)) {
                unlink($log);
            }
        } catch (SafeExceptionInterface) {
            $said = '';
        }

        return ['code' => $code, 'said' => $said];
    }
}
