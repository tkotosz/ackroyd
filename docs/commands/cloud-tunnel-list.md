# cloud:tunnel:list

Find the local port and ID of a proxy or RabbitMQ tunnel started by Ackroyd.

```text
ackroyd cloud:tunnel:list [options]
```

## Examples

```sh
ackroyd cloud:tunnel:list
ackroyd cloud:tunnel:list --format json
```

## Identify the right connection

Match `kind`, `project`, `environment` and `instance` to the connection you need.
Check `alive` before using the local `port`. The `opened` time helps distinguish
similar connections. Use `id` when closing a tunnel.

An empty list means Ackroyd has no recorded tunnels in the current `ACKROYD_HOME`.
Check whether you opened the tunnel as a different user or with a different home directory.

## Options

| Option | How to use it |
| --- | --- |
| `--format FORMAT` | Choose `text` (default), `csv` or `json` for Ackroyd’s output. |
| `--pipeline` | Show the steps and error handlers without running the command. No arguments needed. |
| `--steps` | Show progress on standard error. |

**Command kind** — `read` · [Exit codes and permissions](../automation.md)

## See also

- [cloud:tunnel:close](cloud-tunnel-close.md)
- [cloud:proxy:open](cloud-proxy-open.md)
- [cloud:rabbitmq:open](cloud-rabbitmq-open.md)
