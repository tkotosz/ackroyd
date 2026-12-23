# cloud:deploys

List the latest deploys of an environment: when each ran, what it was and how it ended.

```text
ackroyd cloud:deploys [options]
```

## Examples

See whether the latest pushes reached an environment.

```sh
ackroyd cloud:deploys -e staging
```

Find the failed deploys, then read why the latest one failed.

```sh
ackroyd cloud:deploys -e staging --failed
ackroyd cloud:deploys:log ID -e staging
```

## Read the results

A deploy is an activity that builds or deploys the environment: a push, a redeploy, a merge, a
source operation, a synchronization, an activation or a branch, a restore, and a change that
redeploys it (a variable, a domain, a route, its resources, plan or settings). On an environment
set to deploy manually, a change is listed when it is made, and the `deploy` that applies it on
its own. Backups, crons and other activities are left out.

`started` and `finished` are in UTC. `result` is `success` or `failure`, or the state of a deploy
that hasn't finished (`in_progress`, `pending`). `build` and `deploy` are how long each phase took;
a failed build has no deploy time. `description` is what Adobe Commerce Cloud says the deploy
was, such as who pushed or which variable changed. Review it for personal data before sharing.

The latest come first. Use `--limit` to look further back.

## Options

| Option | How to use it |
| --- | --- |
| `-p, --project ID` | Cloud project ID. Defaults to the project in the current folder. |
| `-e, --environment NAME` | Environment name. Defaults to the current branch. |
| `--limit N` | How many of the latest deploys to list, from 1 to 100. Default 10. |
| `--failed` | Only the deploys that failed. |
| `--format FORMAT` | Choose `text` (default), `csv` or `json` for Ackroyd’s output. |
| `--pipeline` | Show the steps and error handlers without running the command. No arguments needed. |
| `--steps` | Show progress on standard error. |

**Command kind** — `read` · [Exit codes and permissions](../automation.md)

## See also

- [cloud:deploys:log](cloud-deploys-log.md)
- [cloud:logs](cloud-logs.md)
