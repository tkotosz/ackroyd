# cloud:logs:list

Find the log names available on an environment and how far back their rotated files go.

```text
ackroyd cloud:logs:list [options]
```

## Examples

```sh
ackroyd cloud:logs:list -e staging
ackroyd cloud:logs:list -e staging -I 2
```

## Read the table

Each row combines the nodes that have a current file for that log. For example, a row like
this means you can pass `exception` directly to `cloud:logs`.

```text
log        nodes  size    changed           rotated  oldest
exception  1 2 3  1.2 MB  2026-12-14 08:15  5        2026-12-09 19:42
```

`size` totals the current files. `changed` is the latest change on any node.
`rotated` is the largest number of older files on a single node. Use `oldest` as a
rough guide to how far back `--since` can reach. Individual nodes can have shorter histories.

If a file seems to be missing, check the environment and repeat without `-I`.
For a failed cloud call, check `magento-cloud auth:info` and your project selection.

## Options

| Option | How to use it |
| --- | --- |
| `-p, --project ID` | Cloud project ID. Defaults to the project in the current folder. |
| `-e, --environment NAME` | Environment name. Defaults to the current branch. |
| `-I, --instance N` | Choose a Pro node by number (1, 2 or 3). Omit to include every node. |
| `--format FORMAT` | Choose `text` (default), `csv` or `json` for Ackroyd’s output. |
| `--pipeline` | Show the steps and error handlers without running the command. No arguments needed. |
| `--steps` | Show progress on standard error. |

**Command kind** — `read` · [Exit codes and permissions](../automation.md)

## See also

- [cloud:logs](cloud-logs.md)
- [cloud:logs:report](cloud-logs-report.md)
