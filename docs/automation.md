# Automation and exit codes

## Inspect a command before running it

```{include} ../README.md
:start-after: "### Explore before running a command"
:end-before: "### Permissions"
```

## Restrict an agent

Use `ackroyd list --raw` to check the kind of each command. Set `ACKROYD_ALLOW` to
a comma-separated list. An unset or blank value permits all kinds.

| Kind | Permission |
| --- | --- |
| `read` | Inspect data. Results can contain sensitive information. |
| `tunnel` | Open or close network access. |
| `write` | Change Fastly or replace the installed archive. |
| `exec` | Run an arbitrary local program, including a shell, through a proxy. |

```sh
export ACKROYD_ALLOW=read
ackroyd cloud:logs:list -n -e staging --format json --steps > logs.json
```

Use `--format json` or `--format csv` to separate data on standard output from diagnostics
and step progress on standard error. Protect any redirected files.

Allow specific command prefixes in the agent’s settings. A rule blocking only
`ackroyd cloud:fastly:purge` misses `ackroyd -n cloud:fastly:purge`.
Restrict the account’s permissions too. A process that controls its environment can
change `ACKROYD_ALLOW`.

## Production confirmation

Opening a proxy or RabbitMQ tunnel, running through a proxy and changing Fastly require
confirmation when the API reports a production environment. An interactive run can prompt.
A non-interactive run (`-n`) needs explicit `--allow-production` in production.
The flag does not grant a kind excluded by policy.

## Exit codes

`cloud:proxy:run` passes through the program’s own exit code after running it.

```{include} ../README.md
:start-after: "### Exit codes"
:end-before: "## Database safety"
```

## Settings

```{include} ../README.md
:start-after: "## Settings"
:end-before: "## From source"
```
