<?php

declare(strict_types=1);

namespace Ackroyd\Tests\Ports\Cli;

use Ackroyd\Cloud\Db\Query\QueryCommand;
use Ackroyd\Cloud\Db\Query\QueryInput;
use Ackroyd\Core\ExitCode;
use Ackroyd\Core\StandardInput;
use Ackroyd\Tests\Folders;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Turnout\Console\Outcome;
use Turnout\Console\Table;
use Turnout\Console\Tone;

/** cloud:db:query: its rules answered; a statement that passes them run on the (fake) environment. */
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

    public function testRowsAreReadFromTheReplicaInAReadOnlyTransaction(): void
    {
        self::assertEquals(
            Outcome::table(new Table(['entity_id', 'sku', 'entity_id (2)', 'price'], [
                [1, 'MADE-UP-1', 7, '9.50'],
                [2, 'MADE-UP-2', 8, null],
            ]))->with(Tone::Note, '2 rows read from database-slave (a replica), in a read-only transaction.'),
            $this->query(new QueryInput('SELECT * FROM t', project: 'abc', environment: 'staging')),
        );
    }

    public function testWithoutAReplicaThePrimaryIsRead(): void
    {
        $outcome = $this->query(new QueryInput('SELECT * FROM t', project: 'abc', environment: 'integration'));

        self::assertInstanceOf(Outcome::class, $outcome);
        self::assertSame(
            ['2 rows read from database, in a read-only transaction.'],
            $outcome->messages[0]->lines,
        );
    }

    public function testWithPrimaryThePrimaryIsReadThoughThereIsAReplica(): void
    {
        $outcome = $this->query(new QueryInput('SELECT * FROM t', environment: 'staging', primary: true));

        self::assertInstanceOf(Outcome::class, $outcome);
        self::assertSame(
            ['2 rows read from database, in a read-only transaction.'],
            $outcome->messages[0]->lines,
        );
    }

    public function testADashReadsTheStatementFromTheStandardInput(): void
    {
        $piped = new StandardInput('data://text/plain;base64,' . base64_encode("SELECT *\nFROM t;\n"));

        $sent = "SET STATEMENT max_statement_time=30 FOR\nSELECT *\nFROM t\nLIMIT 100";

        self::assertEquals(
            Outcome::table(new Table(['sql'], [[$sent]]))
                ->with(Tone::Note, '1 row read from database, in a read-only transaction.'),
            Run::command(
                QueryCommand::class,
                new QueryInput('-', environment: 'echo'),
                $this->home,
                [StandardInput::class => $piped],
            ),
        );
    }

    public function testNothingOnTheStandardInputIsRefused(): void
    {
        self::assertEquals(
            Outcome::failure('There is no statement: it is empty, or only comments.')
                ->exitingWith(ExitCode::STATEMENT_REFUSED),
            Run::command(
                QueryCommand::class,
                new QueryInput('-', environment: 'echo'),
                $this->home,
                [StandardInput::class => new StandardInput('data://text/plain,')],
            ),
        );
    }

    public function testNoRowsIsAnEmptyTable(): void
    {
        self::assertEquals(
            Outcome::table(new Table(['entity_id'], []))
                ->with(Tone::Note, '0 rows read from database-slave (a replica), in a read-only transaction.'),
            $this->query(new QueryInput('SELECT entity_id FROM t', project: 'abc', environment: 'empty')),
        );
    }

    public function testTheStatementIsSentWithItsLimits(): void
    {
        self::assertEquals(
            Outcome::table(new Table(['sql'], [["SET STATEMENT max_statement_time=9 FOR\nSELECT * FROM t\nLIMIT 5"]]))
                ->with(Tone::Note, '1 row read from database, in a read-only transaction.'),
            $this->query(new QueryInput('SELECT * FROM t;', environment: 'echo', rows: 5, seconds: 9)),
        );
    }

    public function testRowsAsManyAsTheLimitAddedMayHaveBeenCut(): void
    {
        $outcome = $this->query(new QueryInput('SELECT * FROM t', environment: 'staging', rows: 2));

        self::assertInstanceOf(Outcome::class, $outcome);
        self::assertSame(
            ['2 rows read from database-slave (a replica), in a read-only transaction. '
                . 'The statement had no LIMIT: LIMIT 2 was added, there may be more (--rows).'],
            $outcome->messages[0]->lines,
        );
    }

    public function testAStatementsOwnLimitIsNotCalledCut(): void
    {
        $outcome = $this->query(new QueryInput('SELECT * FROM t LIMIT 2', environment: 'staging', rows: 2));

        self::assertInstanceOf(Outcome::class, $outcome);
        self::assertSame(
            ['2 rows read from database-slave (a replica), in a read-only transaction.'],
            $outcome->messages[0]->lines,
        );
    }

    public function testAnEnvironmentWithoutADatabaseIsNotFound(): void
    {
        self::assertEquals(
            Outcome::failure(
                'The environment has no database relationship (database-slave or database); '
                . 'its relationships: opensearch, rabbitmq.',
            )->exitingWith(ExitCode::NOT_FOUND),
            $this->query(new QueryInput('SELECT 1', environment: 'nodb')),
        );
        self::assertEquals(
            Outcome::failure(
                'The environment has no database relationship (database); its relationships: opensearch, rabbitmq.',
            )->exitingWith(ExitCode::NOT_FOUND),
            $this->query(new QueryInput('SELECT 1', environment: 'nodb', primary: true)),
        );
    }

    public function testAWriteTheReadOnlyTransactionRefusesIsRefused(): void
    {
        self::assertEquals(
            Outcome::failure(
                'The database refused the statement: it writes, in a read-only transaction (database-slave).',
                'SQLSTATE[25006]: Read only sql transaction: 1792 Cannot execute statement in a READ ONLY transaction',
            )->exitingWith(ExitCode::STATEMENT_REFUSED),
            $this->query(new QueryInput('SELECT 1', environment: 'readonly')),
        );
    }

    public function testAStatementPastItsTimeSaysHowToGiveItMore(): void
    {
        self::assertEquals(
            Outcome::failure(
                'The statement ran longer than 7 seconds on database-slave and was stopped.',
                'Give it longer with --seconds, or make it lighter (a narrower WHERE, an index).',
            ),
            $this->query(new QueryInput('SELECT 1', environment: 'slow', seconds: 7)),
        );
    }

    public function testAFailedStatementSaysWhatTheDatabaseSaid(): void
    {
        self::assertEquals(
            Outcome::failure(
                'The statement failed on database-slave.',
                "SQLSTATE[42000]: Syntax error or access violation: 1064 You have an error in your SQL syntax "
                . "near 'FORM t' at line 1",
            ),
            $this->query(new QueryInput('SELECT * FORM t', environment: 'syntax')),
        );
    }

    public function testAnAnswerThatIsNotTheScriptsIsAFailure(): void
    {
        self::assertEquals(
            Outcome::failure(
                'The statement failed on the environment.',
                "The node's answer is not the query script's: {not json",
            ),
            $this->query(new QueryInput('SELECT 1', environment: 'garbled')),
        );
    }

    public function testAFailedSshIsMagentoCloudsFailure(): void
    {
        $outcome = $this->query(new QueryInput('SELECT 1', environment: 'nophp'));

        self::assertInstanceOf(Outcome::class, $outcome);
        self::assertSame(ExitCode::CLOUD_FAILED, $outcome->code);
        self::assertStringContainsString('sh: 1: php: not found', implode("\n", $outcome->messages[0]->lines));
    }

    private function query(QueryInput $input): mixed
    {
        return Run::command(QueryCommand::class, $input, $this->home);
    }
}
