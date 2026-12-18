# cloud:proxy:run

Run one local program through a temporary proxy and close the connection when it exits.

```text
ackroyd cloud:proxy:run [options] -- PROGRAM [ARG ...]
```

**Runs a local program.** Check the target first. In production, confirm interactively or explicitly pass `--allow-production`.

## Examples

```sh
ackroyd cloud:proxy:run -e staging -- curl -s https://api.ipify.org
ackroyd cloud:proxy:run -e staging -I 2 -- curl -I https://example.com/
```

## Where the program runs

The program runs on your machine. Put Ackroyd options before `--` and the program and
its arguments after it. Ackroyd passes the arguments directly. It sets `ALL_PROXY`
and `all_proxy` for the child, with localhost and 127.0.0.1 excluded.

The program owns its input, output and error streams. Its exit code becomes the command’s
exit code. Ackroyd’s `--format` does not convert the child’s output.

## If the IP is unexpected

Confirm the client honors `ALL_PROXY`. For example, Node’s built-in `fetch` ignores it.
For clients with explicit proxy settings, open a persistent proxy and copy its address.
Grant `exec` only to a caller allowed to run arbitrary local programs.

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

**Command kind** — `exec` · [Exit codes and permissions](../automation.md)

## See also

- [cloud:proxy:open](cloud-proxy-open.md)
- [cloud:tunnel:list](cloud-tunnel-list.md)
