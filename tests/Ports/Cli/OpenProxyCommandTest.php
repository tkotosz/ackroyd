<?php

declare(strict_types=1);

namespace Ackroyd\Tests\Ports\Cli;

use Ackroyd\Cloud\Proxy\OpenProxyCommand;
use Ackroyd\Cloud\Proxy\OpenProxyInput;
use Ackroyd\Core\ExitCode;
use Ackroyd\Core\Home;
use Ackroyd\Core\MagentoCloud;
use Ackroyd\Core\Tunnels;
use Ackroyd\Tests\FakeServer;
use Ackroyd\Tests\Folders;
use PHPUnit\Framework\TestCase;
use Turnout\Console\Outcome;
use Turnout\Console\Table;
use Turnout\Console\Tone;

use function Safe\file_get_contents;
use function Safe\glob;
use function Safe\json_decode;

/** cloud:proxy:open, on the fake magento-cloud and ssh: the proxy said, each failure answered. */
final class OpenProxyCommandTest extends TestCase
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

    public function testTheProxyOpenedIsSaidWithItsEgressIp(): void
    {
        $socks = FakeServer::socks5();

        $outcome = Run::command(
            OpenProxyCommand::class,
            new OpenProxyInput('abc', 'main', '1', $socks->port),
            $this->home,
        );
        $socks->stop();

        self::assertInstanceOf(Outcome::class, $outcome);
        self::assertInstanceOf(Table::class, $outcome->table);
        [$row] = $outcome->table->keyed();
        $id = $row['id'];
        self::assertIsString($id);
        self::assertEquals(
            Outcome::table(Table::of([[
                'id' => $id,
                'kind' => 'proxy',
                'project' => 'abc',
                'environment' => 'main',
                'port' => $socks->port,
                'proxy' => "socks5h://127.0.0.1:$socks->port",
                'egress' => '203.0.113.7',
            ]]))->with(
                Tone::Note,
                "A SOCKS proxy on 127.0.0.1:$socks->port, through "
                . '1.abcdefghijk12-main-xyz1234--mymagento@ssh.example.magento.cloud.',
                "Point a tool at it: export ALL_PROXY=socks5h://127.0.0.1:$socks->port NO_PROXY=localhost,127.0.0.1",
                '(curl, PHP, git and Python read ALL_PROXY; Node\'s fetch does not)',
                "Close it with: ackroyd cloud:tunnel:close $id",
            ),
            $outcome,
        );
        self::assertFileExists("$this->home/tunnels/$id.json");
    }

    public function testAnOpenProxyIsUsedAgainAndAFailedCheckWarned(): void
    {
        $first = Run::command(OpenProxyCommand::class, new OpenProxyInput('abc', 'main'), $this->home);
        $again = Run::command(OpenProxyCommand::class, new OpenProxyInput('abc', 'main'), $this->home);

        self::assertInstanceOf(Outcome::class, $first);
        self::assertInstanceOf(Outcome::class, $again);
        self::assertInstanceOf(Table::class, $first->table);
        self::assertEquals($first->table, $again->table);
        self::assertNull($first->table->keyed()[0]['egress']);
        self::assertCount(1, glob("$this->home/tunnels/*.json"));
        self::assertContains(
            'It was already open (since ' . $this->openedAt() . '): used again.',
            $again->messages[0]->lines,
        );
        self::assertSame(Tone::Warning, $again->messages[1]->tone);
        self::assertStringStartsWith(
            'The egress IP check (http://ip.example/) failed: ',
            $again->messages[1]->lines[0],
        );
        self::assertStringEndsWith('. The proxy is open anyway.', $again->messages[1]->lines[0]);
    }

    public function testAnotherPortIsAnotherProxy(): void
    {
        $port = FakeServer::freePort();

        Run::command(OpenProxyCommand::class, new OpenProxyInput('abc', 'main'), $this->home);
        Run::command(OpenProxyCommand::class, new OpenProxyInput('abc', 'main', port: $port), $this->home);

        self::assertCount(2, glob("$this->home/tunnels/*.json"));
    }

    public function testProductionIsRefusedWithoutAnAnswer(): void
    {
        self::assertEquals(
            Outcome::failure(
                'production is a production environment: confirm it in a terminal, or add --allow-production.',
            )->exitingWith(ExitCode::REFUSED),
            Run::command(OpenProxyCommand::class, new OpenProxyInput('abc', 'production'), $this->home),
        );
    }

    private function openedAt(): string
    {
        $kept = json_decode(file_get_contents(glob("$this->home/tunnels/*.json")[0]), true);
        self::assertIsArray($kept);
        self::assertIsString($kept['openedAt']);

        return $kept['openedAt'];
    }

    public function testMagentoCloudFailingIsSaid(): void
    {
        $outcome = Run::command(OpenProxyCommand::class, new OpenProxyInput('missing', 'main'), $this->home);

        self::assertEquals(
            Outcome::failure(
                'magento-cloud environment:info type failed (exit code 1).',
                "[ProjectNotFoundException]\nSpecified project not found: missing",
                'Is magento-cloud logged in (magento-cloud auth:info), and are the project and environment right?',
            )->exitingWith(ExitCode::CLOUD_FAILED),
            $outcome,
        );
    }

    public function testAMissingMagentoCloudIsSaid(): void
    {
        $outcome = Run::command(OpenProxyCommand::class, new OpenProxyInput(), $this->home, [
            MagentoCloud::class => new MagentoCloud('/nowhere/magento-cloud'),
        ]);

        self::assertEquals(
            Outcome::failure(
                "Can't run magento-cloud (/nowhere/magento-cloud): install it, put it on the PATH, "
                . 'or name it with ACKROYD_MAGENTO_CLOUD.',
            )
                ->exitingWith(ExitCode::TOOL_MISSING),
            $outcome,
        );
    }

    public function testAMissingSshIsSaid(): void
    {
        $outcome = Run::command(OpenProxyCommand::class, new OpenProxyInput(), $this->home, [
            Tunnels::class => new Tunnels('/nowhere/ssh', new Home($this->home)),
        ]);

        self::assertEquals(
            Outcome::failure(
                "Can't run ssh (/nowhere/ssh): install it, put it on the PATH, or name it with ACKROYD_SSH.",
            )
                ->exitingWith(ExitCode::TOOL_MISSING),
            $outcome,
        );
    }

    public function testAnUnreachableEnvironmentIsSaid(): void
    {
        $outcome = Run::command(OpenProxyCommand::class, new OpenProxyInput('abc', 'refused'), $this->home);

        $address = 'abcdefghijk12-refused-xyz1234--mymagento@ssh.example.magento.cloud';
        self::assertEquals(
            Outcome::failure(
                "Can't open a proxy to $address (ssh exit code 255).",
                "ssh: connect to host $address port 22: Connection refused",
            )->exitingWith(ExitCode::TUNNEL_FAILED),
            $outcome,
        );
    }
}
