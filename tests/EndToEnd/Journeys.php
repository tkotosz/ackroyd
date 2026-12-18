<?php

declare(strict_types=1);

namespace Ackroyd\Tests\EndToEnd;

use Ackroyd\Core\ExitCode;
use Ackroyd\Tests\Folders;
use PHPUnit\Framework\Assert;
use Turnout\Console\Outcome;

use function Safe\json_decode;

/** What every way of running Ackroyd must do, checked on the binary and on the phar alike. */
final class Journeys
{
    public static function listShowsEveryCommandWithItsKind(Tool $tool): void
    {
        $ran = $tool->run(['list', '--no-ansi']);

        Assert::assertSame(0, $ran->code, $ran->errors);
        $kinds = [
            'cloud:proxy:open' => 'tunnel',
            'cloud:proxy:run' => 'exec',
            'cloud:tunnel:list' => 'read',
            'cloud:fastly:purge' => 'write',
            'self-update' => 'write',
        ];
        foreach ($kinds as $command => $kind) {
            Assert::assertMatchesRegularExpression("/ $command +.*\\[$kind\\]/", $ran->output);
        }
        Assert::assertStringNotContainsString('serve', $ran->output);
        Assert::assertDoesNotMatchRegularExpression('/^ +map +/m', $ran->output);
    }

    public static function theGuideAppearsOnlyInGeneralTextHelpAndLists(Tool $tool): void
    {
        $url = 'https://ackroyd.readthedocs.io/';
        foreach ([[], ['list'], ['help'], ['--help']] as $arguments) {
            $guide = $tool->run($arguments);
            Assert::assertSame(0, $guide->code, $guide->errors);
            Assert::assertStringContainsString('<command> --help', $guide->output);
            Assert::assertStringContainsString('<command> --pipeline', $guide->output);
            Assert::assertStringContainsString('<command> --steps', $guide->output);
            Assert::assertStringContainsString($url, $guide->output);
        }
        foreach ([['list', '--raw'], ['list', '--format=json'], ['help', '--format=json']] as $arguments) {
            $plain = $tool->run($arguments);
            Assert::assertSame(0, $plain->code, $plain->errors);
            Assert::assertStringNotContainsString($url, $plain->output);
            Assert::assertStringNotContainsString('<command> --pipeline', $plain->output);
        }
    }

    public static function aCommandCanBeInspectedWithoutRunningIt(Tool $tool): void
    {
        $shown = $tool->run(['cloud:db:query', '--pipeline']);

        Assert::assertSame(0, $shown->code, $shown->errors);
        Assert::assertSame('', $shown->errors);
        Assert::assertStringStartsWith("cloud:db:query  QueryCommand\n  ReadStatement", $shown->output);
        Assert::assertStringContainsString('› CheckOnlyReads', $shown->output);
        Assert::assertStringContainsString('NoDatabase→ReportNoDatabase', $shown->output);
        Assert::assertSame([], Folders::names($tool->folder));
        Assert::assertSame([], Folders::names($tool->home));
    }

    public static function aKindNotAllowedIsRefused(Tool $tool): void
    {
        $ran = $tool->run(['cloud:proxy:open', '--no-ansi'], ['ACKROYD_ALLOW' => 'read']);

        Assert::assertSame(ExitCode::REFUSED, $ran->code);
        Assert::assertStringContainsString(
            'cloud:proxy:open is a tunnel command, and ACKROYD_ALLOW allows only read',
            $ran->errors,
        );
        Assert::assertSame([], Folders::names($tool->folder));
    }

    public static function aProxyIsOpenedListedAndClosed(Tool $tool): void
    {
        $opened = $tool->run(['cloud:proxy:open', '-p', 'abc', '-e', 'main', '--format', 'json']);
        Assert::assertSame(0, $opened->code, $opened->errors);
        $rows = json_decode($opened->output, true);
        Assert::assertIsArray($rows);
        Assert::assertIsArray($rows[0]);
        Assert::assertSame(['proxy', 'abc', 'main'], [$rows[0]['kind'], $rows[0]['project'], $rows[0]['environment']]);
        Assert::assertIsString($rows[0]['id']);
        Assert::assertIsInt($rows[0]['port']);
        $id = $rows[0]['id'];
        $port = $rows[0]['port'];
        Assert::assertStringContainsString("export ALL_PROXY=socks5h://127.0.0.1:$port", $opened->errors);

        $listed = $tool->run(['cloud:tunnel:list', '--format', 'csv']);
        Assert::assertSame(0, $listed->code, $listed->errors);
        Assert::assertSame(
            "id,kind,project,environment,instance,port,alive,opened\n$id,proxy,abc,main,,$port,true,",
            substr($listed->output, 0, (int) strrpos($listed->output, ',') + 1),
        );

        $closed = $tool->run(['cloud:tunnel:close', '--all', '--no-ansi']);
        Assert::assertSame(0, $closed->code, $closed->errors);
        Assert::assertStringContainsString("Closed $id (proxy on port $port).", $closed->output);
        Assert::assertSame('[]', trim($tool->run(['cloud:tunnel:list', '--format', 'json'])->output));
        Assert::assertSame([], Folders::names($tool->folder), 'nothing written where it ran');
    }

    /**
     * A command run through a proxy: it sees the proxy in ALL_PROXY, its output and exit code are
     * its own, the proxy is gone after; an `exec` command left out of ACKROYD_ALLOW is refused.
     */
    public static function aCommandRunsThroughAProxy(Tool $tool): void
    {
        $child = ['php', '-r', 'echo getenv("ALL_PROXY"), " ", getenv("NO_PROXY"); exit(3);'];

        $ran = $tool->run(['cloud:proxy:run', '-p', 'abc', '-e', 'main', '--no-ansi', '--', ...$child]);

        Assert::assertSame(3, $ran->code, $ran->errors);
        Assert::assertMatchesRegularExpression('#^socks5h://127\.0\.0\.1:\d+ localhost,127\.0\.0\.1$#', $ran->output);
        Assert::assertStringContainsString('The proxy is closed.', $ran->errors);
        Assert::assertSame('[]', trim($tool->run(['cloud:tunnel:list', '--format', 'json'])->output));

        $refused = $tool->run(['cloud:proxy:run', '--no-ansi', '--', 'true'], ['ACKROYD_ALLOW' => 'read,tunnel']);
        Assert::assertSame(ExitCode::REFUSED, $refused->code);
        Assert::assertStringContainsString('cloud:proxy:run is an exec command', $refused->errors);
    }

    public static function aFailureHasItsOwnExitCode(Tool $tool): void
    {
        $ran = $tool->run(['cloud:proxy:open', '-p', 'missing', '--no-ansi']);

        Assert::assertSame(ExitCode::CLOUD_FAILED, $ran->code);
        Assert::assertStringContainsString('Specified project not found: missing', $ran->errors);
        Assert::assertSame(Outcome::INVALID, $tool->run(['appbuilder:logs', '--grep', 'shop('])->code);
        Assert::assertSame(ExitCode::STATEMENT_REFUSED, $tool->run(['cloud:db:query', 'DROP TABLE x'])->code);
    }

    /** A statement piped in, as `cloud:db:query -` reads it: sent to the node as it was written. */
    public static function aStatementIsReadFromTheStandardInput(Tool $tool): void
    {
        $ran = $tool->piped(
            "SELECT 'it''s'\nFROM t;\n",
            ['cloud:db:query', '-', '-e', 'echo', '--rows', '3', '--format', 'json'],
        );

        Assert::assertSame(0, $ran->code, $ran->errors);
        Assert::assertSame(
            [['sql' => "SET STATEMENT max_statement_time=30 FOR\nSELECT 'it''s'\nFROM t\nLIMIT 3"]],
            json_decode($ran->output, true),
        );
    }

    /**
     * Without a terminal (an agent, a script) or with `-n`, a production environment is refused:
     * nobody can confirm it; `--allow-production` is the one way on.
     */
    public static function productionWithoutATerminalNeedsAllowProduction(Tool $tool): void
    {
        foreach ([[], ['-n']] as $more) {
            $ran = $tool->run(['cloud:proxy:open', '-p', 'abc', '-e', 'production', '--no-ansi', ...$more]);

            Assert::assertSame(ExitCode::REFUSED, $ran->code, $ran->output . $ran->errors);
            Assert::assertStringContainsString('or add --allow-production', $ran->errors);
        }
        Assert::assertSame([], is_dir("$tool->home/tunnels") ? Folders::names("$tool->home/tunnels") : []);

        $ran = $tool->run(
            ['cloud:proxy:open', '-p', 'abc', '-e', 'production', '--allow-production', '--format', 'json'],
        );

        Assert::assertSame(0, $ran->code, $ran->errors);
        $opened = json_decode($ran->output, true);
        Assert::assertIsArray($opened);
        Assert::assertIsArray($opened[0]);
        Assert::assertSame('production', $opened[0]['environment']);
        Assert::assertSame(0, $tool->run(['cloud:tunnel:close', '--all'])->code);
    }
}
