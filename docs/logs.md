# Logs and error reports

## Find the right log

```sh
ackroyd cloud:logs:list -e staging
```

Each row groups a log across nodes and shows its total size, latest change and rotations.
Use `exception` for `var/log/exception.log` and `platform/error` for the platform error log.
If the list fails, a missing local tool gives exit code 5 and a failed cloud call gives 6.

Scroll right to follow the steps. The solid blue line carries results and the dashed red
line leads to error handlers. Use `--steps` to see which steps ran.

```{container} pipeline
![ListEveryNode passes the files to ShowLogFiles. Missing tools and failed cloud calls have separate handlers.](pictures/logs.png)
```

## Narrow a time window

```sh
ackroyd cloud:logs -e staging --since 2h --level error
ackroyd cloud:logs exception system -e staging --since 2h --grep 'timeout|timed out'
ackroyd cloud:logs system -e staging --level error --since 7d --count
ackroyd cloud:logs platform/error -e staging --follow
```

Without a log name, Ackroyd reads every Magento log under `var/log`; name the logs to narrow it
or to add platform ones. Ackroyd filters on the server, includes rotated files and merges
entries by time.
The node prefix identifies where each entry came from. The default is the last 100 entries
across all selected logs and nodes combined. Set `--lines` for a different total or
`-I 2` to isolate the second instance of a Pro cluster.

Use `--count` for daily totals. Use `--follow` to watch new entries until Ctrl+C.
For an absolute start time use UTC, for example `--since '2026-12-14 08:00'`.

## Find a report by ID

Copy the error log record number from the error page and replace the example ID below.
Ackroyd looks for the report under `var/report` across nodes and prints the message,
fields and stack trace. Exit code 8 means it could not find the report.

```sh
ackroyd cloud:logs:report 1234567890 -e staging
```

Review reports and logs for personal data and credentials before sharing them.

## Command reference

- [cloud:logs:list](commands/cloud-logs-list.md)
- [cloud:logs](commands/cloud-logs.md)
- [cloud:logs:report](commands/cloud-logs-report.md)
