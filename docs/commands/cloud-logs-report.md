# cloud:logs:report

Look up the error log record number shown on a storefront error page.

```text
ackroyd cloud:logs:report [options] ID
```

## Examples

Replace the example ID with the record number from the error page.

```sh
ackroyd cloud:logs:report 1234567890 -e staging
```

## Find the failing call

Ackroyd searches for `var/report/ID` on all nodes. Start with the message and fields,
then follow the trace to the first relevant application call. Review the report for personal
data and credentials before passing it on.

Exit code 8 means the report could not be found. Check that the ID and environment
match the error page. If the report has expired, search the exception log around the
time of the error.

```sh
ackroyd cloud:logs exception -e staging --since 1h
```

## Options

| Option | How to use it |
| --- | --- |
| `-p, --project ID` | Cloud project ID. Defaults to the project in the current folder. |
| `-e, --environment NAME` | Environment name. Defaults to the current branch. |
| `--format FORMAT` | Choose `text` (default), `csv` or `json` for Ackroyd’s output. |
| `--pipeline` | Show the steps and error handlers without running the command. No arguments needed. |
| `--steps` | Show progress on standard error. |

**Command kind** — `read` · [Exit codes and permissions](../automation.md)

## See also

- [cloud:logs](cloud-logs.md)
- [cloud:logs:list](cloud-logs-list.md)
