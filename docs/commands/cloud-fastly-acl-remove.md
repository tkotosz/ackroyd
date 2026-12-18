# cloud:fastly:acl:remove

Remove the exact address or CIDR range stored in an edge ACL.

```text
ackroyd cloud:fastly:acl:remove [options] ACL IP
```

**Changes Fastly immediately.** Check the target first. In production, confirm interactively or explicitly pass `--allow-production`.

## Examples

Check the stored entry first. Only run the removal if the single address is the entry you intend to delete.

```sh
ackroyd cloud:fastly:acl:list -e staging partners --ip 192.0.2.7
ackroyd cloud:fastly:acl:remove -e staging partners 192.0.2.7
ackroyd cloud:fastly:acl:list -e staging partners --ip 192.0.2.7
```

## If the address still matches

A single IP and a range that contains it are different entries. For example, removing
`192.0.2.7` leaves `192.0.2.0/24` intact. Removing the range affects every address
in it. Check the `ip` and `negated` columns before you decide which entry to change.

For exit code 8, confirm the ACL name and copy the exact stored address or range.
An ACL change takes effect without a new service version.

## Options

| Option | How to use it |
| --- | --- |
| `-p, --project ID` | Cloud project ID. Defaults to the project in the current folder. |
| `-e, --environment NAME` | Environment name. Defaults to the current branch. |
| `--allow-production` | Approve production access without a prompt. Required in production with `-n`. |
| `--format FORMAT` | Choose `text` (default), `csv` or `json` for Ackroyd’s output. |
| `--pipeline` | Show the steps and error handlers without running the command. No arguments needed. |
| `--steps` | Show progress on standard error. |

**Command kind** — `write` · [Exit codes and permissions](../automation.md)

## See also

- [cloud:fastly:acl:list](cloud-fastly-acl-list.md)
- [cloud:fastly:acl:add](cloud-fastly-acl-add.md)
