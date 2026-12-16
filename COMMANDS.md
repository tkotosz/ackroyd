# Commands

Every command and where it is. "Skeleton": named, with its kind, input and steps, answering "not
ported yet" (exit code 4). "Built": works, tested on fakes. "Checked": also run by hand on a real
environment (which type, and when).

| Command | Kind | State | Notes |
|---|---|---|---|
| `cloud:proxy:open` | tunnel | Checked | Checked by hand on a Pro staging environment (nodes 1, 2 and 3: each its own outbound IP, shown as `egress`; a re-run using the open proxy again; `--port 1080`), 2026-12-15. A production environment (by its type) is confirmed in a terminal, or needs `--allow-production` |
| `cloud:proxy:run` | exec | Checked | Checked by hand on a Pro staging environment (node 3: the command saw the node's outbound IP; an exit code passed through), 2026-12-15; Ctrl+C checked on the fakes (the command ends, the proxy is closed, exit code 130) |
| `cloud:tunnel:list` | read | Checked | Checked by hand with proxy and RabbitMQ tunnels on Pro staging and integration, 2026-12-15 |
| `cloud:tunnel:close` | tunnel | Checked | Checked by hand (one id, `--all`, an unknown id), 2026-12-15: no `ssh` left running |
| `self-update` | write | Built | Needs the first release: `.github/workflows/release.yml` attaches `ackroyd.phar` and `ackroyd.phar.sha256` to it |
| `cloud:db:query` | read | Partly built | The statement rules (layer 3) and limits (layer 4) work; the read-only user (layer 1) and the read-only transaction (layer 2) are not ported |
| `cloud:rabbitmq:open` | tunnel | Checked | Checked by hand on a Pro staging environment (nodes 1 and 2, a free and a fixed port, a re-run using the open tunnel again) and an integration environment (`--browser` too), 2026-12-15. The relationship's host is `localhost` on a Pro node, `rabbitmq.internal` on an integration environment; its user there is not an administrator (`policymaker`). A production environment (by its type) is confirmed in a terminal, or needs `--allow-production` |
| `cloud:fastly:vcl` | read | Checked | Checked by hand on a Pro staging environment, 2026-12-15: the VCL byte for byte what Fastly's API gives, `--sub`, `--snippets` (92, dynamic ones read on their own), `--diff=-2..-1`; an integration environment has no Fastly (exit 8). Fastly's API answers 404 to negative versions, so they are resolved from the version list. The credentials: `CONFIG__DEFAULT__SYSTEM__FULL_PAGE_CACHE__FASTLY__FASTLY_SERVICE_ID` / `…_API_KEY`, else `/mnt/shared/fastly_tokens.txt` |
| `cloud:fastly:versions` | read | Checked | Checked by hand on a Pro staging environment, 2026-12-15 |
| `cloud:fastly:purge` | write | Skeleton | |
| `cloud:fastly:acl:list` | read | Checked | Checked by hand on Pro staging environments, 2026-12-16: every ACL with its entry count, one ACL's entries, an unknown ACL (exit 8, its ACLs named), `--ip` inside and just past a /21, `--format json`; an integration environment has no Fastly (exit 8). ACLs belong to a version (`/version/<n>/acl`), their entries don't (`/acl/<id>/entries`, live at once). Fastly gives `negated` as `"0"`/`"1"` and `subnet` as a number or null; it pages entries by `per_page` and `page` (checked by hand), all pages are read, and a page adding no entry ends the reading. Negated entries win over the others (Fastly's VCL reference), so `--ip` says for each ACL whether `client.ip ~ <acl>` would match |
| `cloud:fastly:acl:add` | write | Skeleton | |
| `cloud:fastly:acl:remove` | write | Skeleton | |
| `cloud:logs` | read | Checked | Checked by hand on a Pro staging environment (3 nodes) and an integration one, 2026-12-15: merged by time, `--level`, `--grep`, `--since` reaching rotated files, platform logs; the same last entry as reading the file there. What the project showed: on Pro each node has its own `~/var/log` (`HOME` is `/app/<project>_<env>`, `var` an NFS mount of its own per node) and its platform logs in `/var/log/platform/<project>_<env>/` (access, error, cron, php.access, deploy, post_deploy, …); integration has one node, `/app/var/log`, and its platform logs in `/var/log`. Nodes: `ssh --all --pipe`, Pro's prefixed `1.` to `3.`. Pro nodes have gawk, integration ones mawk (the script is POSIX awk; the tests run it under both). Only logs can be read: a name, `platform/<name>`, a `.log` under `var/log/` or `/var/log/` (never `app/etc/env.php` or a token file); a `--grep` the nodes' awk cannot compile is refused (exit 2). Rotated files are `<log>.1`, then `<log>.N.gz`, all UTC. `--follow` checked by hand on both (new entries of 3 nodes as they came, Ctrl+C: exit 130): each node runs `tail -F` with a tick every 2 seconds, so the remote read ends within a tick of Ackroyd stopping it; locally the `magento-cloud ssh` runs in a process group of its own (`setsid`), ended as a whole. A follow every node ends on its own before Ctrl+C (or none starts) fails with exit 6 and each node's reason. Several logs and `--count` checked by hand on staging and integration, 2026-12-15: a log a node lacks is warned about, one no node has too (only when none of them exists is it not found, exit 8); counted on the node, so only the numbers travel. Integration keeps no rotated files (staging up to a year for some logs) |
| `cloud:logs:list` | read | Checked | Checked by hand on staging and integration, 2026-12-15: every `.log` under `var/log` (nested ones named `var/log/<path>.log`) and in the platform's log folder (`/var/log/platform/<project>_<env>/` on Pro, `/var/log` on integration), rotated `.N` / `.N.gz` files folded into their log; a log with only rotated files is left out (`cloud:logs` reads the current file) |
| `cloud:logs:report` | read | Checked | Checked by hand on a Pro staging environment, 2026-12-15. Reports are `var/report/<first two characters>/<id>`, the same on every Pro node; newer ones start with a `<?php exit; ?>` line before the JSON |
| `mesh:logs` | read | Skeleton | Open: how to reuse `aio`'s login |
| `appbuilder:logs` | read | Skeleton | Open: how to reuse `aio`'s login |

## Not decided

- **New Relic:** which NerdGraph changes become commands, and which belong in Terraform's New
  Relic provider instead.
- **A read-only database user:** how a project gets one (an endpoint with `ro` privileges on
  Starter, a support request on Pro, the Pro replica).
