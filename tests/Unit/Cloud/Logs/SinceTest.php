<?php

declare(strict_types=1);

namespace Ackroyd\Tests\Unit\Cloud\Logs;

use Ackroyd\Cloud\Logs\Since;
use DateTimeImmutable;
use DateTimeZone;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** `--since`: a time, or how long ago, as the logs' UTC time; anything else is none. */
final class SinceTest extends TestCase
{
    /** @return iterable<string, array{string, string|null}> */
    public static function times(): iterable
    {
        yield 'seconds ago' => ['45s', '2026-12-15T11:59:15'];
        yield 'minutes ago' => ['90m', '2026-12-15T10:30:00'];
        yield 'hours ago' => ['2h', '2026-12-15T10:00:00'];
        yield 'days ago' => ['1d', '2026-12-14T12:00:00'];
        yield 'a time' => ['2026-12-14 08:00', '2026-12-14T08:00:00'];
        yield 'a time with seconds' => ['2026-12-14 08:00:30', '2026-12-14T08:00:30'];
        yield 'a time with a T' => ['2026-12-14T08:00', '2026-12-14T08:00:00'];
        yield 'a time with a T and seconds' => ['2026-12-14T08:00:30', '2026-12-14T08:00:30'];
        yield 'a day' => ['2026-12-14', '2026-12-14T00:00:00'];
        yield 'words' => ['yesterday', null];
        yield 'a unit alone' => ['h', null];
        yield 'an unknown unit' => ['2w', null];
        yield 'a day that does not exist' => ['2026-02-30', null];
        yield 'a time that does not exist' => ['2026-12-14 25:00', null];
        yield 'a null byte' => ["2026-12-14\0", null];
    }

    #[DataProvider('times')]
    public function testItIsTheLogsTime(string $since, ?string $time): void
    {
        $now = new DateTimeImmutable('2026-12-15 13:00:00', new DateTimeZone('Europe/Budapest'));

        self::assertSame($time, new Since($now)->parse($since));
    }
}
