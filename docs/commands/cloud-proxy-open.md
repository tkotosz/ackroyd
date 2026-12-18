# cloud:proxy:open

Keep a SOCKS proxy open for several requests through an environment’s outbound IP.

```text
ackroyd cloud:proxy:open [options]
```

**Opens local network access.** Check the target first. In production, confirm interactively or explicitly pass `--allow-production`.

## Examples

```sh
ackroyd cloud:proxy:open -e staging --port 41080
```

Use the address printed by Ackroyd. For example, with local port 41080, run

```sh
curl --proxy socks5h://127.0.0.1:41080 https://api.ipify.org
```

## Use the connection

Copy `proxy` into the client’s SOCKS settings. Compare `egress` with the IP allowed by
the remote service. On a Pro cluster, different instances can have different outbound IPs.
Keep the tunnel `id` to close it later.

Opening the same proxy again can reuse the existing tunnel. If the IP check fails,
Ackroyd warns you and keeps the proxy available. Verify the address through a service
you trust before relying on it. If the port is busy, omit `--port` and use the new address.

## Options

| Option | How to use it |
| --- | --- |
| `-p, --project ID` | Cloud project ID. Defaults to the project in the current folder. |
| `-e, --environment NAME` | Environment name. Defaults to the current branch. |
| `-I, --instance N` | Choose a Pro node by number (1, 2 or 3). |
| `--port PORT` | Request a specific local port. Omit to choose a free port. |
| `--allow-production` | Approve production access without a prompt. Required in production with `-n`. |
| `--format FORMAT` | Choose `text` (default), `csv` or `json` for Ackroyd’s output. |
| `--pipeline` | Show the steps and error handlers without running the command. No arguments needed. |
| `--steps` | Show progress on standard error. |

**Command kind** — `tunnel` · [Exit codes and permissions](../automation.md)

## See also

- [cloud:proxy:run](cloud-proxy-run.md)
- [cloud:tunnel:list](cloud-tunnel-list.md)
- [cloud:tunnel:close](cloud-tunnel-close.md)
