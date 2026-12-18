# cloud:logs

Search logs across nodes, count matches or watch new entries arrive.

```text
ackroyd cloud:logs [options] [LOG ...]
```

## Examples

See what went wrong in the last two hours, in every Magento log at once.

```sh
ackroyd cloud:logs -e staging --since 2h --level error
```

Find recent timeouts in two application logs.

```sh
ackroyd cloud:logs exception system -e staging --since 2h --grep 'timeout|timed out'
```

Count errors by day, then watch the platform error log during a deployment.

```sh
ackroyd cloud:logs system -e staging --level error --since 7d --count
ackroyd cloud:logs platform/error -e staging --follow
```

## Choose a log

Use a name from [cloud:logs:list](cloud-logs-list.md). `exception` reads
`var/log/exception.log`. Prefix platform logs with `platform/`, as in `platform/access`.
You can also give a path ending in `.log` under `var/log/` or `/var/log/`.

Without a log, Ackroyd reads every Magento log: each `.log` file under `var/log` on each node.
Platform logs are left out; name them to include them. Magento writes many entries to more than
one log (`debug` and `system`, for example): such an entry is shown once, its prefix naming each
log, while the number of entries counts every copy. `--count` gives a column for each log that
matched. `--follow` needs the logs named.

## Read the results

Ackroyd filters on the server, includes rotated files and merges entries by time.
The prefix identifies the node, and the log when more than one is read. If the results are
sparse, drop the level and grep filters, then check how far back the log goes. Review entries
for personal data before sharing.

Choose either `--count` or `--follow`. Combining them gives exit code 2, and so does
`--follow` without a log.
Press Ctrl+C to stop following. If every stream ends unexpectedly, check your connection
and retry.

## Options

| Option | How to use it |
| --- | --- |
| `-p, --project ID` | Cloud project ID. Defaults to the project in the current folder. |
| `-e, --environment NAME` | Environment name. Defaults to the current branch. |
| `-I, --instance N` | Choose a Pro node by number (1, 2 or 3). Omit to include every node. |
| `--since TIME` | Use a duration like `90m`, `2h`, `1d` or a UTC time like `'2026-12-14 08:00'`. |
| `--grep PATTERN` | Match entries with a case-insensitive extended regular expression. |
| `--level LEVEL` | Include this severity and higher. Levels ascend from debug through info, notice, warning, error, critical, alert and emergency. |
| `--lines N` | Return the latest N entries across all nodes and logs combined. Default 100, minimum 1. |
| `--count` | Count matches by day. |
| `-f, --follow` | Keep reading new entries until Ctrl+C. |
| `--format FORMAT` | Choose `text` (default), `csv` or `json` for Ackroyd’s output. |
| `--pipeline` | Show the steps and error handlers without running the command. No arguments needed. |
| `--steps` | Show progress on standard error. |

**Command kind** — `read` · [Exit codes and permissions](../automation.md)

## See also

- [cloud:logs:list](cloud-logs-list.md)
- [cloud:logs:report](cloud-logs-report.md)
