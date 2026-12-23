# cloud:deploys:log

Read why a deploy failed: its log's last lines, its result, when it ran and its commits.

```text
ackroyd cloud:deploys:log [options] [ID]
```

## Examples

Read the latest deploy of an environment, finished or not.

```sh
ackroyd cloud:deploys:log -e staging
```

Read a failed deploy that [cloud:deploys](cloud-deploys.md) listed, with more of its log.

```sh
ackroyd cloud:deploys:log ID -e staging --lines 300
```

## Read the results

The last lines of the log come first: a build or deploy says why it failed at its end. Beside
them, Ackroyd says what the deploy was, how it ended (and the reason Adobe Commerce Cloud gives
for a failure), when it ran in UTC, and the commits it went from and to. A deploy still running
shows its log as far as it has come.

Exit code 8 means there is no such deploy, or the environment has none yet. Check the ID and
the environment with `cloud:deploys`.

## Options

| Option | How to use it |
| --- | --- |
| `ID` | The deploy's ID, from `cloud:deploys`. Omit it for the environment's latest deploy. |
| `-p, --project ID` | Cloud project ID. Defaults to the project in the current folder. |
| `-e, --environment NAME` | Environment name. Defaults to the current branch. |
| `--lines N` | How many of the log's last lines to print. Default 100, minimum 1. |
| `--format FORMAT` | Choose `text` (default), `csv` or `json` for Ackroyd’s output. |
| `--pipeline` | Show the steps and error handlers without running the command. No arguments needed. |
| `--steps` | Show progress on standard error. |

**Command kind** — `read` · [Exit codes and permissions](../automation.md)

## See also

- [cloud:deploys](cloud-deploys.md)
- [cloud:logs](cloud-logs.md)
