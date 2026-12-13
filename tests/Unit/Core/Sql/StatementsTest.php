<?php

declare(strict_types=1);

namespace Ackroyd\Tests\Unit\Core\Sql;

use Ackroyd\Core\Sql\Error\ClauseNotAllowed;
use Ackroyd\Core\Sql\Error\EmptyStatement;
use Ackroyd\Core\Sql\Error\ExecutableComment;
use Ackroyd\Core\Sql\Error\KindNotAllowed;
use Ackroyd\Core\Sql\Error\MoreThanOneStatement;
use Ackroyd\Core\Sql\Error\UnfinishedStatement;
use Ackroyd\Core\Sql\Statement;
use Ackroyd\Core\Sql\Statements;
use Ackroyd\Core\Sql\TokenKind;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** The rules of `cloud:db:query`, layer 3, and the limits of layer 4. */
final class StatementsTest extends TestCase
{
    /** @return iterable<string, array{string, string}> */
    public static function oneStatement(): iterable
    {
        yield 'plain' => ['SELECT 1', 'SELECT 1'];
        yield 'a closing semicolon' => ['SELECT 1;', 'SELECT 1'];
        yield 'spaces and a semicolon' => ["  SELECT 1 ;  \n", 'SELECT 1'];
        yield 'a semicolon in a string' => ["SELECT 'a;b'", "SELECT 'a;b'"];
        yield 'a semicolon in double quotes' => ['SELECT "a;b"', 'SELECT "a;b"'];
        yield 'a semicolon in a quoted name' => ['SELECT `a;b` FROM t', 'SELECT `a;b` FROM t'];
        yield 'a semicolon in a dash comment' => ["SELECT 1 -- a; b\n", 'SELECT 1'];
        yield 'a semicolon in a hash comment' => ["SELECT 1 # a; b\n", 'SELECT 1'];
        yield 'a semicolon in a block comment' => ['SELECT /* a; b */ 1', 'SELECT /* a; b */ 1'];
        yield 'an escaped quote' => ["SELECT 'it\\'s; fine'", "SELECT 'it\\'s; fine'"];
        yield 'a doubled quote' => ["SELECT 'it''s; fine'", "SELECT 'it''s; fine'"];
        yield 'a doubled backtick' => ['SELECT `a``;b` FROM t', 'SELECT `a``;b` FROM t'];
        yield 'a comment first' => ["-- why\nSELECT 1", 'SELECT 1'];
        yield 'an optimizer hint' => ['SELECT /*+ MAX_EXECUTION_TIME(1) */ 1', 'SELECT /*+ MAX_EXECUTION_TIME(1) */ 1'];
        yield 'a dash comment at the very end' => ['SELECT 1 --', 'SELECT 1'];
        yield 'an empty statement first' => ['; SELECT 1', 'SELECT 1'];
    }

    #[DataProvider('oneStatement')]
    public function testOneStatementIsRead(string $sql, string $text): void
    {
        $statement = new Statements()->one($sql);

        self::assertInstanceOf(Statement::class, $statement);
        self::assertSame($text, $statement->text);
    }

    /** @return iterable<string, array{string, list<string>}> */
    public static function pieces(): iterable
    {
        yield 'after a comment' => ['SELECT /* c */ 1', ['SELECT', '1']];
        yield 'an empty comment' => ['SELECT /**/ 1', ['SELECT', '1']];
        yield 'a comment starting with a slash' => ['SELECT /*/ x */ 1', ['SELECT', '1']];
        yield 'a comment right after a star' => ['SELECT 4*/*c*/2', ['SELECT', '4', '*', '2']];
        yield 'a star after a name' => ['SELECT a*2', ['SELECT', 'a', '*', '2']];
        yield 'an empty string' => ["SELECT '' FROM t", ['SELECT', "''", 'FROM', 't']];
        yield 'a doubled quote' => ["SELECT 'it''s', 1", ['SELECT', "'it''s'", ',', '1']];
        yield 'a doubled quote at the start' => ["SELECT '''a'", ['SELECT', "'''a'"]];
        yield 'an @ alone' => ['SELECT @, 1', ['SELECT', '@', ',', '1']];
        yield 'a continuation byte 0x80' => ['SELECT Ā FROM t', ['SELECT', 'Ā', 'FROM', 't']];
        yield 'a comment to the end of a line' => ["SELECT 1 # c\n, 2", ['SELECT', '1', ',', '2']];
    }

    /** @param list<string> $texts */
    #[DataProvider('pieces')]
    public function testThePiecesAreReadPastCommentsAndQuotes(string $sql, array $texts): void
    {
        $statement = new Statements()->one($sql);

        self::assertInstanceOf(Statement::class, $statement);
        self::assertSame($texts, array_map(static fn ($t): string => $t->text, $statement->tokens));
    }

    public function testTheKindIsUpperCaseAndTheTopLevelAList(): void
    {
        $statement = new Statements()->one('select (a) b');

        self::assertInstanceOf(Statement::class, $statement);
        self::assertSame('SELECT', $statement->kind());
        self::assertSame(
            ['select', '(', ')', 'b'],
            array_map(static fn ($t): string => $t->text, $statement->topLevel()),
        );
        self::assertSame([0, 1, 2, 3], array_keys($statement->topLevel()));
    }

    public function testTwoDashesWithoutASpaceAreNotAComment(): void
    {
        $statement = new Statements()->one('SELECT 1--1');

        self::assertInstanceOf(Statement::class, $statement);
        self::assertSame(
            ['SELECT', '1', '-', '-', '1'],
            array_map(static fn ($t): string => $t->text, $statement->tokens),
        );
    }

    public function testThePiecesAreTold(): void
    {
        $statement = new Statements()->one(
            "SELECT `a`, 'b', 1.5, @x, @@version, sales_order.\$id, é FROM t WHERE (c = 2)",
        );

        self::assertInstanceOf(Statement::class, $statement);
        self::assertSame(
            [
                [TokenKind::Word, 'SELECT', 0], [TokenKind::QuotedName, '`a`', 0], [TokenKind::Symbol, ',', 0],
                [TokenKind::Text, "'b'", 0], [TokenKind::Symbol, ',', 0], [TokenKind::Number, '1.5', 0],
                [TokenKind::Symbol, ',', 0], [TokenKind::Variable, '@x', 0], [TokenKind::Symbol, ',', 0],
                [TokenKind::Variable, '@@version', 0], [TokenKind::Symbol, ',', 0], [TokenKind::Word, 'sales_order', 0],
                [TokenKind::Symbol, '.', 0], [TokenKind::Word, '$id', 0], [TokenKind::Symbol, ',', 0],
                [TokenKind::Word, 'é', 0], [TokenKind::Word, 'FROM', 0], [TokenKind::Word, 't', 0],
                [TokenKind::Word, 'WHERE', 0], [TokenKind::Symbol, '(', 0], [TokenKind::Word, 'c', 1],
                [TokenKind::Symbol, '=', 1], [TokenKind::Number, '2', 1], [TokenKind::Symbol, ')', 0],
            ],
            array_map(static fn ($t): array => [$t->kind, $t->text, $t->depth], $statement->tokens),
        );
        self::assertSame('SELECT', $statement->kind());
        self::assertCount(21, $statement->topLevel());
    }

    /** @return iterable<string, array{string, object}> */
    public static function notOneStatement(): iterable
    {
        yield 'empty' => ['', new EmptyStatement()];
        yield 'spaces' => ["  \n ", new EmptyStatement()];
        yield 'only a comment' => ['-- nothing', new EmptyStatement()];
        yield 'only semicolons' => [';;', new EmptyStatement()];
        yield 'two' => ['SELECT 1; SELECT 2', new MoreThanOneStatement(2)];
        yield 'three' => ['SELECT 1; SELECT 2; DROP TABLE x;', new MoreThanOneStatement(3)];
        yield 'one hidden after a comment' => ["SELECT 1 /* x */; DELETE FROM t", new MoreThanOneStatement(2)];
        yield 'a string not closed' => ["SELECT 'a", new UnfinishedStatement('a string')];
        yield 'a string closed by an escaped quote only' => ["SELECT 'a\\'", new UnfinishedStatement('a string')];
        yield 'a quoted name not closed' => ['SELECT `a', new UnfinishedStatement('a quoted name')];
        yield 'a comment not closed' => ['SELECT 1 /* a', new UnfinishedStatement('a comment')];
        yield 'an executable comment' => ['SELECT 1 /*! , SLEEP(10) */', new ExecutableComment()];
        yield 'a MariaDB executable comment' => ['SELECT 1 /*M! , SLEEP(10) */', new ExecutableComment()];
    }

    #[DataProvider('notOneStatement')]
    public function testWhatIsNotOneStatementIsRefused(string $sql, object $error): void
    {
        self::assertEquals($error, new Statements()->one($sql));
    }

    /** @return iterable<string, array{string}> */
    public static function reads(): iterable
    {
        yield 'select' => ['select * from sales_order'];
        yield 'show' => ['SHOW TABLES'];
        yield 'show create' => ['SHOW CREATE TABLE sales_order'];
        yield 'show character set' => ['SHOW CHARACTER SET'];
        yield 'describe' => ['DESCRIBE sales_order'];
        yield 'desc' => ['DESC sales_order'];
        yield 'explain' => ['EXPLAIN SELECT 1'];
        yield 'with' => ['WITH x AS (SELECT 1) SELECT * FROM x'];
        yield 'in parentheses' => ['(SELECT 1) UNION (SELECT 2)'];
        yield 'replace as a function' => ["SELECT REPLACE(name, 'a', 'b') FROM t"];
        yield 'insert as a function' => ["SELECT INSERT('abc', 1, 1, 'x')"];
        yield 'a write word in a string' => ["SELECT * FROM t WHERE note = 'DELETE me'"];
        yield 'a write word as a quoted name' => ['SELECT `update` FROM t'];
        yield 'character set in a cast' => ['SELECT CAST(x AS CHAR CHARACTER SET utf8mb4) FROM t'];
        yield 'charset' => ['SELECT CONVERT(x USING utf8mb4) FROM t'];
        yield 'for update, left to the clause rule' => ['SELECT * FROM t FOR UPDATE'];
        yield 'lock in share mode, left to the clause rule' => ['SELECT * FROM t LOCK IN SHARE MODE'];
    }

    #[DataProvider('reads')]
    public function testStatementsThatOnlyReadPass(string $sql): void
    {
        $statement = new Statements()->one($sql);
        self::assertInstanceOf(Statement::class, $statement);

        self::assertSame($statement, new Statements()->onlyReads($statement));
    }

    /** @return iterable<string, array{string, string}> */
    public static function writes(): iterable
    {
        yield 'delete' => ['DELETE FROM t', 'DELETE'];
        yield 'update' => ['update t set a = 1', 'UPDATE'];
        yield 'insert' => ['INSERT INTO t VALUES (1)', 'INSERT'];
        yield 'set' => ['SET @a = 1', 'SET'];
        yield 'call' => ['CALL p()', 'CALL'];
        yield 'a parenthesis only' => ['(', '('];
        yield 'nothing but parentheses' => ['((', '('];
        yield 'a number first' => ['1', '1'];
        yield 'a string first' => ["'x'", "'X'"];
        yield 'with leading to a delete' => ['WITH x AS (SELECT 1) DELETE FROM t', 'DELETE'];
        yield 'with leading to an update' => ['WITH x AS (SELECT 1) UPDATE t SET a = 1', 'UPDATE'];
        yield 'explain of a delete' => ['EXPLAIN DELETE FROM t', 'DELETE'];
        yield 'a write in a subquery' => ['SELECT * FROM (DELETE FROM t RETURNING *) x', 'DELETE'];
        yield 'analyze' => ['EXPLAIN ANALYZE SELECT 1', 'ANALYZE'];
        yield 'load' => ['SELECT 1 LOAD DATA', 'LOAD'];
        yield 'replace into' => ['SELECT 1 REPLACE INTO t VALUES (1)', 'REPLACE'];
        yield 'set later' => ['SELECT 1 FROM t SET x = 1', 'SET'];
        yield 'lock tables' => ['SHOW TABLES LOCK TABLES t READ', 'LOCK'];
        yield 'a symbol first' => [', SELECT 1', ','];
        yield 'a write in lower case' => ['with x as (select 1) delete from t', 'DELETE'];
        yield 'a write after for' => ['SELECT 1 FOR DELETE', 'DELETE'];
        yield 'a write before in' => ['SELECT * FROM t WHERE a DELETE IN (1)', 'DELETE'];
        yield 'a write after character' => ['SELECT CHARACTER DROP x', 'DROP'];
    }

    #[DataProvider('writes')]
    public function testStatementsThatWriteAreRefused(string $sql, string $kind): void
    {
        $statement = new Statements()->one($sql);
        self::assertInstanceOf(Statement::class, $statement);

        self::assertEquals(new KindNotAllowed($kind), new Statements()->onlyReads($statement));
    }

    /** @return iterable<string, array{string, string}> */
    public static function forbiddenClauses(): iterable
    {
        yield 'into outfile' => ["SELECT * FROM t INTO OUTFILE '/tmp/x'", 'INTO OUTFILE'];
        yield 'into dumpfile' => ["SELECT * FROM t INTO DUMPFILE '/tmp/x'", 'INTO DUMPFILE'];
        yield 'into a variable' => ['SELECT a INTO @a FROM t', 'INTO'];
        yield 'into at the end' => ['SELECT a FROM t INTO', 'INTO'];
        yield 'for update' => ['SELECT * FROM t FOR UPDATE', 'FOR UPDATE'];
        yield 'for share' => ['select * from t for share', 'FOR SHARE'];
        yield 'lock in share mode' => ['SELECT * FROM t LOCK IN SHARE MODE', 'LOCK IN SHARE MODE'];
        yield 'get_lock' => ["SELECT GET_LOCK('x', 10)", 'GET_LOCK()'];
        yield 'release_lock' => ["SELECT release_lock('x')", 'RELEASE_LOCK()'];
        yield 'sleep' => ['SELECT SLEEP(100)', 'SLEEP()'];
        yield 'benchmark in a subquery' => [
            'SELECT * FROM t WHERE a = (SELECT BENCHMARK(1000000, MD5(1)))',
            'BENCHMARK()',
        ];
        yield 'load_file' => ["SELECT LOAD_FILE('/etc/passwd')", 'LOAD_FILE()'];
    }

    #[DataProvider('forbiddenClauses')]
    public function testForbiddenClausesAreRefused(string $sql, string $clause): void
    {
        $statement = new Statements()->one($sql);
        self::assertInstanceOf(Statement::class, $statement);

        self::assertEquals(new ClauseNotAllowed($clause), new Statements()->noForbiddenClause($statement));
    }

    /** @return iterable<string, array{string}> */
    public static function allowedClauses(): iterable
    {
        yield 'a plain select' => ['SELECT * FROM t'];
        yield 'for without update' => ['SELECT * FROM t WHERE a FOR'];
        yield 'lock without in' => ['SHOW OPEN TABLES WHERE `lock`'];
        yield 'a column called sleep' => ['SELECT sleep FROM t'];
        yield 'sleep in a string' => ["SELECT 'SLEEP(10)'"];
        yield 'a column called into, quoted' => ['SELECT `into` FROM t'];
        yield 'for something else' => ['SELECT 1 FOR x'];
        yield 'in' => ['SELECT * FROM t WHERE a IN (1)'];
    }

    #[DataProvider('allowedClauses')]
    public function testOtherClausesPass(string $sql): void
    {
        $statement = new Statements()->one($sql);
        self::assertInstanceOf(Statement::class, $statement);

        self::assertSame($statement, new Statements()->noForbiddenClause($statement));
    }

    /** @return iterable<string, array{string, string}> */
    public static function limits(): iterable
    {
        yield 'a select gets a limit' => [
            'SELECT * FROM t;',
            "SET STATEMENT max_statement_time=30 FOR\nSELECT * FROM t\nLIMIT 100",
        ];
        yield 'a with gets a limit' => [
            'WITH x AS (SELECT 1) SELECT * FROM x',
            "SET STATEMENT max_statement_time=30 FOR\nWITH x AS (SELECT 1) SELECT * FROM x\nLIMIT 100",
        ];
        yield 'a limit of its own is kept' => [
            'SELECT * FROM t LIMIT 5',
            "SET STATEMENT max_statement_time=30 FOR\nSELECT * FROM t LIMIT 5",
        ];
        yield 'a limit in a subquery only' => [
            'SELECT * FROM (SELECT * FROM t LIMIT 5) x',
            "SET STATEMENT max_statement_time=30 FOR\nSELECT * FROM (SELECT * FROM t LIMIT 5) x\nLIMIT 100",
        ];
        yield 'a show gets none' => ['SHOW TABLES', "SET STATEMENT max_statement_time=30 FOR\nSHOW TABLES"];
        yield 'a closing comment can\'t swallow it' => [
            "SELECT 1 -- note\n",
            "SET STATEMENT max_statement_time=30 FOR\nSELECT 1\nLIMIT 100",
        ];
        yield 'a comment inside is kept' => [
            "SELECT 1 -- note\nFROM t",
            "SET STATEMENT max_statement_time=30 FOR\nSELECT 1 -- note\nFROM t\nLIMIT 100",
        ];
    }

    #[DataProvider('limits')]
    public function testTheStatementSentHasItsLimits(string $sql, string $sent): void
    {
        $statement = new Statements()->one($sql);
        self::assertInstanceOf(Statement::class, $statement);

        self::assertSame($sent, new Statements()->limited($statement, 100, 30));
    }

    public function testAStrayParenthesisDoesNotHideALimit(): void
    {
        $statement = new Statements()->one('SELECT 1) LIMIT 5');
        self::assertInstanceOf(Statement::class, $statement);

        self::assertSame(
            "SET STATEMENT max_statement_time=1 FOR\nSELECT 1) LIMIT 5",
            new Statements()->limited($statement, 9, 1),
        );
    }

    public function testALimitInsideParenthesesIsNotTheStatements(): void
    {
        $statement = new Statements()->one('SELECT ((1) LIMIT 5)');
        self::assertInstanceOf(Statement::class, $statement);

        self::assertSame(
            "SET STATEMENT max_statement_time=1 FOR\nSELECT ((1) LIMIT 5)\nLIMIT 9",
            new Statements()->limited($statement, 9, 1),
        );
    }

    public function testALowerCaseSelectGetsALimit(): void
    {
        $statement = new Statements()->one('select 1');
        self::assertInstanceOf(Statement::class, $statement);

        self::assertSame(
            "SET STATEMENT max_statement_time=1 FOR\nselect 1\nLIMIT 9",
            new Statements()->limited($statement, 9, 1),
        );
    }

    public function testTheLimitsAreTheOnesGiven(): void
    {
        $statement = new Statements()->one('SELECT 1');
        self::assertInstanceOf(Statement::class, $statement);

        self::assertSame(
            "SET STATEMENT max_statement_time=7 FOR\nSELECT 1\nLIMIT 3",
            new Statements()->limited($statement, 3, 7),
        );
    }
}
