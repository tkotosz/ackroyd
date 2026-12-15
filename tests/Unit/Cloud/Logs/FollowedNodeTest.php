<?php

declare(strict_types=1);

namespace Ackroyd\Tests\Unit\Cloud\Logs;

use Ackroyd\Cloud\Logs\FollowedNode;
use PHPUnit\Framework\TestCase;

/** A followed node's output, arriving in pieces, read into whole entries. */
final class FollowedNodeTest extends TestCase
{
    public function testAnEntryIsWholeOnceTheNextBeginsOrATickComes(): void
    {
        $node = new FollowedNode('2');

        self::assertSame([], $node->take("\036T1\tfirst"));
        self::assertSame([], $node->take(" line\nsecond line\n"));
        self::assertSame([['first line', 'second line']], $node->take("\036T2\tthird\n"));
        self::assertSame([['third']], $node->take("\037\n"));
        self::assertSame([], $node->take("\037\n"));
    }

    public function testTheEmptyLinesEndingAnEntryAreDropped(): void
    {
        $node = new FollowedNode('1');

        self::assertSame([['one', 'two']], $node->take("\036T1\tone\ntwo\n\n\n\037\n"));
        self::assertSame([['']], $node->take("\036T2\t\n\n\037\n"));
    }

    public function testLinesBeforeAnyEntryAreNotOneAndAMissingFileIsKept(): void
    {
        $node = new FollowedNode('3');

        self::assertSame([], $node->take("noise\n\034/app/var/log/nope.log\n"));
        self::assertSame('/app/var/log/nope.log', $node->missing);
    }
}
