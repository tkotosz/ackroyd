# appbuilder:logs

Find failed App Builder activations or search their log entries for a pattern.

```text
ackroyd appbuilder:logs [options]
```

## Examples

```sh
ackroyd appbuilder:logs --project 'Shop API' -w Development --errors --since 2h
ackroyd appbuilder:logs --project 'Shop API' -w Development --action checkout --logs
ackroyd appbuilder:logs --project 'Shop API' -w Development --grep 'timeout|failed'
```

## Find the relevant activation

The table shows time, action, status, duration in milliseconds, activation ID and error.
Use the action and time to narrow the search. With `--logs`, entries appear in activation
order, oldest first. A matching stack trace stays together.

`--errors` examines up to 1,000 recent activations for failures. On a busy workspace,
set `--until` near the end of the incident to reach older entries. An empty result
does not rule out an earlier failure.

Ackroyd reads the workspace’s Runtime login without writing a `.env` file.
For a missing action, verify the project and workspace with `aio where` and try
the full package and action name.

## Options

| Option | How to use it |
| --- | --- |
| `--org ORG` | Adobe organization. Defaults to `ACKROYD_ADOBE_ORG`, then the selection in `aio where`. |
| `--project PROJECT` | App Builder project. Defaults to the selection in `aio where`, ignoring `ACKROYD_ADOBE_PROJECT`. |
| `-w, --workspace NAME` | Workspace name or ID. Defaults to the workspace in `aio where`. |
| `--action NAME` | Select an action by name, `package/action` or part of the name. |
| `--since TIME` | Start at a UTC time like `'2026-12-14 08:00'` or a relative time like `2h`. |
| `--until TIME` | End at a UTC time or relative duration. |
| `--errors` | Show only failed activations. |
| `--logs` | Print log entries and failure messages. |
| `--grep PATTERN` | Apply a case-insensitive PCRE expression to whole entries. Implies `--logs`. |
| `--limit N` | Return the latest N activations. Default 20, range 1–200. |
| `--format FORMAT` | Choose `text` (default), `csv` or `json` for Ackroyd’s output. |
| `--pipeline` | Show the steps and error handlers without running the command. No arguments needed. |
| `--steps` | Show progress on standard error. |

**Command kind** — `read` · [Exit codes and permissions](../automation.md)

## See also

- [mesh:logs:request](mesh-logs-request.md)
