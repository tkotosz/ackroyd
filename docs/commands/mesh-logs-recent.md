# mesh:logs:recent

Find the RayID for a recent API Mesh request when you only know the approximate time.

```text
ackroyd mesh:logs:recent [options]
```

## Examples

```sh
ackroyd mesh:logs:recent --project 'API Mesh' -w stage
```

## Pick a request

Match the UTC time, status and level to the incident. Copy the value from `ray`
and replace the example ID below.

```sh
ackroyd mesh:logs:request --project 'API Mesh' -w stage 0123456789abcdef
```

If the request is missing, verify your selection with `aio where`. Logs are sampled,
so a missing row does not establish that the request never ran. For a wider window
of failures, use `mesh:logs --since 2h --requests`.

## Options

| Option | How to use it |
| --- | --- |
| `--org ORG` | Adobe organization. Defaults to `ACKROYD_ADOBE_ORG`, then the selection in `aio where`. |
| `--project PROJECT` | Mesh project. Defaults to `ACKROYD_ADOBE_PROJECT`, then the project in `aio where`. |
| `-w, --workspace NAME` | Workspace name or ID. Defaults to the workspace in `aio where`. |
| `--format FORMAT` | Choose `text` (default), `csv` or `json` for Ackroyd’s output. |
| `--pipeline` | Show the steps and error handlers without running the command. No arguments needed. |
| `--steps` | Show progress on standard error. |

**Command kind** — `read` · [Exit codes and permissions](../automation.md)

## See also

- [mesh:logs:request](mesh-logs-request.md)
- [mesh:logs](mesh-logs.md)
