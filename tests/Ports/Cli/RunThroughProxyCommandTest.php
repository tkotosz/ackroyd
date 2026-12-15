<?php

declare(strict_types=1);

namespace Ackroyd\Tests\Ports\Cli;

use Ackroyd\Cloud\ProxyRun\RunCommand;
use Ackroyd\Cloud\ProxyRun\RunThroughProxyCommand;
use Ackroyd\Cloud\ProxyRun\RunThroughProxyInput;
use Ackroyd\Core\ExitCode;
use Ackroyd\Core\Home;
use Ackroyd\Core\Tunnels;
use Ackroyd\Tests\FakeServer;
use Ackroyd\Tests\Folders;
use PHPUnit\Framework\TestCase;
use Turnout\Console\Message;
use Turnout\Console\Outcome;
use Turnout\Console\Tone;
use Turnout\Pipeline\Answer;
use Turnout\Pipeline\AnswersBy;
use Turnout\Pipeline\Stop;
use Turnout\Pipeline\Waiting;

use function Safe\file_get_contents;
use function Safe\glob;
use function Safe\putenv;

/**
 * cloud:proxy:run, on the fake magento-cloud and ssh, the fake SOCKS proxy listening on the port
 * asked for: the command run with the proxy, its exit code passed through, the proxy closed after.
 */
final class RunThroughProxyCommandTest extends TestCase
{
    private const string ADDRESS = 'abcdefghijk12-staging-xyz1234--mymagento@ssh.example.magento.cloud';

    private string $home;
    private string $sshLog;
    private FakeServer $socks;

    protected function setUp(): void
    {
        $this->home = Folders::make('home');
        $this->sshLog = "$this->home/ssh.log";
        putenv("FAKE_SSH_LOG=$this->sshLog");
        $this->socks = FakeServer::socks5();
    }

    protected function tearDown(): void
    {
        $this->socks->stop();
        putenv('FAKE_SSH_LOG');
        Folders::remove($this->home);
    }

    public function testTheCommandRunsWithTheProxyAndItsExitCodeIsPassedThrough(): void
    {
        $seen = "$this->home/seen";
        $program = ['sh', '-c', "printf '%s %s' \"\$ALL_PROXY\" \"\$no_proxy\" > $seen; exit 3"];
        $proxy = "socks5h://127.0.0.1:{$this->socks->port}";

        $outcome = $this->runThroughProxy($program);

        self::assertEquals(new Outcome(3, [new Message(Tone::Note, [
            'Ran ' . implode(' ', $program) . ' through ' . self::ADDRESS
            . " (egress IP 203.0.113.7), with ALL_PROXY=$proxy: exit code 3.",
            'The proxy is closed.',
        ])]), $outcome);
        self::assertSame("$proxy localhost,127.0.0.1", file_get_contents($seen));
        self::assertSame([], glob("$this->home/tunnels/*.json"));
        self::assertStringContainsString('-O exit', file_get_contents($this->sshLog));
    }

    public function testACommandNotFoundIs127AndTheProxyIsClosed(): void
    {
        $outcome = $this->runThroughProxy(['no-such-program-anywhere']);

        self::assertInstanceOf(Outcome::class, $outcome);
        self::assertSame(127, $outcome->code);
        self::assertStringEndsWith(
            'exit code 127 (not found, or could not be run).',
            $outcome->messages[0]->lines[0],
        );
        self::assertSame([], glob("$this->home/tunnels/*.json"));
    }

    public function testCtrlCEndsTheCommandAfterItsGraceAndClosesTheProxy(): void
    {
        $stop = new AnswersBy(Answer::to(Waiting::class, static fn (Waiting $w): Stop => new Stop()));
        $tunnels = new Tunnels(Folders::fake('ssh'), new Home($this->home));
        $started = microtime(true);

        $outcome = $this->runThroughProxy(['sleep', '30'], $stop, [RunCommand::class => new RunCommand($tunnels, 0.2)]);

        self::assertLessThan(10, microtime(true) - $started);
        self::assertInstanceOf(Outcome::class, $outcome);
        self::assertSame(128 + 15, $outcome->code);
        self::assertSame(
            ['Stopped with Ctrl+C.', 'The proxy is closed.'],
            array_slice($outcome->messages[0]->lines, 1),
        );
        self::assertSame([], glob("$this->home/tunnels/*.json"));
    }

    public function testAFailedEgressCheckIsWarnedAndTheCommandRunsAnyway(): void
    {
        $outcome = $this->runThroughProxy(['true'], port: FakeServer::freePort());

        self::assertInstanceOf(Outcome::class, $outcome);
        self::assertSame(0, $outcome->code);
        self::assertSame(Tone::Warning, $outcome->messages[1]->tone);
        self::assertStringStartsWith(
            'The egress IP check (http://ip.example/) failed before it ran: ',
            $outcome->messages[1]->lines[0],
        );
    }

    public function testProductionIsRefusedWithoutAnAnswerAndNothingRuns(): void
    {
        $seen = "$this->home/seen";

        $outcome = Run::command(
            RunThroughProxyCommand::class,
            new RunThroughProxyInput(['touch', $seen], 'abc', 'production'),
            $this->home,
        );

        self::assertEquals(
            Outcome::failure(
                'production is a production environment: confirm it in a terminal, or add --allow-production.',
            )->exitingWith(ExitCode::REFUSED),
            $outcome,
        );
        self::assertFileDoesNotExist($seen);
        self::assertFileDoesNotExist($this->sshLog);
    }

    public function testAProxyThatCantOpenIsATunnelFailure(): void
    {
        $outcome = Run::command(
            RunThroughProxyCommand::class,
            new RunThroughProxyInput(['true'], 'abc', 'refused'),
            $this->home,
        );

        self::assertInstanceOf(Outcome::class, $outcome);
        self::assertSame(ExitCode::TUNNEL_FAILED, $outcome->code);
    }

    /**
     * @param list<string> $program
     * @param array<class-string, object> $services
     */
    private function runThroughProxy(
        array $program,
        ?AnswersBy $answers = null,
        array $services = [],
        ?int $port = null,
    ): mixed {
        return Run::command(
            RunThroughProxyCommand::class,
            new RunThroughProxyInput($program, 'abc', 'staging', port: $port ?? $this->socks->port),
            $this->home,
            $services,
            $answers,
        );
    }
}
