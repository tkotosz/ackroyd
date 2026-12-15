<?php

declare(strict_types=1);

namespace Ackroyd\Tests\Ports\Cli;

use Ackroyd\Cloud\RabbitMq\OpenRabbitMqCommand;
use Ackroyd\Cloud\RabbitMq\OpenRabbitMqInput;
use Ackroyd\Core\Browser;
use Ackroyd\Core\ConfirmProduction;
use Ackroyd\Core\ExitCode;
use Ackroyd\Tests\Folders;
use PHPUnit\Framework\TestCase;
use Safe\Exceptions\SafeExceptionInterface;
use Symfony\Component\Process\Process;
use Turnout\Console\Message;
use Turnout\Console\Outcome;
use Turnout\Console\Table;
use Turnout\Console\Tone;
use Turnout\Pipeline\Answer;
use Turnout\Pipeline\AnswersBy;

use function Safe\fclose;
use function Safe\file_get_contents;
use function Safe\fsockopen;
use function Safe\glob;
use function Safe\json_decode;
use function Safe\putenv;
use function Safe\stream_socket_get_name;
use function Safe\stream_socket_server;

/**
 * cloud:rabbitmq:open, on the fake magento-cloud and ssh, with a fake RabbitMQ API listening on
 * the port asked for (the fake ssh forwards nothing): the page and login said, each failure
 * answered.
 */
final class OpenRabbitMqCommandTest extends TestCase
{
    private const string ADDRESS = 'abcdefghijk12-staging-xyz1234--mymagento@ssh.example.magento.cloud';

    private string $home;
    private string $sshLog;
    private Process $rabbitMq;
    private int $port;

    protected function setUp(): void
    {
        $this->home = Folders::make('home');
        $this->sshLog = "$this->home/ssh.log";
        putenv("FAKE_SSH_LOG=$this->sshLog");
        $this->port = self::freePort();
        $this->rabbitMq = new Process(
            [PHP_BINARY, '-S', "127.0.0.1:$this->port", Folders::fake('rabbitmq/router.php')],
        );
        $this->rabbitMq->start();
        for ($try = 0; $try < 50; ++$try) {
            try {
                fclose(@fsockopen('127.0.0.1', $this->port));
                break;
            } catch (SafeExceptionInterface) {
                usleep(100_000);
            }
        }
    }

    protected function tearDown(): void
    {
        $this->rabbitMq->stop(0);
        putenv('FAKE_SSH_LOG');
        Folders::remove($this->home);
    }

    public function testTheAdminPageIsForwardedWithoutPrintingTheLogin(): void
    {
        $outcome = $this->open(new OpenRabbitMqInput('abc', 'staging', port: $this->port));

        $id = $this->onlyTunnel();
        self::assertEquals($this->opened($id, false, [
            'RabbitMQ\'s admin page, through ' . self::ADDRESS . '; the login works (tags: policymaker).',
            'The login is not printed: --show-login prints it.',
            "Close it with: ackroyd cloud:tunnel:close $id",
        ]), $outcome);
        self::assertStringContainsString(
            "-L 127.0.0.1:$this->port:localhost:15672 " . self::ADDRESS,
            file_get_contents($this->sshLog),
        );
    }

    public function testATunnelAlreadyOpenIsUsedAgainAndItsLoginShownWhenAsked(): void
    {
        $this->open(new OpenRabbitMqInput('abc', 'staging', port: $this->port));
        $id = $this->onlyTunnel();
        $opened = $this->openedAt($id);

        $outcome = $this->open(new OpenRabbitMqInput('abc', 'staging', showLogin: true));

        self::assertSame($id, $this->onlyTunnel());
        self::assertEquals($this->opened($id, true, [
            'RabbitMQ\'s admin page, through ' . self::ADDRESS . '; the login works (tags: policymaker).',
            "The tunnel was already open (since $opened): used again.",
            "Close it with: ackroyd cloud:tunnel:close $id",
        ]), $outcome);
    }

    public function testAnInstanceIsGoneThroughWithTheEnvironmentsRelationship(): void
    {
        $outcome = $this->open(new OpenRabbitMqInput('abc', 'staging', '2', $this->port));

        self::assertInstanceOf(Outcome::class, $outcome);
        self::assertSame(0, $outcome->code);
        self::assertStringContainsString(
            "-L 127.0.0.1:$this->port:localhost:15672 2." . self::ADDRESS,
            file_get_contents($this->sshLog),
        );
    }

    public function testTheBrowserIsOpenedOrItsFailureWarned(): void
    {
        $opened = $this->open(
            new OpenRabbitMqInput('abc', 'staging', port: $this->port, browser: true),
            [Browser::class => new Browser('true')],
        );
        $failed = $this->open(
            new OpenRabbitMqInput('abc', 'staging', port: $this->port, browser: true),
            [Browser::class => new Browser('/nowhere/browser')],
        );

        self::assertInstanceOf(Outcome::class, $opened);
        self::assertEquals(new Message(Tone::Note, ['Opened in the browser.']), $opened->messages[1]);
        self::assertInstanceOf(Outcome::class, $failed);
        self::assertSame(0, $failed->code);
        self::assertEquals(
            new Message(Tone::Warning, [
                "Can't open the browser: can't run /nowhere/browser: install it, or name another with ACKROYD_BROWSER.",
            ]),
            $failed->messages[1],
        );
    }

    public function testAnEnvironmentWithoutRabbitMqIsSaid(): void
    {
        self::assertEquals(
            Outcome::failure(
                'The environment has no RabbitMQ: its relationships have no rabbitmq.0.host.',
                'Are the project and environment right? magento-cloud relationships shows what it has.',
            )->exitingWith(ExitCode::NOT_FOUND),
            $this->open(new OpenRabbitMqInput('norabbit', 'staging', port: $this->port)),
        );
    }

    public function testARefusedLoginClosesTheTunnel(): void
    {
        self::assertEquals(
            Outcome::failure(
                "RabbitMQ's admin page (http://127.0.0.1:$this->port/) did not take the login: "
                . 'HTTP/1.1 401 Unauthorized.',
                'The tunnel opened for it is closed again.',
            )->exitingWith(ExitCode::TUNNEL_FAILED),
            $this->open(new OpenRabbitMqInput('badlogin', 'staging', port: $this->port)),
        );
        self::assertSame([], glob("$this->home/tunnels/*.json"));
        self::assertStringContainsString('-O exit', file_get_contents($this->sshLog));
    }

    public function testNothingAnsweringThroughTheTunnelIsSaid(): void
    {
        $this->rabbitMq->stop(0);

        $outcome = $this->open(new OpenRabbitMqInput('abc', 'staging', port: $this->port));

        self::assertInstanceOf(Outcome::class, $outcome);
        self::assertSame(ExitCode::TUNNEL_FAILED, $outcome->code);
        self::assertStringStartsWith(
            "RabbitMQ's admin page (http://127.0.0.1:$this->port/) did not answer through the tunnel: ",
            $outcome->messages[0]->lines[0],
        );
        self::assertSame([], glob("$this->home/tunnels/*.json"));
    }

    public function testMagentoCloudFailingIsSaid(): void
    {
        self::assertEquals(
            Outcome::failure(
                'magento-cloud environment:info type failed (exit code 1).',
                "[ProjectNotFoundException]\nSpecified project not found: missing",
                'Is magento-cloud logged in (magento-cloud auth:info), and are the project and environment right?',
            )->exitingWith(ExitCode::CLOUD_FAILED),
            $this->open(new OpenRabbitMqInput('missing', 'staging')),
        );
    }

    public function testProductionIsAskedAboutAndRefusedWithoutAnAnswer(): void
    {
        $question = new ConfirmProduction('production', 'open a tunnel to RabbitMQ\'s admin page');
        $answers = new AnswersBy(Answer::to(ConfirmProduction::class, static fn (ConfirmProduction $q): ?bool => null));

        $outcome = $this->open(new OpenRabbitMqInput('abc', 'production', port: $this->port), answers: $answers);

        self::assertEquals([$question], $answers->asked());
        self::assertEquals(
            Outcome::failure(
                'production is a production environment: confirm it in a terminal, or add --allow-production.',
            )->exitingWith(ExitCode::REFUSED),
            $outcome,
        );
        self::assertFileDoesNotExist($this->sshLog);
    }

    public function testProductionAnsweredNoIsRefused(): void
    {
        $answers = new AnswersBy(Answer::to(ConfirmProduction::class, static fn (ConfirmProduction $q): bool => false));

        self::assertEquals(
            Outcome::failure('Not confirmed: nothing was done on production.')->exitingWith(ExitCode::REFUSED),
            $this->open(new OpenRabbitMqInput('abc', 'production', port: $this->port), answers: $answers),
        );
        self::assertFileDoesNotExist($this->sshLog);
    }

    public function testProductionAnsweredYesOrAllowedOpens(): void
    {
        $yes = new AnswersBy(Answer::to(ConfirmProduction::class, static fn (ConfirmProduction $q): bool => true));
        $unasked = new AnswersBy();

        $confirmed = $this->open(new OpenRabbitMqInput('abc', 'production', port: $this->port), answers: $yes);
        $this->open(
            new OpenRabbitMqInput('abc', 'production', port: $this->port, allowProduction: true),
            answers: $unasked,
        );

        self::assertInstanceOf(Outcome::class, $confirmed);
        self::assertSame(0, $confirmed->code);
        self::assertSame([], $unasked->asked());
        self::assertCount(1, glob("$this->home/tunnels/*.json"));
    }

    public function testOtherEnvironmentsAreNotAskedAbout(): void
    {
        $answers = new AnswersBy();

        $this->open(new OpenRabbitMqInput('abc', 'staging', port: $this->port), answers: $answers);

        self::assertSame([], $answers->asked());
    }

    /** @param array<class-string, object> $services */
    private function open(OpenRabbitMqInput $input, array $services = [], ?AnswersBy $answers = null): mixed
    {
        return Run::command(OpenRabbitMqCommand::class, $input, $this->home, $services, $answers);
    }

    /** @param list<string> $notes */
    private function opened(string $id, bool $login, array $notes): Outcome
    {
        $row = [
            'id' => $id,
            'kind' => 'rabbitmq',
            'project' => 'abc',
            'environment' => 'staging',
            'port' => $this->port,
            'url' => "http://127.0.0.1:$this->port/",
        ];
        if ($login) {
            $row += ['username' => 'mymagento', 'password' => 'made-up-password'];
        }

        return Outcome::table(Table::of([$row]))->with(Tone::Note, ...$notes);
    }

    private function onlyTunnel(): string
    {
        $files = glob("$this->home/tunnels/*.json");
        self::assertCount(1, $files);

        return basename($files[0], '.json');
    }

    private function openedAt(string $id): string
    {
        $kept = json_decode(file_get_contents("$this->home/tunnels/$id.json"), true);
        self::assertIsArray($kept);
        self::assertIsString($kept['openedAt']);

        return $kept['openedAt'];
    }

    private static function freePort(): int
    {
        $socket = stream_socket_server('tcp://127.0.0.1:0');
        $name = stream_socket_get_name($socket, false);
        fclose($socket);

        return (int) substr($name, (int) strrpos($name, ':') + 1);
    }
}
