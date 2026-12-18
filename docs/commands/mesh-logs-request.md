# mesh:logs:request

Trace one API Mesh request through the calls it made to upstream sources.

```text
ackroyd mesh:logs:request [options] RAY
```

## Examples

Use the first part of the response’s `CF-Ray` header. For example, for
`0123456789abcdef-FRA`, drop the location suffix.

```sh
ackroyd mesh:logs:request --project 'API Mesh' -w stage 0123456789abcdef
```

## Follow a source failure

Look for a row marked `failed`. Check the status and duration in milliseconds, then
use `x-request-id` to find the corresponding request in the source application’s logs.
If the source runs on Adobe Commerce, search its logs with `cloud:logs --grep`
and the actual request ID. The Mesh RayID and the source request ID are separate values.

If the request cannot be found, confirm the workspace and check the RayID against
`mesh:logs:recent`. A sampled log can omit the request. For an expired login,
run `aio login` and check `aio where`.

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

- [mesh:logs:recent](mesh-logs-recent.md)
- [mesh:logs](mesh-logs.md)
- [cloud:logs](cloud-logs.md)
