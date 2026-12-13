<?php

declare(strict_types=1);

namespace Ackroyd\Tests\Ports\Cli;

use Ackroyd\Cloud\Proxy\OpenProxyCommand;
use Ackroyd\Cloud\Proxy\OpenProxyInput;
use Ackroyd\Core\ExitCode;
use Ackroyd\Core\Home;
use Ackroyd\Core\MagentoCloud;
use Ackroyd\Core\Tunnels;
use Ackroyd\Tests\Folders;
use PHPUnit\Framework\TestCase;
use Turnout\Console\Outcome;
use Turnout\Console\Table;
use Turnout\Console\Tone;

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

    public function testTheProxyOpenedIsSaid(): void
    {
        $outcome = Run::command(OpenProxyCommand::class, new OpenProxyInput('abc', 'main', '1'), $this->home);

        self::assertInstanceOf(Outcome::class, $outcome);
        self::assertSame(0, $outcome->code);
        self::assertInstanceOf(Table::class, $outcome->table);
        [$row] = $outcome->table->keyed();
        self::assertSame(['id', 'kind', 'project', 'environment', 'port'], array_keys($row));
        self::assertSame(['proxy', 'abc', 'main'], [$row['kind'], $row['project'], $row['environment']]);
        $port = $row['port'];
        $id = $row['id'];
        self::assertEquals(
            Outcome::table($outcome->table)->with(
                Tone::Note,
                "A SOCKS proxy on 127.0.0.1:$port, through "
                . '1.abcdefghijk12-main-xyz1234--mymagento@ssh.example.magento.cloud.',
                "curl --socks5-hostname 127.0.0.1:$port https://example.com/",
                "Close it with: ackroyd cloud:tunnel:close $id",
            ),
            $outcome,
        );
        self::assertFileExists("$this->home/tunnels/$id.json");
    }

    public function testMagentoCloudFailingIsSaid(): void
    {
        $outcome = Run::command(OpenProxyCommand::class, new OpenProxyInput('missing', 'main'), $this->home);

        self::assertEquals(
            Outcome::failure(
                'magento-cloud ssh --pipe failed (exit code 1).',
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
