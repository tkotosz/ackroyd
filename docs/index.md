# Ackroyd command reference

Ackroyd is a command-line toolkit for Adobe Commerce on cloud infrastructure.
[Install Ackroyd](install.md) and check your login before your first command.

Choose a command below for examples, options and help interpreting the result.
For a list in your terminal, run `ackroyd list --raw`. For help with a specific command,
try `ackroyd help cloud:logs`.

To see what a command would do, use `--pipeline`. For example, you can inspect the database
checks without supplying SQL or connecting to an environment.

```sh
ackroyd cloud:db:query --pipeline
```

Read the steps in order. A ✗ marks a possible error and ⚡ marks a step that can throw an
exception. The `answered:` line pairs each error with its handler. For example, a missing
database goes to `ReportNoDatabase`. Use `--steps` during a real run to see which steps
executed and how long each took.

## Cloud logs

| Command | When to use it |
| --- | --- |
| [cloud:logs:list](commands/cloud-logs-list.md) | Find the log names available on an environment and how far back their rotated files go. |
| [cloud:logs](commands/cloud-logs.md) | Search logs across nodes (every Magento log when none is named), count matches or watch new entries arrive. |
| [cloud:logs:report](commands/cloud-logs-report.md) | Look up the error log record number shown on a storefront error page. |
## Deploys

| Command | When to use it |
| --- | --- |
| [cloud:deploys](commands/cloud-deploys.md) | Check when an environment was last deployed, what it was and whether it failed. |
| [cloud:deploys:log](commands/cloud-deploys-log.md) | Read why a deploy failed: the end of its log, its result and its commits. |
## Database

| Command | When to use it |
| --- | --- |
| [cloud:db:query](commands/cloud-db-query.md) | Run one read-only SQL statement and print the rows. |
## Proxies and tunnels

| Command | When to use it |
| --- | --- |
| [cloud:proxy:open](commands/cloud-proxy-open.md) | Keep a SOCKS proxy open for several requests through an environment’s outbound IP. |
| [cloud:proxy:run](commands/cloud-proxy-run.md) | Run one local program through a temporary proxy and close the connection when it exits. |
| [cloud:rabbitmq:open](commands/cloud-rabbitmq-open.md) | Reach the RabbitMQ management page in a local browser through an SSH tunnel. |
| [cloud:tunnel:list](commands/cloud-tunnel-list.md) | Find the local port and ID of a proxy or RabbitMQ tunnel started by Ackroyd. |
| [cloud:tunnel:close](commands/cloud-tunnel-close.md) | Close one recorded tunnel by ID or close every tunnel Ackroyd manages. |
## Fastly

| Command | When to use it |
| --- | --- |
| [cloud:fastly:versions](commands/cloud-fastly-versions.md) | Find the active Fastly version and compare it with recent edits. |
| [cloud:fastly:vcl](commands/cloud-fastly-vcl.md) | Read generated VCL, inspect one subroutine, save snippets or compare two versions. |
| [cloud:fastly:acl:list](commands/cloud-fastly-acl-list.md) | Check which edge access control lists (ACLs) match an IP address. |
| [cloud:fastly:acl:add](commands/cloud-fastly-acl-add.md) | Add an address or CIDR range to an existing edge ACL. |
| [cloud:fastly:acl:remove](commands/cloud-fastly-acl-remove.md) | Remove the exact address or CIDR range stored in an edge ACL. |
| [cloud:fastly:purge](commands/cloud-fastly-purge.md) | Invalidate cached content by URL or surrogate key, or clear the entire service cache. |
## API Mesh and App Builder

| Command | When to use it |
| --- | --- |
| [mesh:logs](commands/mesh-logs.md) | Find the most frequent source failures in API Mesh over a time window. |
| [mesh:logs:recent](commands/mesh-logs-recent.md) | Find the RayID for a recent API Mesh request when you only know the approximate time. |
| [mesh:logs:request](commands/mesh-logs-request.md) | Trace one API Mesh request through the calls it made to upstream sources. |
| [appbuilder:logs](commands/appbuilder-logs.md) | Find failed App Builder activations or search their log entries for a pattern. |
## Maintenance

| Command | When to use it |
| --- | --- |
| [self-update](commands/self-update.md) | Replace the installed Ackroyd PHAR with the latest verified release. |

## Guides

- [Search logs across nodes and find an error report](logs.md)
- [Understand read-only queries and limits](database.md)
- [Choose between a one-off proxy and a persistent tunnel](tunnels.md)
- [Check Fastly configuration before changing it](fastly.md)
- [Follow failures across API Mesh and App Builder](adobe.md)
- [Set permissions and look up exit codes](automation.md)

[Source code](https://github.com/tkotosz/ackroyd) ·
[Releases](https://github.com/tkotosz/ackroyd/releases)

Ackroyd is an independent project. Adobe does not make or endorse it.
Adobe and Adobe Commerce are trademarks of Adobe.

```{toctree}
:hidden:
:maxdepth: 1
:caption: Get started

install
```

```{toctree}
:hidden:
:maxdepth: 1
:caption: Cloud logs

commands/cloud-logs-list
commands/cloud-logs
commands/cloud-logs-report
```

```{toctree}
:hidden:
:maxdepth: 1
:caption: Deploys

commands/cloud-deploys
commands/cloud-deploys-log
```

```{toctree}
:hidden:
:maxdepth: 1
:caption: Database

commands/cloud-db-query
```

```{toctree}
:hidden:
:maxdepth: 1
:caption: Proxies and tunnels

commands/cloud-proxy-open
commands/cloud-proxy-run
commands/cloud-rabbitmq-open
commands/cloud-tunnel-list
commands/cloud-tunnel-close
```

```{toctree}
:hidden:
:maxdepth: 1
:caption: Fastly

commands/cloud-fastly-versions
commands/cloud-fastly-vcl
commands/cloud-fastly-acl-list
commands/cloud-fastly-acl-add
commands/cloud-fastly-acl-remove
commands/cloud-fastly-purge
```

```{toctree}
:hidden:
:maxdepth: 1
:caption: API Mesh and App Builder

commands/mesh-logs
commands/mesh-logs-recent
commands/mesh-logs-request
commands/appbuilder-logs
```

```{toctree}
:hidden:
:maxdepth: 1
:caption: Maintenance

commands/self-update
```

```{toctree}
:hidden:
:maxdepth: 1
:caption: Guides

logs
database
tunnels
fastly
adobe
automation
```
