# Commands

Every command and where it is. "Skeleton": named, with its kind, input and steps, answering "not
ported yet" (exit code 4). "Built": works, tested on fakes. "Checked": also run by hand on a real
environment (which type, and when).

| Command | Kind | State | Notes |
|---|---|---|---|
| `cloud:proxy:open` | tunnel | Built | Not yet checked on a real environment |
| `cloud:tunnel:list` | read | Built | |
| `cloud:tunnel:close` | tunnel | Built | |
| `self-update` | write | Built | Needs the first release: `.github/workflows/release.yml` attaches `ackroyd.phar` and `ackroyd.phar.sha256` to it |
| `cloud:db:query` | read | Partly built | The statement rules (layer 3) and limits (layer 4) work; the read-only user (layer 1) and the read-only transaction (layer 2) are not ported |
| `cloud:rabbitmq:open` | tunnel | Skeleton | Open: the admin page's host on Pro |
| `cloud:fastly:vcl` | read | Skeleton | `--diff <from>..<to>` |
| `cloud:fastly:purge` | write | Skeleton | |
| `cloud:fastly:acl:list` | read | Skeleton | |
| `cloud:fastly:acl:add` | write | Skeleton | |
| `cloud:fastly:acl:remove` | write | Skeleton | |
| `cloud:logs` | read | Skeleton | Open: log paths on Pro and Starter; `--follow` uses Turnout's streaming reports |
| `cloud:logs:report` | read | Skeleton | |
| `mesh:logs` | read | Skeleton | Open: how to reuse `aio`'s login |
| `appbuilder:logs` | read | Skeleton | Open: how to reuse `aio`'s login |

## Not decided

- **New Relic:** which NerdGraph changes become commands, and which belong in Terraform's New
  Relic provider instead.
- **A read-only database user:** how a project gets one (an endpoint with `ro` privileges on
  Starter, a support request on Pro, the Pro replica).
