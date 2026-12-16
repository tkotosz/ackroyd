<?php

declare(strict_types=1);

namespace Ackroyd\Tests\Unit\Cloud\Db;

use Ackroyd\Cloud\Db\Query\BadLimit;
use Ackroyd\Cloud\Db\Query\Query;
use Ackroyd\Cloud\Db\Query\QueryInput;
use Ackroyd\Cloud\Db\Query\ReadStatement;
use Ackroyd\Core\Sql\Error\EmptyStatement;
use Ackroyd\Core\Sql\Statements;
use Ackroyd\Core\StandardInput;
use PHPUnit\Framework\TestCase;

/** The limits a query is read with: its defaults, and the smallest allowed; where its statement is read. */
final class ReadStatementTest extends TestCase
{
    public function testTheDefaultsAreAHundredRowsAndThirtySeconds(): void
    {
        $query = self::read(new QueryInput('SELECT 1'));

        self::assertInstanceOf(Query::class, $query);
        self::assertSame([100, 30], [$query->rows, $query->seconds]);
    }

    public function testOneIsTheSmallestLimit(): void
    {
        $query = self::read(new QueryInput('SELECT 1', rows: 1, seconds: 1));

        self::assertInstanceOf(Query::class, $query);
        self::assertSame([1, 1], [$query->rows, $query->seconds]);
        self::assertEquals(
            new BadLimit('rows'),
            self::read(new QueryInput('SELECT 1', rows: 0)),
        );
        self::assertEquals(
            new BadLimit('seconds'),
            self::read(new QueryInput('SELECT 1', seconds: 0)),
        );
    }

    public function testADashReadsTheStatementFromTheStandardInput(): void
    {
        $query = self::read(new QueryInput('-'), "SELECT 'a;b'\nFROM t;\n");

        self::assertInstanceOf(Query::class, $query);
        self::assertSame("SELECT 'a;b'\nFROM t", $query->statement->text);
    }

    public function testAStatementGivenIsNotReadFromTheStandardInput(): void
    {
        $query = self::read(new QueryInput('SELECT 1'), 'SELECT 2');

        self::assertInstanceOf(Query::class, $query);
        self::assertSame('SELECT 1', $query->statement->text);
    }

    public function testNothingOnTheStandardInputIsNoStatement(): void
    {
        self::assertInstanceOf(EmptyStatement::class, self::read(new QueryInput('-'), ''));
    }

    private static function read(QueryInput $input, string $standardInput = ''): mixed
    {
        $piped = new StandardInput('data://text/plain;base64,' . base64_encode($standardInput));

        return new ReadStatement(new Statements(), $piped)($input);
    }
}
