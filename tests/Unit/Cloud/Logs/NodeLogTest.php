<?php

declare(strict_types=1);

namespace Ackroyd\Tests\Unit\Cloud\Logs;

use Ackroyd\Cloud\Logs\LogEntry;
use Ackroyd\Cloud\Logs\NodeLog;
use PHPUnit\Framework\TestCase;

/** What a node's script printed, read back into entries. */
final class NodeLogTest extends TestCase
{
    public function testEntriesAreReadWithTheirLinesTheEmptyOnesEndingThemDropped(): void
    {
        $printed = "noise before any entry\n\0352\n\036T1\tfirst\twith a tab\nsecond\n\n\n\036\tno time\n";

        self::assertEquals(
            new NodeLog('3', [
                new LogEntry('3', 'T1', ["first\twith a tab", 'second']),
                new LogEntry('3', '', ['no time']),
            ], 2),
            NodeLog::read('3', $printed),
        );
    }

    public function testAnEntryWithoutATabIsAnEntryWithoutALine(): void
    {
        self::assertEquals(new LogEntry('1', 'T1', ['']), NodeLog::read('1', "\0351\n\036T1")->entries[0]);
    }

    public function testAFileTheNodeLacksIsSaid(): void
    {
        $log = NodeLog::read('2', "\034/app/var/log/nope.log\n");

        self::assertSame('/app/var/log/nope.log', $log->missing);
        self::assertSame([], $log->entries);
    }

    public function testNothingPrintedIsNothingMatched(): void
    {
        $log = NodeLog::read('1', '');

        self::assertSame(0, $log->matched);
        self::assertSame([], $log->entries);
        self::assertNull($log->missing);
    }
}
