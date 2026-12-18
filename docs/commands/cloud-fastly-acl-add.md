# cloud:fastly:acl:add

Add an address or CIDR range to an existing edge ACL.

```text
ackroyd cloud:fastly:acl:add [options] ACL IP
```

**Changes Fastly immediately.** Check the target first. In production, confirm interactively or explicitly pass `--allow-production`.

## Examples

Replace `partners` and the example address with the intended ACL and IP.
Check existing matches before adding an entry.

```sh
ackroyd cloud:fastly:acl:list -e staging partners --ip 192.0.2.7
ackroyd cloud:fastly:acl:add -e staging partners 192.0.2.7 --comment 'Integration test'
ackroyd cloud:fastly:acl:list -e staging partners --ip 192.0.2.7
```

## Verify the change

The first argument is the ACL name. The second can be a single IPv4 or IPv6 address
or an entire range, such as `192.0.2.0/24`. Use the narrowest entry that meets your need.
Changes apply without activating a new version. Adding the same entry again has no effect.

If the address still fails to match, check for a negated entry. A warning about an
unused ACL means the active VCL never checks that list. Verify the VCL before
adding more entries.

## Options

| Option | How to use it |
| --- | --- |
| `-p, --project ID` | Cloud project ID. Defaults to the project in the current folder. |
| `-e, --environment NAME` | Environment name. Defaults to the current branch. |
| `--comment TEXT` | Store a reason with the entry. Avoid secrets in the comment. |
| `--allow-production` | Approve production access without a prompt. Required in production with `-n`. |
| `--format FORMAT` | Choose `text` (default), `csv` or `json` for Ackroyd’s output. |
| `--pipeline` | Show the steps and error handlers without running the command. No arguments needed. |
| `--steps` | Show progress on standard error. |

**Command kind** — `write` · [Exit codes and permissions](../automation.md)

## See also

- [cloud:fastly:acl:list](cloud-fastly-acl-list.md)
- [cloud:fastly:acl:remove](cloud-fastly-acl-remove.md)
