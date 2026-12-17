<?php

declare(strict_types=1);

namespace Ackroyd\Tests\Unit\Mesh\Logs;

use Ackroyd\Core\Mesh\MeshRequest;
use Ackroyd\Mesh\Logs\Summary;
use PHPUnit\Framework\TestCase;

final class SummaryTest extends TestCase
{
    public function testEachReasonForFailureCountsOnItsOwnAndRepeatedRaysCountOnce(): void
    {
        $summary = new Summary();
        $rows = [
            new MeshRequest('bad', 1, '', '', 400, 'ok', '', '['),
            new MeshRequest('exception', 2, '', '', 200, 'ok', '', exceptions: "['bad']"),
            new MeshRequest('outcome', 3, '', '', null, 'timeout', ''),
            new MeshRequest('empty', 4, '', '', null, '', '', exceptions: "[' ']"),
            new MeshRequest('ok', 5, '', '', 200, 'ok', '', exceptions: "[' ']"),
            new MeshRequest('timeout', 6, '', '', 200, 'ok', '', <<<'LOG'
            [{'Message':['HTTP Details','[{"response":{"status":null}}]']}]
            LOG),
        ];
        foreach ($rows as $row) {
            $summary->add($row);
        }
        $summary->nextWindow();
        $summary->add($rows[0]);
        self::assertSame(7, $summary->rows);
        self::assertSame(6, $summary->requests);
        self::assertSame([400 => 1, 200 => 3, '?' => 2], $summary->statuses);
        self::assertSame(1, $summary->unreadable);
        self::assertSame(['bad', 'exception', 'outcome', 'timeout'], array_column($summary->failed, 'rayId'));
    }
}
