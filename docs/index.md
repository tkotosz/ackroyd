# Ackroyd

Ackroyd helps developers and agents investigate Adobe Commerce on cloud infrastructure.
One command can search all nodes for the same error, check which Fastly rule applies to an IP,
or follow an API Mesh request back to a failing source.

[Install Ackroyd](install.md), then try a read-only command from a cloud project checkout.

```sh
ackroyd cloud:logs:list
```

Look for a log name in the first column and use it with [cloud:logs](logs.md).
For example, to find exceptions from the last hour on staging, run

```sh
ackroyd cloud:logs exception -e staging --since 1h
```

## Choose a task

| I want to… | Start here |
| --- | --- |
| Find the node that has an error report | [Logs and reports](logs.md) |
| Check a recent database change | [Database queries](database.md) |
| Use an environment’s outbound IP or reach RabbitMQ | [Proxies and tunnels](tunnels.md) |
| Compare VCL, check an ACL or purge the cache | [Fastly](fastly.md) |
| Investigate a failed request or activation | [API Mesh and App Builder](adobe.md) |
| Restrict an agent or interpret a failure | [Automation and exit codes](automation.md) |

## Read a command diagram

The diagrams come from the [Turnout viewer](https://github.com/tkotosz/turnout-viewer).
Scroll each diagram to the right to follow the command. The solid blue line carries results
between steps. An error follows the dashed red line past the remaining steps to its handler.
The handler produces an outcome, which can still have a nonzero exit code.
Use `--steps` to see which steps actually ran.

[Source code](https://github.com/tkotosz/ackroyd) ·
[Releases](https://github.com/tkotosz/ackroyd/releases)

Ackroyd is an independent project. Adobe does not make or endorse it.
Adobe and Adobe Commerce are trademarks of Adobe.

```{toctree}
:maxdepth: 2

install
logs
database
tunnels
fastly
adobe
automation
```
