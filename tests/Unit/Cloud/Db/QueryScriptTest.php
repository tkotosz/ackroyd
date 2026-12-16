<?php

declare(strict_types=1);

namespace Ackroyd\Tests\Unit\Cloud\Db;

use Ackroyd\Cloud\Db\Query\LimitedQuery;
use Ackroyd\Cloud\Db\Query\NoDatabase;
use Ackroyd\Cloud\Db\Query\Query;
use Ackroyd\Cloud\Db\Query\QueryInput;
use Ackroyd\Cloud\Db\Query\QueryScript;
use Ackroyd\Cloud\Db\Query\Rows;
use Ackroyd\Cloud\Db\Query\StatementFailed;
use Ackroyd\Core\Sql\Statement;
use Ackroyd\Core\Sql\Statements;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Process\Process;

use function Safe\json_decode;
use function Safe\json_encode;

/**
 * The script a node runs for cloud:db:query, run here as a node runs it (`sh -c`), its
 * relationships in the environment as the platform gives them; and what it prints, read. Its
 * database work is tested on a real MariaDB: QueryScriptOnMariaDbTest.
 */
final class QueryScriptTest extends TestCase
{
    public function testWithoutRelationshipsThereIsNoDatabase(): void
    {
        self::assertSame(['missing' => []], self::answer('SELECT 1', null));
    }

    public function testWithoutADatabaseTheRelationshipsThereAreNamed(): void
    {
        self::assertSame(
            ['missing' => ['redis', 'opensearch']],
            self::answer('SELECT 1', ['redis' => [['host' => 'redis.internal']], 'opensearch' => [['host' => 'os']]]),
        );
    }

    public function testTheReplicaIsChosenBeforeThePrimary(): void
    {
        $answer = self::answer('SELECT 1', ['database' => [self::closed()], 'database-slave' => [self::closed()]]);

        self::assertSame('database-slave', $answer['relationship'] ?? null);
    }

    public function testWithoutAReplicaThePrimaryIsChosen(): void
    {
        $answer = self::answer('SELECT 1', ['database' => [self::closed()], 'redis' => [['host' => 'redis.internal']]]);

        self::assertSame('database', $answer['relationship'] ?? null);
    }

    public function testWithPrimaryThePrimaryIsChosenThoughThereIsAReplica(): void
    {
        $answer = self::answer(
            'SELECT 1',
            ['database-slave' => [self::closed()], 'database' => [self::closed()]],
            primary: true,
        );

        self::assertSame('database', $answer['relationship'] ?? null);
    }

    public function testWithPrimaryAReplicaAloneIsNoDatabase(): void
    {
        self::assertSame(
            ['missing' => ['database-slave']],
            self::answer('SELECT 1', ['database-slave' => [self::closed()]], primary: true),
        );
    }

    public function testAFailedConnectionSaysWhyButNotTheLogin(): void
    {
        $answer = self::answer('SELECT 1', ['database' => [self::closed()]]);

        self::assertIsString($answer['failed'] ?? null);
        self::assertStringContainsString('2002', $answer['failed']);
        self::assertStringNotContainsString('made-up-password', json_encode($answer));
    }

    public function testTheLastLineIsTheAnswer(): void
    {
        $query = self::query();
        $read = new QueryScript()->read(
            $query,
            "Welcome to the node\n  {\"relationship\":\"database-slave\",\"columns\":[\"id\",\"big\",7],"
            . "\"rows\":[[1,18446744073709551615,null],[2,\"b\",1.5]]}  \n\n",
        );

        self::assertEquals(
            new Rows($query, 'database-slave', ['id', 'big', '7'], [[1, '18446744073709551615', null], [2, 'b', 1.5]]),
            $read,
        );
        self::assertInstanceOf(Rows::class, $read);
        self::assertSame(['id', 'big', '7'], $read->columns);
    }

    public function testNoDatabaseNamesTheRelationshipsLookedForAndThereAre(): void
    {
        self::assertEquals(
            new NoDatabase(['database-slave', 'database'], ['redis', 'opensearch']),
            new QueryScript()->read(self::query(), '{"missing":["redis",1,"opensearch"]}'),
        );
        self::assertEquals(
            new NoDatabase(['database'], []),
            new QueryScript()->read(self::query(new QueryInput('SELECT 1', primary: true)), '{"missing":[]}'),
        );
    }

    public function testAFailureKeepsTheDatabasesCode(): void
    {
        $query = self::query();

        self::assertEquals(
            new StatementFailed($query, 'database', 1064, 'You have an error'),
            new QueryScript()->read($query, '{"relationship":"database","code":1064,"failed":"You have an error"}'),
        );
    }

    public function testAFailureWithoutACodeOrRelationshipHasNone(): void
    {
        $query = self::query();

        self::assertEquals(
            new StatementFailed($query, '', 0, 'No connection'),
            new QueryScript()->read($query, '{"relationship":5,"code":"2002","failed":"No connection"}'),
        );
    }

    /** @return iterable<string, array{string}> */
    public static function unreadable(): iterable
    {
        yield 'not JSON' => ['not json'];
        yield 'JSON but no object' => ['"a string"'];
        yield 'columns not a list' => ['{"columns":"id","rows":[]}'];
        yield 'columns with names as keys' => ['{"columns":{"a":"id"},"rows":[]}'];
        yield 'a column not a name' => ['{"columns":[["id"]],"rows":[]}'];
        yield 'no rows' => ['{"columns":["id"]}'];
        yield 'rows not a list' => ['{"columns":["id"],"rows":{"a":[1]}}'];
        yield 'a row not a list' => ['{"columns":["id"],"rows":[1]}'];
        yield 'a row with keys' => ['{"columns":["id"],"rows":[{"a":1}]}'];
        yield 'a row of another length' => ['{"columns":["id"],"rows":[[1,2]]}'];
        yield 'a value not plain' => ['{"columns":["id"],"rows":[[[1]]]}'];
    }

    #[DataProvider('unreadable')]
    public function testAnAnswerNotTheScriptsSaysWhatItWas(string $printed): void
    {
        $query = self::query();

        self::assertEquals(
            new StatementFailed($query, '', 0, "The node's answer is not the query script's: $printed"),
            new QueryScript()->read($query, $printed),
        );
    }

    public function testNothingPrintedIsSaid(): void
    {
        $query = self::query();

        self::assertEquals(
            new StatementFailed($query, '', 0, "The node's answer is not the query script's: nothing"),
            new QueryScript()->read($query, "\n"),
        );
    }

    public function testALongAnswerIsCut(): void
    {
        $query = self::query();
        $failed = new QueryScript()->read($query, str_repeat('x', 300));

        self::assertEquals(
            new StatementFailed($query, '', 0, "The node's answer is not the query script's: " . str_repeat('x', 200)),
            $failed,
        );
    }

    private static function query(?QueryInput $input = null): LimitedQuery
    {
        $statement = new Statements()->one('SELECT 1');
        self::assertInstanceOf(Statement::class, $statement);

        return new LimitedQuery(new Query($input ?? new QueryInput('SELECT 1'), $statement, 1, 1), 'SELECT 1', false);
    }

    /** @return array<string, mixed> where nothing listens */
    private static function closed(): array
    {
        return [
            'host' => '127.0.0.1',
            'port' => 1,
            'path' => 'main',
            'username' => 'user',
            'password' => 'made-up-password',
            'scheme' => 'mysql',
        ];
    }

    /**
     * What the script printed, decoded.
     *
     * @param array<string, mixed>|null $relationships
     * @return array<mixed>
     */
    public static function answer(string $sql, ?array $relationships, bool $primary = false): array
    {
        $environment = ['PATH' => (string) getenv('PATH')];
        if ($relationships !== null) {
            $environment['MAGENTO_CLOUD_RELATIONSHIPS'] = base64_encode(json_encode($relationships));
        }
        $process = new Process(
            ['sh', '-c', new QueryScript()->command($sql, $primary)],
            env: $environment,
            timeout: 30,
        );
        $process->run();
        self::assertSame(0, $process->getExitCode(), $process->getErrorOutput());
        $answer = json_decode($process->getOutput(), true);
        self::assertIsArray($answer);

        return $answer;
    }
}
