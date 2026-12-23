<?php

declare(strict_types=1);

namespace Ackroyd\Tests\Unit\Cloud\Logs;

use Ackroyd\Cloud\Logs\LogEntry;
use Ackroyd\Cloud\Logs\NodeLog;
use PHPUnit\Framework\TestCase;

/** What a node's script printed, read back into each log's entries. */
final class NodeLogTest extends TestCase
{
    public function testEntriesAreReadWithTheirLinesTheEmptyOnesEndingThemDropped(): void
    {
        $printed = "noise before any entry\n\0352\n\036T1\tfirst\twith a tab\nsecond\n\n\n\036\tno time\n";

        self::assertEquals(
            new NodeLog('3', 'system', [
                new LogEntry('3', 'system', 'T1', ["first\twith a tab", 'second']),
                new LogEntry('3', 'system', '', ['no time']),
            ], 2),
            NodeLog::read('3', 'system', $printed),
        );
    }

    public function testAnEntryWithoutATabIsAnEntryWithoutALine(): void
    {
        self::assertEquals(
            new LogEntry('1', 'system', 'T1', ['']),
            NodeLog::read('1', 'system', "\0351\n\036T1")->entries[0],
        );
    }

    public function testAFileTheNodeLacksIsSaid(): void
    {
        $log = NodeLog::read('2', 'nope', "\034/app/var/log/nope.log\n");

        self::assertSame('/app/var/log/nope.log', $log->missing);
        self::assertSame([], $log->entries);
    }

    public function testNothingPrintedIsNothingMatched(): void
    {
        $log = NodeLog::read('1', 'system', '');

        self::assertSame(0, $log->matched);
        self::assertSame([], $log->entries);
        self::assertSame([], $log->periods);
        self::assertNull($log->missing);
        self::assertFalse($log->badGrep);
    }

    public function testEachLogsPartIsReadOnItsOwn(): void
    {
        $printed = "\031exception\n\034/app/var/log/exception.log\n\031system\n\0351\n\036T1\tone\n\031cron\n"
            . "\0353\n\0302026-12-14\t1\n\0302026-12-15\t2\n";

        self::assertEquals(
            [
                new NodeLog('2', 'exception', missing: '/app/var/log/exception.log'),
                new NodeLog('2', 'system', [new LogEntry('2', 'system', 'T1', ['one'])], 1),
                new NodeLog('2', 'cron', matched: 3, periods: ['2026-12-14' => 1, '2026-12-15' => 2]),
            ],
            NodeLog::readAll('2', $printed),
        );
        self::assertSame([], NodeLog::readAll('2', ''));
    }

    public function testEachPeriodsCountIsANumberNoneWhenItLacksOne(): void
    {
        self::assertSame(
            ['2026-12-15T09' => 2, '2026-12-15T10' => 0],
            NodeLog::read('1', 'cron', "\0352\n\0302026-12-15T09\t2\n\0302026-12-15T10\n")->periods,
        );
    }

    public function testAGrepTheNodeCannotCompileIsAllItSays(): void
    {
        self::assertEquals([new NodeLog('1', '', badGrep: true)], NodeLog::readAll('1', "\032\n"));
    }
}
