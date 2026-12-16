<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Db\Query;

use Safe\Exceptions\SafeExceptionInterface;
use Tkotosz\NoThrow\NoThrow;

use function Safe\json_decode;

/**
 * The script a node runs for `cloud:db:query`, and what it prints, read. The script is PHP (every
 * node has it, with pdo_mysql, as Magento needs it), sent and given its statement base64-encoded,
 * so nothing in either is read by a shell.
 *
 * On the node it takes the database's login from the environment's relationships
 * (`MAGENTO_CLOUD_RELATIONSHIPS`), so the login never leaves the node: the first relationship of
 * those named that the environment has (`database-slave`, a replica, before `database`; only
 * `database` with `--primary`). It
 * connects with PDO, which sends the statement to the server as it is: no client in between that
 * runs commands of its own (the `mysql` client's `\!`), and multi-statements off, so the server
 * runs one statement at most. The statement runs in a read-only transaction (layer 2), rolled back.
 *
 * It prints one line of JSON: `{"relationship", "columns", "rows"}`; `{"relationship", "code",
 * "failed"}` when the server or PDO fails (MariaDB's error number, or 0); `{"missing": [<the
 * relationships there are>]}` when none of those named is there. Only a failure's message is
 * printed, never a trace: a trace would show the login.
 */
final readonly class QueryScript
{
    /** The relationships looked for, in order: the replica first. */
    public const array RELATIONSHIPS = ['database-slave', 'database'];

    /** The one relationship looked for with `--primary`. */
    public const string PRIMARY = 'database';

    /** MariaDB's error when a statement would write in a read-only transaction. */
    public const int READ_ONLY_TRANSACTION = 1792;

    /** MariaDB's error when a statement ran past its `max_statement_time`. */
    public const int STATEMENT_TIMEOUT = 1969;

    private const string PHP = <<<'PHP'
        <?php
        $answer = function (array $what) {
            $flags = JSON_INVALID_UTF8_SUBSTITUTE | JSON_PRESERVE_ZERO_FRACTION | JSON_PARTIAL_OUTPUT_ON_ERROR;
            echo json_encode($what, $flags), "\n";
            exit(0);
        };
        $sql = base64_decode(isset($argv[1]) ? $argv[1] : '', true);
        $all = json_decode((string) base64_decode((string) getenv('MAGENTO_CLOUD_RELATIONSHIPS')), true);
        $all = is_array($all) ? $all : [];
        $name = null;
        foreach (array_slice($argv, 2) as $wanted) {
            if (isset($all[$wanted][0]['host'])) {
                $name = $wanted;
                break;
            }
        }
        if ($name === null) {
            $answer(['missing' => array_keys($all)]);
        }
        if (!is_string($sql) || $sql === '') {
            $answer(['relationship' => $name, 'code' => 0, 'failed' => 'No statement reached the node.']);
        }
        if (!extension_loaded('pdo_mysql')) {
            $answer(['relationship' => $name, 'code' => 0, 'failed' => 'PHP on the node has no pdo_mysql.']);
        }
        $database = $all[$name][0];
        $multi = defined('Pdo\Mysql::ATTR_MULTI_STATEMENTS')
            ? constant('Pdo\Mysql::ATTR_MULTI_STATEMENTS')
            : constant('PDO::MYSQL_ATTR_MULTI_STATEMENTS');
        try {
            $pdo = new PDO(
                sprintf(
                    'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
                    $database['host'],
                    isset($database['port']) ? $database['port'] : 3306,
                    isset($database['path']) ? $database['path'] : ''
                ),
                isset($database['username']) ? (string) $database['username'] : '',
                isset($database['password']) ? (string) $database['password'] : '',
                [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_TIMEOUT => 10, $multi => false]
            );
            $pdo->exec('SET SESSION TRANSACTION READ ONLY');
            $pdo->exec('START TRANSACTION READ ONLY');
            $result = $pdo->query($sql);
            $columns = [];
            for ($at = 0, $count = $result->columnCount(); $at < $count; ++$at) {
                $column = $result->getColumnMeta($at);
                $columns[] = is_array($column) && isset($column['name']) ? (string) $column['name'] : '';
            }
            $rows = $result->fetchAll(PDO::FETCH_NUM);
            $pdo->exec('ROLLBACK');
            $answer(['relationship' => $name, 'columns' => $columns, 'rows' => $rows]);
        } catch (Throwable $failed) {
            $code = $failed instanceof PDOException && isset($failed->errorInfo[1]) ? (int) $failed->errorInfo[1] : 0;
            $answer(['relationship' => $name, 'code' => $code, 'failed' => $failed->getMessage()]);
        }
        PHP;

    /**
     * The node's shell command: the script decoded and run by `php`, the statement its argument,
     * then the relationships it looks for.
     * A shell's 127 (`php` not found) would read as `magento-cloud` missing: any failure is 1.
     */
    #[NoThrow]
    public function command(string $sql, bool $primary): string
    {
        return sprintf(
            "printf %%s '%s' | base64 -d | php -d display_errors=stderr -- '%s' %s || exit 1",
            base64_encode(self::PHP),
            base64_encode($sql),
            implode(' ', self::relationships($primary)),
        );
    }

    /**
     * The relationships looked for, in order.
     *
     * @return non-empty-list<string>
     */
    #[NoThrow]
    private static function relationships(bool $primary): array
    {
        return $primary ? [self::PRIMARY] : self::RELATIONSHIPS;
    }

    /** What the script printed read: its line of JSON, the last line (a node may greet first). */
    public function read(LimitedQuery $query, string $printed): Rows|NoDatabase|StatementFailed
    {
        $lines = explode("\n", trim($printed));
        $line = end($lines);
        try {
            $answer = json_decode($line, true, flags: JSON_BIGINT_AS_STRING);
        } catch (SafeExceptionInterface) {
            $answer = null;
        }
        $answer = is_array($answer) ? $answer : [];
        if (is_array($answer['missing'] ?? null)) {
            return new NoDatabase(
                self::relationships($query->query->input->primary),
                array_values(array_filter($answer['missing'], is_string(...))),
            );
        }
        $relationship = is_string($answer['relationship'] ?? null) ? $answer['relationship'] : '';
        if (is_string($answer['failed'] ?? null)) {
            $code = is_int($answer['code'] ?? null) ? $answer['code'] : 0;

            return new StatementFailed($query, $relationship, $code, $answer['failed']);
        }
        $columns = self::values($answer['columns'] ?? null);
        $rows = $answer['rows'] ?? null;
        if ($columns === null || !is_array($rows) || !array_is_list($rows)) {
            return self::unreadable($query, $line);
        }
        $read = [];
        foreach ($rows as $row) {
            $values = self::values($row, count($columns));
            if ($values === null) {
                return self::unreadable($query, $line);
            }
            $read[] = $values;
        }

        return new Rows($query, $relationship, array_map(strval(...), $columns), $read);
    }

    /**
     * A list of plain values (as many as `$count`, when given); null when it is anything else.
     *
     * @return list<scalar|null>|null
     */
    #[NoThrow]
    private static function values(mixed $list, ?int $count = null): ?array
    {
        if (!is_array($list) || !array_is_list($list) || ($count !== null && count($list) !== $count)) {
            return null;
        }
        foreach ($list as $value) {
            if (!is_scalar($value) && $value !== null) {
                return null;
            }
        }

        return $list;
    }

    #[NoThrow]
    private static function unreadable(LimitedQuery $query, string $line): StatementFailed
    {
        $said = $line === '' ? 'nothing' : substr($line, 0, 200);

        return new StatementFailed($query, '', 0, "The node's answer is not the query script's: $said");
    }
}
