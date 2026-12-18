# cloud:db:query

Run one read-only SQL statement and print the rows.

```text
ackroyd cloud:db:query [options] STATEMENT
```

## Examples

Check a value, then read the primary if a recent change is missing.

```sh
ackroyd cloud:db:query -e staging 'SELECT store_id, code FROM store ORDER BY store_id'
ackroyd cloud:db:query -e staging --primary --format json 'SELECT COUNT(*) FROM store'
```

Use `-` for standard input to avoid shell quoting in longer statements.

```sh
ackroyd cloud:db:query -e staging --rows 20 --seconds 10 - <<'SQL'
SELECT status, COUNT(*) AS total
FROM sales_order
GROUP BY status
ORDER BY total DESC
SQL
```

## Read the results

Ackroyd prefers the replica when available and falls back to the primary.
Use JSON to distinguish a database NULL from an empty string. Both look blank in the table.
Treat redirected rows as sensitive.

## Why a statement was refused

Use a single `SELECT`, `SHOW`, `DESCRIBE`, `EXPLAIN` or `WITH … SELECT`.
Exit code 9 means a rule or the read-only transaction refused the statement.
Check for a second statement, executable comments, a locking clause such as `FOR UPDATE`,
file output or calls such as `GET_LOCK()` and `SLEEP()`.

PHP on the node uses PDO with multiple statements disabled. The database login stays on the
node. The transaction is read-only and rolled back. The replica can share the application’s
write privileges.

## Options

| Option | How to use it |
| --- | --- |
| `-p, --project ID` | Cloud project ID. Defaults to the project in the current folder. |
| `-e, --environment NAME` | Environment name. Defaults to the current branch. |
| `--rows N` | Add a LIMIT to a SELECT that lacks one. Defaults to 100. An explicit SQL LIMIT takes precedence. |
| `--seconds N` | Set the statement timeout in seconds. Defaults to 30. |
| `--primary` | Read the primary even if a replica is available. |
| `--format FORMAT` | Choose `text` (default), `csv` or `json` for Ackroyd’s output. |
| `--pipeline` | Show the steps and error handlers without running the command. No arguments needed. |
| `--steps` | Show progress on standard error. |

**Command kind** — `read` · [Exit codes and permissions](../automation.md)
