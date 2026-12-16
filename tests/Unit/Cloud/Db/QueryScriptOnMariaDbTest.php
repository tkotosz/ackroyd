<?php

declare(strict_types=1);

namespace Ackroyd\Tests\Unit\Cloud\Db;

use PDO;
use PDOStatement;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

use function Safe\parse_url;

/**
 * The query script on a real MariaDB (layer 2): it reads, and the read-only transaction refuses
 * every write the rules (layer 3) are there to stop first, a write hidden in a function too. The
 * database is a throwaway one, named by ACKROYD_TEST_MARIADB (`mysql://user:password@host:port/db`,
 * the user with every privilege on that database, as on a cloud environment): run with the group
 * mariadb (the "MariaDB" job in CI).
 */
#[Group('mariadb')]
final class QueryScriptOnMariaDbTest extends TestCase
{
    /** @var array{host: string, port: int, path: string, username: string, password: string} */
    private array $database;

    private PDO $pdo;

    protected function setUp(): void
    {
        $url = getenv('ACKROYD_TEST_MARIADB');
        if (!is_string($url) || $url === '') {
            self::markTestSkipped('ACKROYD_TEST_MARIADB names no database');
        }
        $parts = parse_url($url);
        $this->database = [
            'host' => $parts['host'] ?? '127.0.0.1',
            'port' => $parts['port'] ?? 3306,
            'path' => ltrim($parts['path'] ?? '', '/'),
            'username' => urldecode($parts['user'] ?? ''),
            'password' => urldecode($parts['pass'] ?? ''),
        ];
        $this->pdo = new PDO(
            "mysql:host={$this->database['host']};port={$this->database['port']};dbname={$this->database['path']}",
            $this->database['username'],
            $this->database['password'],
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION],
        );
        $this->pdo->exec('DROP FUNCTION IF EXISTS ackroyd_writes');
        $this->pdo->exec('DROP TABLE IF EXISTS ackroyd_t');
        $this->pdo->exec(
            'CREATE TABLE ackroyd_t (id INT PRIMARY KEY, name VARCHAR(20), price DECIMAL(10,2), note TEXT NULL)',
        );
        $this->pdo->exec("INSERT INTO ackroyd_t VALUES (1, 'a', 1.50, NULL), (2, 'b''c', 3.00, 'x')");
        $this->pdo->exec(
            'CREATE FUNCTION ackroyd_writes() RETURNS INT MODIFIES SQL DATA '
            . "BEGIN INSERT INTO ackroyd_t VALUES (99, 'z', 0, NULL); RETURN 1; END",
        );
    }

    protected function tearDown(): void
    {
        if (isset($this->pdo)) {
            $this->pdo->exec('DROP FUNCTION IF EXISTS ackroyd_writes');
            $this->pdo->exec('DROP TABLE IF EXISTS ackroyd_t');
        }
    }

    public function testItReadsTheRowsWithTheirColumns(): void
    {
        self::assertSame(
            [
                'relationship' => 'database',
                'columns' => ['id', 'name', 'price', 'note'],
                'rows' => [[1, 'a', '1.50', null], [2, "b'c", '3.00', 'x']],
            ],
            $this->answer("SET STATEMENT max_statement_time=5 FOR\nSELECT * FROM ackroyd_t ORDER BY id\nLIMIT 100"),
        );
    }

    public function testQuotesAndBackslashesArriveAsTyped(): void
    {
        $answer = $this->answer('SELECT \'it\'\'s\' AS a, "back\\\\slash" AS b, \'$HOME `id`\' AS c');

        self::assertSame([["it's", 'back\\slash', '$HOME `id`']], $answer['rows'] ?? null);
    }

    public function testTheReadOnlyTransactionRefusesWrites(): void
    {
        foreach (
            [
                'DELETE FROM ackroyd_t',
                "INSERT INTO ackroyd_t VALUES (5, 'q', 0, NULL)",
                'UPDATE ackroyd_t SET name = 1',
                'CREATE TABLE ackroyd_new (a INT)',
                'SELECT ackroyd_writes()',
            ] as $write
        ) {
            $answer = $this->answer($write);
            self::assertSame(1792, $answer['code'] ?? null, $write);
        }
        self::assertSame(2, $this->rows());
        self::assertSame([], $this->asked("SHOW TABLES LIKE 'ackroyd_new'"));
    }

    public function testOneStatementIsRunAtMost(): void
    {
        $answer = $this->answer('SELECT 1; DELETE FROM ackroyd_t');

        self::assertSame(1064, $answer['code'] ?? null);
        self::assertSame(2, $this->rows());
    }

    public function testAStatementPastItsTimeIsStopped(): void
    {
        self::assertSame(1969, $this->answer('SET STATEMENT max_statement_time=1 FOR SELECT SLEEP(3)')['code'] ?? null);
    }

    /** How many rows the table has, asked directly. */
    private function rows(): int
    {
        $count = $this->asked('SELECT COUNT(*) FROM ackroyd_t')[0] ?? null;
        self::assertIsInt($count);

        return $count;
    }

    /**
     * The first column of what a statement gives, asked directly (not through the script).
     *
     * @return array<mixed>
     */
    private function asked(string $sql): array
    {
        $result = $this->pdo->query($sql);
        self::assertInstanceOf(PDOStatement::class, $result);

        return $result->fetchAll(PDO::FETCH_COLUMN);
    }

    /** @return array<mixed> */
    private function answer(string $sql): array
    {
        return QueryScriptTest::answer($sql, ['database' => [[...$this->database, 'scheme' => 'mysql']]]);
    }
}
