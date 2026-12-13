<?php

declare(strict_types=1);

namespace Ackroyd\Tests\EndToEnd;

use Ackroyd\Core\ExitCode;
use Ackroyd\Tests\Folders;
use PHPUnit\Framework\Assert;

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
            'cloud:tunnel:list' => 'read',
            'cloud:fastly:purge' => 'write',
            'self-update' => 'write',
        ];
        foreach ($kinds as $command => $kind) {
            Assert::assertMatchesRegularExpression("/ $command +.*\\[$kind\\]/", $ran->output);
        }
        Assert::assertStringNotContainsString('serve', $ran->output);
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
        Assert::assertStringContainsString("curl --socks5-hostname 127.0.0.1:$port", $opened->errors);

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

    public static function aFailureHasItsOwnExitCode(Tool $tool): void
    {
        $ran = $tool->run(['cloud:proxy:open', '-p', 'missing', '--no-ansi']);

        Assert::assertSame(ExitCode::CLOUD_FAILED, $ran->code);
        Assert::assertStringContainsString('Specified project not found: missing', $ran->errors);
        Assert::assertSame(ExitCode::NOT_PORTED, $tool->run(['cloud:fastly:vcl'])->code);
        Assert::assertSame(ExitCode::STATEMENT_REFUSED, $tool->run(['cloud:db:query', 'DROP TABLE x'])->code);
    }
}
