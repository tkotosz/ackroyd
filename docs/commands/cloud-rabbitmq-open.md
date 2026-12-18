# cloud:rabbitmq:open

Reach the RabbitMQ management page in a local browser through an SSH tunnel.

```text
ackroyd cloud:rabbitmq:open [options]
```

**Opens local network access.** Check the target first. In production, confirm interactively or explicitly pass `--allow-production`.

## Examples

```sh
ackroyd cloud:rabbitmq:open -e staging --browser
ackroyd cloud:rabbitmq:open -e staging --port 15672
```

## Sign in

Ackroyd checks the login and prints the forwarded address. Open that address or ask
Ackroyd to launch the browser. Keeping the same local port lets the browser recognize
the address next time.

If you need to enter the credentials, request `--show-login` only in a private terminal.
Avoid capturing the result in logs or screenshots. Close the tunnel when finished.

Exit code 8 can mean the environment has no RabbitMQ service. For exit code 7,
check the local port and SSH access, then try again without a fixed port.

## Options

| Option | How to use it |
| --- | --- |
| `-p, --project ID` | Cloud project ID. Defaults to the project in the current folder. |
| `-e, --environment NAME` | Environment name. Defaults to the current branch. |
| `-I, --instance N` | Choose a Pro node by number (1, 2 or 3). |
| `--port PORT` | Request a specific local port. Omit to choose a free port. |
| `--browser` | Open the forwarded admin page with the configured browser. |
| `--show-login` | Print the username and password. |
| `--allow-production` | Approve production access without a prompt. Required in production with `-n`. |
| `--format FORMAT` | Choose `text` (default), `csv` or `json` for Ackroyd’s output. |
| `--pipeline` | Show the steps and error handlers without running the command. No arguments needed. |
| `--steps` | Show progress on standard error. |

**Command kind** — `tunnel` · [Exit codes and permissions](../automation.md)

## See also

- [cloud:tunnel:list](cloud-tunnel-list.md)
- [cloud:tunnel:close](cloud-tunnel-close.md)
