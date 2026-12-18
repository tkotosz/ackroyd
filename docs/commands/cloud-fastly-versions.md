# cloud:fastly:versions

Find the active Fastly version and compare it with recent edits.

```text
ackroyd cloud:fastly:versions [options]
```

## Examples

```sh
ackroyd cloud:fastly:versions -e staging
ackroyd cloud:fastly:versions -e staging --limit 25
```

## Which version is serving traffic?

Look for the row marked `active`. The newest version can still be a draft.
Check `updated` and `comment` to identify a deployment. The `locked` flag describes
whether a version is locked for editing. Copy the version numbers into
[cloud:fastly:vcl](cloud-fastly-vcl.md) to compare the generated configurations.

If the active version falls outside the latest ten, increase `--limit`.
Ackroyd reads the service credentials over SSH. Exit code 8 can indicate missing
configuration on the environment. Code 11 indicates a Fastly API failure.

## Options

| Option | How to use it |
| --- | --- |
| `-p, --project ID` | Cloud project ID. Defaults to the project in the current folder. |
| `-e, --environment NAME` | Environment name. Defaults to the current branch. |
| `--limit N` | Show the latest N versions. Defaults to 10. |
| `--format FORMAT` | Choose `text` (default), `csv` or `json` for Ackroyd’s output. |
| `--pipeline` | Show the steps and error handlers without running the command. No arguments needed. |
| `--steps` | Show progress on standard error. |

**Command kind** — `read` · [Exit codes and permissions](../automation.md)

## See also

- [cloud:fastly:vcl](cloud-fastly-vcl.md)
- [cloud:fastly:acl:list](cloud-fastly-acl-list.md)
