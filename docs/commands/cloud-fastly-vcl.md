# cloud:fastly:vcl

Read generated VCL, inspect one subroutine, save snippets or compare two versions.

```text
ackroyd cloud:fastly:vcl [options]
```

## Examples

Check how the active version handles an incoming request. Then compare the two newest versions.

```sh
ackroyd cloud:fastly:vcl -e staging --sub vcl_recv
ackroyd cloud:fastly:vcl -e staging --diff=-2..-1
```

Save the snippets from a known version in an empty folder. Replace 42 with a version
from [cloud:fastly:versions](cloud-fastly-versions.md). Existing files with the same
names can be overwritten and unrelated files left behind.

```sh
ackroyd cloud:fastly:vcl -e staging --fastly-version 42 --snippets ./snippets-42
```

## Choose what to compare

With no selection, the command prints the active version’s generated VCL.
Use `--diff=41..42` to compare specific versions. Negative numbers count from the
newest version, which may be different from the active one.

Use `--diff` alone with your environment selection. Combining it with a version,
subroutine or snippets directory gives exit code 2. Choose either `--sub` or
`--snippets`. For a missing subroutine, check the full VCL for its exact name.

## Options

| Option | How to use it |
| --- | --- |
| `-p, --project ID` | Cloud project ID. Defaults to the project in the current folder. |
| `-e, --environment NAME` | Environment name. Defaults to the current branch. |
| `--fastly-version N` | Choose a version by number. Use `--fastly-version=-1` for the latest. |
| `--sub NAME` | Print one generated subroutine, such as `vcl_hash`. |
| `--snippets DIR` | Write each snippet to its own file. |
| `--diff FROM..TO` | Print Fastly’s diff between two versions. |
| `--format FORMAT` | Choose `text` (default), `csv` or `json` for Ackroyd’s output. |
| `--pipeline` | Show the steps and error handlers without running the command. No arguments needed. |
| `--steps` | Show progress on standard error. |

**Command kind** — `read` · [Exit codes and permissions](../automation.md)

## See also

- [cloud:fastly:versions](cloud-fastly-versions.md)
- [cloud:fastly:acl:list](cloud-fastly-acl-list.md)
