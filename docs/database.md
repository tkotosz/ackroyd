# Database queries

## Check a value

```sh
ackroyd cloud:db:query -e staging 'SELECT store_id, code FROM store ORDER BY store_id'
ackroyd cloud:db:query -e staging --primary --format json 'SELECT COUNT(*) FROM store'
```

Ackroyd prefers the replica when available. Choose `--primary` if you need to see a change
made seconds ago. JSON distinguishes a database NULL from an empty string.
For a multiline query, pass a single dash and pipe in the statement.

```sh
ackroyd cloud:db:query -e staging --rows 20 --seconds 10 - <<'SQL'
SELECT status, COUNT(*) AS total
FROM sales_order
GROUP BY status
ORDER BY total DESC
SQL
```

## Why a statement was refused

Ackroyd accepts a single read such as `SELECT`, `SHOW`, `DESCRIBE`, `EXPLAIN` or
`WITH … SELECT`. Exit code 9 means a rule or the read-only transaction refused the statement.
Check for a second statement, executable comments, a locking clause such as `FOR UPDATE`,
file output or calls such as `GET_LOCK()` and `SLEEP()`.

The diagram shows where local checks end. Only a statement that passes the checks and
limit step reaches `RunReadOnly` on the node.

Scroll right to follow the steps. The solid blue line carries results and the dashed red
line leads to error handlers. Use `--steps` to see which steps ran.

```{container} pipeline
![ReadStatement, CheckOnlyReads, CheckClauses and LimitStatement precede RunReadOnly and ShowRows. Refusals bypass execution.](pictures/query.png)
```

## Limits and credentials

The default timeout is 30 seconds. Ackroyd adds a limit of 100 rows to a SELECT that lacks
a limit. An existing SQL LIMIT takes precedence over `--rows`.

PHP on the node uses PDO with multiple statements disabled. The database login stays on the
node. The transaction is read-only and rolled back. A replica can share the application’s
write privileges, so replica selection alone offers no write protection.
Treat printed rows as sensitive when redirecting output.

## Command reference

- [cloud:db:query](commands/cloud-db-query.md)
