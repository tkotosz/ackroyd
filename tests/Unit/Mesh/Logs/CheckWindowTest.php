<?php

declare(strict_types=1);

namespace Ackroyd\Tests\Unit\Mesh\Logs;

use Ackroyd\Core\Since;
use Ackroyd\Mesh\Logs\BadMeshLogOptions;
use Ackroyd\Mesh\Logs\CheckWindow;
use Ackroyd\Mesh\Logs\LogsAsked;
use Ackroyd\Mesh\Logs\ShowMeshLogsInput;
use Ackroyd\Mesh\Logs\Window;
use DateTimeImmutable;
use DateTimeZone;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** The time asked for, in the pieces the API takes: 1 to 30 minutes each, ending a minute ago at the latest. */
final class CheckWindowTest extends TestCase
{
    /** @return iterable<string, array{string, string|null, list<array{string, string}>}> */
    public static function windows(): iterable
    {
        yield 'the last 30 minutes, to a minute ago' => ['30m', null, [['11:30:00', '11:59:00']]];
        yield 'exactly 30 minutes' => ['2026-12-17 10:00', '2026-12-17 10:30', [['10:00:00', '10:30:00']]];
        yield 'an hour: two pieces' => [
            '2026-12-17 10:00',
            '2026-12-17 11:00',
            [['10:00:00', '10:30:00'], ['10:30:00', '11:00:00']],
        ];
        yield 'a short last piece, started a minute before its end' => [
            '2026-12-17 10:00',
            '2026-12-17 10:30:20',
            [['10:00:00', '10:30:00'], ['10:29:20', '10:30:20']],
        ];
        yield 'an end later than a minute ago, brought back' => [
            '11:50',
            '2026-12-17 13:00',
            [['11:50:00', '11:59:00']],
        ];
        yield 'one minute' => ['2026-12-17 10:00', '2026-12-17 10:01', [['10:00:00', '10:01:00']]];
    }

    /** @param list<array{string, string}> $windows */
    #[DataProvider('windows')]
    public function testTheTimeIsSplitIntoPiecesTheApiTakes(string $since, ?string $until, array $windows): void
    {
        $since = str_contains($since, ':') && !str_contains($since, '-') ? "2026-12-17 $since" : $since;

        $asked = $this->check(new ShowMeshLogsInput($since, $until));

        self::assertInstanceOf(LogsAsked::class, $asked);
        self::assertSame(
            $windows,
            array_map(
                static fn (Window $window): array => [$window->from->format('H:i:s'), $window->to->format('H:i:s')],
                $asked->windows,
            ),
        );
    }

    /** @return iterable<string, array{ShowMeshLogsInput, string}> */
    public static function refused(): iterable
    {
        yield 'older than 30 days' => [new ShowMeshLogsInput('2026-11-17 11:59'), 'since'];
        yield 'shorter than a minute' => [new ShowMeshLogsInput('2026-12-17 10:00', '2026-12-17 10:00:59'), 'until'];
        yield 'within the last minute' => [new ShowMeshLogsInput('90s'), 'until'];
    }

    #[DataProvider('refused')]
    public function testATimeTheLogsDontReachIsRefused(ShowMeshLogsInput $input, string $option): void
    {
        $bad = $this->check($input);

        self::assertInstanceOf(BadMeshLogOptions::class, $bad);
        self::assertSame([$option], array_keys($bad->problems));
    }

    public function testThirtyDaysAgoIsReached(): void
    {
        self::assertInstanceOf(LogsAsked::class, $this->check(new ShowMeshLogsInput('30d', '2026-11-17 12:30')));
    }

    private function check(ShowMeshLogsInput $input): LogsAsked|BadMeshLogOptions
    {
        $now = new DateTimeImmutable('2026-12-17 12:00:00', new DateTimeZone('UTC'));

        return new CheckWindow(new Since($now))($input);
    }
}
