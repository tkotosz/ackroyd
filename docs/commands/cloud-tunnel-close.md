# cloud:tunnel:close

Close one recorded tunnel by ID or close every tunnel Ackroyd manages.

```text
ackroyd cloud:tunnel:close [options] [ID]
```

## Examples

Check the list first. Replace the sample ID with the one from the matching row.

```sh
ackroyd cloud:tunnel:list
ackroyd cloud:tunnel:close 9e931ba5
ackroyd cloud:tunnel:list
```

## Confirm the result

Check the list again before reusing a local port. If you see exit code 8, check that
you copied the tunnel ID rather than the port number. Exit code 7 indicates a problem
closing the connection.

To close all tunnels in the current Ackroyd home, use `ackroyd cloud:tunnel:close --all`.
This can interrupt clients connected to other environments.

## Options

| Option | How to use it |
| --- | --- |
| `--all` | Close every recorded tunnel. Use in place of an ID. |
| `--format FORMAT` | Choose `text` (default), `csv` or `json` for Ackroyd’s output. |
| `--pipeline` | Show the steps and error handlers without running the command. No arguments needed. |
| `--steps` | Show progress on standard error. |

**Command kind** — `tunnel` · [Exit codes and permissions](../automation.md)

## See also

- [cloud:tunnel:list](cloud-tunnel-list.md)
