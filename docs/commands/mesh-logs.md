# mesh:logs

Find the most frequent source failures in API Mesh over a time window.

```text
ackroyd mesh:logs [options]
```

## Examples

Summarize the last two hours, then export individual failures for investigation.

```sh
ackroyd mesh:logs --project 'API Mesh' -w stage --since 2h
ackroyd mesh:logs --project 'API Mesh' -w stage --since 2h --requests --format csv > failures.csv
```

## Interpret a spike

The summary groups failed calls by source call and status. Check the count, first and last
occurrences, then copy a RayID into [mesh:logs:request](mesh-logs-request.md).
`no origin` counts 5xx responses without an `x-platform-server` header.
`(no failed call)` means the request failed without a recorded failing source call.

With `--requests`, a single RayID can appear on multiple rows if several calls failed.
Review exported data before sharing it. Logs are sampled and exclude the latest minute.
Check `aio where` if you see no results, then widen the time window.

## Options

| Option | How to use it |
| --- | --- |
| `--org ORG` | Adobe organization. Defaults to `ACKROYD_ADOBE_ORG`, then the selection in `aio where`. |
| `--project PROJECT` | Mesh project. Defaults to `ACKROYD_ADOBE_PROJECT`, then the project in `aio where`. |
| `-w, --workspace NAME` | Workspace name or ID. Defaults to the workspace in `aio where`. |
| `--since TIME` | Start within the past 30 days. Defaults to 30 minutes ago. Use `2h` or a UTC time like `'2026-12-14 08:00'`. |
| `--until TIME` | End at a UTC time or relative duration. Defaults to one minute ago. |
| `--requests` | Show individual failed calls instead of totals. |
| `--format FORMAT` | Choose `text` (default), `csv` or `json` for Ackroyd’s output. |
| `--pipeline` | Show the steps and error handlers without running the command. No arguments needed. |
| `--steps` | Show progress on standard error. |

**Command kind** — `read` · [Exit codes and permissions](../automation.md)

## See also

- [mesh:logs:recent](mesh-logs-recent.md)
- [mesh:logs:request](mesh-logs-request.md)
