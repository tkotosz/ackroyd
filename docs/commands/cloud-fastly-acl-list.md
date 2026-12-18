# cloud:fastly:acl:list

Check which edge access control lists (ACLs) match an IP address.

```text
ackroyd cloud:fastly:acl:list [options] [ACL]
```

## Examples

List ACLs, inspect one by name, then search every ACL for an address.

```sh
ackroyd cloud:fastly:acl:list -e staging
ackroyd cloud:fastly:acl:list -e staging partners
ackroyd cloud:fastly:acl:list -e staging --ip 192.0.2.7
```

## Does the address match?

With no arguments you get each ACL’s name and entry count for the active version.
Give a name to see the individual entries, comments and timestamps.
With `--ip`, look at `matches` for the result of the entire ACL.

For example, an entry for `192.0.2.0/24` includes `192.0.2.7`. If a negated entry
also covers `192.0.2.7`, the negation wins and the ACL does not match.
Whether that grants or denies access depends on the active VCL. Check the code
that uses this ACL before changing any entries.

## Options

| Option | How to use it |
| --- | --- |
| `-p, --project ID` | Cloud project ID. Defaults to the project in the current folder. |
| `-e, --environment NAME` | Environment name. Defaults to the current branch. |
| `--ip ADDRESS` | Find entries containing one IPv4 or IPv6 address. Add an ACL name to narrow the search. |
| `--format FORMAT` | Choose `text` (default), `csv` or `json` for Ackroyd’s output. |
| `--pipeline` | Show the steps and error handlers without running the command. No arguments needed. |
| `--steps` | Show progress on standard error. |

**Command kind** — `read` · [Exit codes and permissions](../automation.md)

## See also

- [cloud:fastly:vcl](cloud-fastly-vcl.md)
- [cloud:fastly:acl:add](cloud-fastly-acl-add.md)
- [cloud:fastly:acl:remove](cloud-fastly-acl-remove.md)
