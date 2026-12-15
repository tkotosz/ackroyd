<?php

declare(strict_types=1);

namespace Ackroyd\Tests\Unit\Core;

use Ackroyd\Core\Error\ToolMissing;
use Ackroyd\Core\Error\TunnelFailed;
use Ackroyd\Core\Error\TunnelNotFound;
use Ackroyd\Core\Home;
use Ackroyd\Core\Target;
use Ackroyd\Core\Tunnel;
use Ackroyd\Core\Tunnels;
use Ackroyd\Tests\Folders;
use PHPUnit\Framework\TestCase;
use RuntimeException;

use function Safe\chmod;
use function Safe\file_get_contents;
use function Safe\file_put_contents;
use function Safe\fileperms;
use function Safe\json_encode;
use function Safe\mkdir;
use function Safe\putenv;
use function Safe\touch;
use function Safe\unlink;

/** Tunnels: opened as SSH control masters, kept between runs, checked and closed; against a fake ssh. */
final class TunnelsTest extends TestCase
{
    private string $home;
    private string $log;

    protected function setUp(): void
    {
        $this->home = Folders::make('home');
        $this->log = "$this->home/ssh.log";
        putenv("FAKE_SSH_LOG=$this->log");
    }

    protected function tearDown(): void
    {
        putenv('FAKE_SSH_LOG');
        Folders::remove($this->home);
    }

    public function testAProxyIsOpenedKeptAndListed(): void
    {
        $tunnels = $this->tunnels();

        $tunnel = $tunnels->openProxy(new Target('abc', 'main'), 'user@ssh.example');

        self::assertInstanceOf(Tunnel::class, $tunnel);
        self::assertSame('proxy', $tunnel->kind);
        self::assertMatchesRegularExpression('/^[0-9a-f]{8}$/', $tunnel->id);
        self::assertGreaterThan(0, $tunnel->localPort);
        self::assertMatchesRegularExpression('/^\d{4}-\d\d-\d\dT\d\d:\d\d:\d\dZ$/', $tunnel->openedAt);
        self::assertStringContainsString(
            "-f -N -M -S $this->home/tunnels/$tunnel->id.sock -o ExitOnForwardFailure=yes "
            . "-D 127.0.0.1:$tunnel->localPort user@ssh.example",
            file_get_contents($this->log),
        );
        $all = $tunnels->all();
        self::assertCount(1, $all);
        self::assertEquals($tunnel, $all[0]->tunnel);
        self::assertTrue($all[0]->alive);
        self::assertSame(0o700, fileperms("$this->home/tunnels") & 0o777);
    }

    public function testTunnelsAreListedOldestFirst(): void
    {
        $tunnels = $this->tunnels();
        $this->keep(new Tunnel('bbbbbbbb', 'proxy', new Target(), 'a@b', 1081, '2026-12-14T09:00:00Z'));
        $this->keep(new Tunnel('aaaaaaaa', 'proxy', new Target(), 'a@b', 1080, '2026-12-14T10:00:00Z'));
        $this->keep(new Tunnel('cccccccc', 'proxy', new Target(), 'a@b', 1082, '2026-12-14T09:00:00Z'));

        self::assertSame(
            ['bbbbbbbb', 'cccccccc', 'aaaaaaaa'],
            array_map(static fn ($open): string => $open->tunnel->id, $tunnels->all()),
        );
    }

    public function testATunnelWhoseConnectionEndedIsNotAlive(): void
    {
        $tunnels = $this->tunnels();
        $tunnel = $tunnels->openProxy(new Target(), 'user@ssh.example');
        self::assertInstanceOf(Tunnel::class, $tunnel);
        unlink("$this->home/tunnels/$tunnel->id.sock");

        self::assertFalse($tunnels->all()[0]->alive);
    }

    public function testClosingEndsTheConnectionAndForgetsIt(): void
    {
        $tunnels = $this->tunnels();
        $tunnel = $tunnels->openProxy(new Target(), 'user@ssh.example');
        self::assertInstanceOf(Tunnel::class, $tunnel);

        self::assertEquals($tunnel, $tunnels->close($tunnel->id));
        self::assertSame([], $tunnels->all());
        self::assertStringContainsString(
            "-S $this->home/tunnels/$tunnel->id.sock -O exit user@ssh.example",
            file_get_contents($this->log),
        );
        self::assertSame([], Folders::names("$this->home/tunnels"));
    }

    public function testClosingATunnelAlreadyDownOnlyForgetsIt(): void
    {
        $tunnels = $this->tunnels();
        $tunnel = $tunnels->openProxy(new Target(), 'user@ssh.example');
        self::assertInstanceOf(Tunnel::class, $tunnel);
        unlink("$this->home/tunnels/$tunnel->id.sock");

        self::assertEquals($tunnel, $tunnels->close($tunnel->id));
        self::assertStringNotContainsString('-O exit', file_get_contents($this->log));
        self::assertSame([], $tunnels->all());
    }

    public function testClosingAnUnknownTunnelIsNotFound(): void
    {
        self::assertEquals(new TunnelNotFound('nope'), $this->tunnels()->close('nope'));
    }

    public function testAFailedExitIsSaid(): void
    {
        $script = "$this->home/ssh-no-exit";
        file_put_contents(
            $script,
            "#!/bin/sh\ncase \"\$*\" in *'-O exit'*) echo 'mux_client_request_session: no' >&2; exit 255;; esac\n"
            . "exit 0\n",
        );
        chmod($script, 0o755);
        $tunnels = new Tunnels($script, new Home($this->home));
        $this->keep(new Tunnel('aaaaaaaa', 'proxy', new Target(), 'a@b', 1080, '2026-12-14T10:00:00Z'));
        touch("$this->home/tunnels/aaaaaaaa.sock");

        self::assertEquals(
            new TunnelFailed('close aaaaaaaa', 255, 'mux_client_request_session: no'),
            $tunnels->close('aaaaaaaa'),
        );
    }

    public function testAPortIsForwardedOnTheGivenOrAFreeLocalPort(): void
    {
        $tunnels = $this->tunnels();
        $target = new Target('abc', 'main');

        $given = $tunnels->forward('rabbitmq', $target, 'user@ssh.example', 'localhost', 15672, 15681);
        $free = $tunnels->forward('rabbitmq', $target, 'user@ssh.example', 'rabbitmq.internal', 15672);

        self::assertInstanceOf(Tunnel::class, $given);
        self::assertInstanceOf(Tunnel::class, $free);
        self::assertSame(['rabbitmq', 15681], [$given->kind, $given->localPort]);
        self::assertGreaterThan(0, $free->localPort);
        self::assertStringContainsString(
            "-o ExitOnForwardFailure=yes -L 127.0.0.1:15681:localhost:15672 user@ssh.example\n"
            . "-f -N -M -S $this->home/tunnels/$free->id.sock -o ExitOnForwardFailure=yes "
            . "-L 127.0.0.1:$free->localPort:rabbitmq.internal:15672 user@ssh.example",
            file_get_contents($this->log),
        );
    }

    public function testAnUnreachableHostIsSaid(): void
    {
        $failed = $this->tunnels()->openProxy(new Target(), 'refused@ssh.example');

        self::assertInstanceOf(TunnelFailed::class, $failed);
        self::assertSame('open a proxy to refused@ssh.example', $failed->what);
        self::assertSame(255, $failed->exitCode);
        self::assertSame('ssh: connect to host refused@ssh.example port 22: Connection refused', $failed->said);
        self::assertSame([], $this->tunnels()->all());
        self::assertSame([], Folders::names("$this->home/tunnels"));
    }

    public function testAMissingSshIsSaid(): void
    {
        $missing = new Tunnels('/nowhere/ssh', new Home($this->home))->openProxy(new Target(), 'user@ssh.example');

        self::assertEquals(new ToolMissing('ssh', '/nowhere/ssh', 'ACKROYD_SSH'), $missing);
    }

    public function testAStateFileThatIsNoTunnelIsAnError(): void
    {
        mkdir("$this->home/tunnels");
        file_put_contents("$this->home/tunnels/x.json", '{"id": 1}');

        try {
            $this->tunnels()->all();
            self::fail('No exception');
        } catch (RuntimeException $failed) {
            self::assertSame("$this->home/tunnels/x.json is not a tunnel Ackroyd kept", $failed->getMessage());
        }
    }

    private function tunnels(): Tunnels
    {
        return new Tunnels(Folders::fake('ssh'), new Home($this->home));
    }

    private function keep(Tunnel $tunnel): void
    {
        if (!is_dir("$this->home/tunnels")) {
            mkdir("$this->home/tunnels");
        }
        file_put_contents("$this->home/tunnels/$tunnel->id.json", json_encode($tunnel->toArray()));
    }
}
