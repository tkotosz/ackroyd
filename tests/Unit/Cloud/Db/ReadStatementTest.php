<?php

declare(strict_types=1);

namespace Ackroyd\Tests\Unit\Cloud\Db;

use Ackroyd\Cloud\Db\Query\BadLimit;
use Ackroyd\Cloud\Db\Query\Query;
use Ackroyd\Cloud\Db\Query\QueryInput;
use Ackroyd\Cloud\Db\Query\ReadStatement;
use Ackroyd\Core\Sql\Statements;
use PHPUnit\Framework\TestCase;

/** The limits a query is read with: its defaults, and the smallest allowed. */
final class ReadStatementTest extends TestCase
{
    public function testTheDefaultsAreAHundredRowsAndThirtySeconds(): void
    {
        $query = new ReadStatement(new Statements())(new QueryInput('SELECT 1'));

        self::assertInstanceOf(Query::class, $query);
        self::assertSame([100, 30], [$query->rows, $query->seconds]);
    }

    public function testOneIsTheSmallestLimit(): void
    {
        $query = new ReadStatement(new Statements())(new QueryInput('SELECT 1', rows: 1, seconds: 1));

        self::assertInstanceOf(Query::class, $query);
        self::assertSame([1, 1], [$query->rows, $query->seconds]);
        self::assertEquals(
            new BadLimit('rows'),
            new ReadStatement(new Statements())(new QueryInput('SELECT 1', rows: 0)),
        );
        self::assertEquals(
            new BadLimit('seconds'),
            new ReadStatement(new Statements())(new QueryInput('SELECT 1', seconds: 0)),
        );
    }
}
