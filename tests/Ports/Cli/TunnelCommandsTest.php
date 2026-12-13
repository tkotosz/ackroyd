<?php

declare(strict_types=1);

namespace Ackroyd\Tests\Ports\Cli;

use Ackroyd\Cloud\Tunnel\CloseTunnelCommand;
use Ackroyd\Cloud\Tunnel\CloseTunnelInput;
use Ackroyd\Cloud\Tunnel\ListTunnelsCommand;
use Ackroyd\Cloud\Tunnel\ShowTunnels;
use Ackroyd\Core\ExitCode;
use Ackroyd\Core\Home;
use Ackroyd\Core\Target;
use Ackroyd\Core\Tunnel;
use Ackroyd\Core\Tunnels;
use Ackroyd\Tests\Folders;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Turnout\Console\NoInput;
use Turnout\Console\Outcome;
use Turnout\Console\Table;
use Turnout\Console\Tone;

use function Safe\chmod;
use function Safe\file_put_contents;
use function Safe\touch;

/** cloud:tunnel:list and cloud:tunnel:close, on tunnels opened through the fake ssh. */
final class TunnelCommandsTest extends TestCase
{
    private string $home;

    protected function setUp(): void
    {
        $this->home = Folders::make('home');
    }

    protected function tearDown(): void
    {
        Folders::remove($this->home);
    }

    public function testTheTunnelsAreATable(): void
    {
        $tunnel = $this->open(new Target('abc', 'main'));

        $outcome = Run::command(ListTunnelsCommand::class, new NoInput(), $this->home);

        self::assertEquals(Outcome::table(Table::of([[
            'id' => $tunnel->id, 'kind' => 'proxy', 'project' => 'abc', 'environment' => 'main', 'instance' => null,
            'port' => $tunnel->localPort, 'alive' => true, 'opened' => $tunnel->openedAt,
        ]])), $outcome);
    }

    public function testNoTunnelsIsAnEmptyTableAndANote(): void
    {
        self::assertEquals(
            Outcome::table(Table::of([], ShowTunnels::COLUMNS))->with(
                Tone::Note,
                'No tunnels: cloud:proxy:open opens one.',
            ),
            Run::command(ListTunnelsCommand::class, new NoInput(), $this->home),
        );
    }

    public function testOneTunnelIsClosedByItsId(): void
    {
        $tunnel = $this->open(new Target());
        $other = $this->open(new Target());

        $outcome = Run::command(CloseTunnelCommand::class, new CloseTunnelInput($tunnel->id), $this->home);

        self::assertEquals(Outcome::success("Closed $tunnel->id (proxy on port $tunnel->localPort)."), $outcome);
        self::assertSame(
            [$other->id],
            array_map(static fn ($open): string => $open->tunnel->id, $this->tunnels()->all()),
        );
    }

    public function testAllTunnelsAreClosed(): void
    {
        $this->open(new Target());
        $this->open(new Target());
        $said = array_map(
            static fn ($open): string => "Closed {$open->tunnel->id} (proxy on port {$open->tunnel->localPort}).",
            $this->tunnels()->all(),
        );

        $outcome = Run::command(CloseTunnelCommand::class, new CloseTunnelInput(all: true), $this->home);

        self::assertEquals(Outcome::success(...$said), $outcome);
        self::assertSame([], $this->tunnels()->all());
    }

    public function testNothingToCloseIsSaid(): void
    {
        self::assertEquals(
            Outcome::success('No tunnels to close.'),
            Run::command(CloseTunnelCommand::class, new CloseTunnelInput(all: true), $this->home),
        );
    }

    /** @return iterable<string, array{CloseTunnelInput}> */
    public static function unclear(): iterable
    {
        yield 'neither' => [new CloseTunnelInput()];
        yield 'an empty id' => [new CloseTunnelInput('')];
        yield 'both' => [new CloseTunnelInput('abcd1234', true)];
    }

    #[DataProvider('unclear')]
    public function testAnIdOrAllIsNeeded(CloseTunnelInput $input): void
    {
        self::assertEquals(
            Outcome::invalid(['id' => 'give a tunnel\'s id, or --all (not both)']),
            Run::command(CloseTunnelCommand::class, $input, $this->home),
        );
    }

    public function testAnUnknownTunnelIsNotFound(): void
    {
        self::assertEquals(
            Outcome::failure(
                'No tunnel nope: cloud:tunnel:list shows the tunnels and their ids.',
            )->exitingWith(ExitCode::NOT_FOUND),
            Run::command(CloseTunnelCommand::class, new CloseTunnelInput('nope'), $this->home),
        );
    }

    public function testAFailedCloseIsSaid(): void
    {
        $script = "$this->home/ssh-no-exit";
        file_put_contents($script, "#!/bin/sh\ncase \"\$*\" in *'-O exit'*) echo 'no' >&2; exit 255;; esac\nexit 0\n");
        chmod($script, 0o755);
        $tunnel = $this->open(new Target());
        touch("$this->home/tunnels/$tunnel->id.sock");

        $outcome = Run::command(CloseTunnelCommand::class, new CloseTunnelInput($tunnel->id), $this->home, [
            Tunnels::class => new Tunnels($script, new Home($this->home)),
        ]);

        self::assertEquals(
            Outcome::failure("Can't close $tunnel->id (ssh exit code 255).", 'no')
                ->exitingWith(ExitCode::TUNNEL_FAILED),
            $outcome,
        );
    }

    private function open(Target $target): Tunnel
    {
        $tunnel = $this->tunnels()->openProxy($target, 'user@ssh.example');
        self::assertInstanceOf(Tunnel::class, $tunnel);

        return $tunnel;
    }

    private function tunnels(): Tunnels
    {
        return new Tunnels(Folders::fake('ssh'), new Home($this->home));
    }
}
