<?php

declare(strict_types=1);

namespace Ackroyd\Tests\Ports\Cli;

use Ackroyd\Cloud\Db\Query\QueryCommand;
use Ackroyd\Cloud\Db\Query\QueryInput;
use Ackroyd\Core\ExitCode;
use Ackroyd\Tests\Folders;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Turnout\Console\Outcome;

/** cloud:db:query: its rules answered; a statement that passes them reaches the steps not ported yet. */
final class QueryCommandTest extends TestCase
{
    private string $home;

    protected function setUp(): void
    {
        $this->home = Folders::make('home');
    }

    protected function tearDown(): void
    {
        Folders::remove($this->home);
    }

    /** @return iterable<string, array{string, string}> */
    public static function refused(): iterable
    {
        yield 'empty' => ['  ', 'There is no statement: it is empty, or only comments.'];
        yield 'two' => ['SELECT 1; SELECT 2', 'There are 2 statements: one is run at a time.'];
        yield 'unfinished' => ["SELECT 'a", 'The statement has a string that is never closed.'];
        yield 'executable comment' => [
            'SELECT /*! 1 */',
            'The statement has a /*! … */ comment, which MariaDB runs: not allowed.',
        ];
        yield 'a write' => [
            'DELETE FROM t',
            'DELETE is not a statement that only reads: SELECT, SHOW, DESCRIBE, EXPLAIN or WITH … SELECT.',
        ];
        yield 'a lock' => [
            'SELECT * FROM t FOR UPDATE',
            'FOR UPDATE is not allowed in a read: it writes a file, takes a lock or holds the server.',
        ];
    }

    #[DataProvider('refused')]
    public function testARefusedStatementSaysWhy(string $statement, string $why): void
    {
        self::assertEquals(
            Outcome::failure($why)->exitingWith(ExitCode::STATEMENT_REFUSED),
            Run::command(QueryCommand::class, new QueryInput($statement), $this->home),
        );
    }

    public function testRowsBelowOneIsAUsageError(): void
    {
        self::assertEquals(
            Outcome::invalid(['rows' => 'at least 1']),
            Run::command(QueryCommand::class, new QueryInput('SELECT 1', rows: 0), $this->home),
        );
    }

    public function testSecondsBelowOneIsAUsageError(): void
    {
        self::assertEquals(
            Outcome::invalid(['seconds' => 'at least 1']),
            Run::command(QueryCommand::class, new QueryInput('SELECT 1', seconds: 0), $this->home),
        );
    }

    public function testAStatementThatReadsReachesTheStepsNotPortedYet(): void
    {
        self::assertEquals(
            NotPortedOutcome::of('FindReadOnlyUser'),
            Run::command(QueryCommand::class, new QueryInput('SELECT * FROM t', rows: 5, seconds: 9), $this->home),
        );
    }
}
