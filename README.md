# Ackroyd

[![License](https://img.shields.io/github/license/tkotosz/ackroyd)](LICENSE)
[![Latest release](https://img.shields.io/github/v/release/tkotosz/ackroyd)](https://github.com/tkotosz/ackroyd/releases/latest)
[![Documentation](https://readthedocs.org/projects/ackroyd/badge/?version=latest)](https://ackroyd.readthedocs.io/en/latest/)
[![CI](https://github.com/tkotosz/ackroyd/actions/workflows/ci.yml/badge.svg)](https://github.com/tkotosz/ackroyd/actions/workflows/ci.yml)

Ackroyd is a command-line toolkit for developers and AI agents working with Adobe Commerce on
cloud infrastructure. Run a command through an environment’s outbound proxy, open RabbitMQ’s
admin page, inspect Fastly, query a database or read logs from every node at once. You can also
trace API Mesh failures and search App Builder activation logs.

Ackroyd uses your existing logins. It keeps service credentials in memory for the current run.
Only `cloud:rabbitmq:open --show-login` prints a service login. Logs and query results can contain
sensitive information, so check them before sharing.

The [command reference](https://ackroyd.readthedocs.io/en/latest/) includes examples, options and troubleshooting guides.
[COMMANDS.md](COMMANDS.md) records how each command was tested.

Ackroyd is an independent project. Adobe does not make or endorse it. Adobe and Adobe Commerce are
trademarks of Adobe.

## Requirements

- PHP 8.4 or newer on the command line with the curl and Phar extensions.
- For cloud environments, install `magento-cloud` and `ssh`. Check your login with
  `magento-cloud auth:info`.
- For API Mesh and App Builder, install Adobe’s `aio` and run `aio login`. Ackroyd reads your
  selection (`aio where`) without changing it.

## Install

```sh
curl -fsSLO https://github.com/tkotosz/ackroyd/releases/latest/download/ackroyd.phar
curl -fsSLO https://github.com/tkotosz/ackroyd/releases/latest/download/ackroyd.phar.sha256
shasum -a 256 -c ackroyd.phar.sha256
chmod +x ackroyd.phar
sudo mv ackroyd.phar /usr/local/bin/ackroyd
```

Continue only if the check says `ackroyd.phar: OK`. To update, run `sudo ackroyd self-update`: it
checks the new phar's checksum before replacing the old one. You can also
[build from source](#from-source).

## Commands

Use `ackroyd list --raw` for the complete list, including nested commands and their kinds.
Run `ackroyd help <command>` for arguments and options. To inspect a command’s steps and error
handlers without running it, use `ackroyd cloud:db:query --pipeline`. This works for every
Ackroyd command, even when you omit required arguments.

Commands that target a cloud environment
accept `-p <project>` and `-e <environment>`. Omit them to use the current directory’s project
and branch.

| Command | Kind | What it does |
|---|---|---|
| `cloud:proxy:open` | tunnel | A SOCKS proxy through an environment, in the background, on a free (or `--port`) local port, with its egress IP; run again, it uses the open proxy again |
| `cloud:proxy:run` | exec | Runs a command with a proxy through an environment in `ALL_PROXY`, closes the proxy, exits with the command's exit code |
| `cloud:rabbitmq:open` | tunnel | RabbitMQ's admin page forwarded to a local port, its login checked (printed with `--show-login`); run again, it uses the open tunnel again |
| `cloud:tunnel:list` | read | The tunnels Ackroyd started, and whether each is up |
| `cloud:tunnel:close` | tunnel | Closes one tunnel, or all of them |
| `cloud:fastly:vcl` | read | The generated VCL of the active (or `--fastly-version`) version, one subroutine (`--sub`), its snippets written to a folder (`--snippets`), or a diff between versions (`--diff`) |
| `cloud:fastly:versions` | read | The Fastly service's latest versions: active, locked, updated, comment |
| `cloud:fastly:purge` | write | Purges one URL (`--url`, only on one of the service's domains; it runs through the service's VCL, which may refuse it), one surrogate key (`--key`), or everything (`--all`): a hard purge; `--soft` marks a URL's or key's objects stale instead, as the Magento admin's soft purge does |
| `cloud:fastly:acl:list` | read | The active version's edge ACLs with how many entries each has, one ACL's entries (`<acl>`), or the entries holding an IP and whether each ACL matches it (`--ip`, ranges and negated entries included) |
| `cloud:fastly:acl:add` | write | Adds an IP or range to an edge ACL (`--comment` kept with it), live at once without a new version; nothing when it is already there; a warning when the VCL never checks that ACL |
| `cloud:fastly:acl:remove` | write | Removes the entry of exactly that IP or range from an edge ACL, live at once |
| `cloud:db:query` | read | One read-only statement on the replica (else the primary; `--primary` for rows written a moment ago), its rows as a table (see "Database safety"): `--rows` the `LIMIT` added when it has none, `--seconds` its time limit; `-` as the statement reads it from the standard input |
| `cloud:logs` | read | Logs from every node at once, merged by time, each line prefixed with its node; one log, several, or every Magento one when none is named, filtered on the server (`--grep`, `--since`, `--until`, `--level`), rotated files included; `--count` per day, hour or minute; `--follow` (`-f`) until Ctrl+C |
| `cloud:logs:list` | read | The logs every node has, named as `cloud:logs` takes them: size, last change, rotated files |
| `cloud:logs:report` | read | An error report from whichever node has it: message, fields and trace |
| `cloud:deploys` | read | An environment's latest deploys (pushes, redeploys, variable changes): when, result, build and deploy time; `--failed` |
| `cloud:deploys:log` | read | A deploy's log (the latest's when no id is given): its last lines, result, time and commits |
| `mesh:logs` | read | Summarize failed source calls, errors and operations in the last 30 minutes. Use `--since` and `--until` within the last 30 days, or `--requests` for individual failures. Logs stay in memory |
| `mesh:logs:request` | read | One API Mesh request by its RayID: its calls to the sources (status, time, `x-request-id`) and its errors |
| `mesh:logs:recent` | read | API Mesh's recent requests: RayID, time, status, level |
| `appbuilder:logs` | read | List App Builder activations by action, time and failure status, or search their logs. See [API Mesh and App Builder](#api-mesh-and-app-builder) |
| `self-update` | write | Replaces the phar with the latest release |

```text
$ ackroyd cloud:proxy:open -p abcdefghijk12 -e staging
 ---------- ------- --------------- ------------- ------- --------------------------- -------------
  id         kind    project         environment   port    proxy                       egress
 ---------- ------- --------------- ------------- ------- --------------------------- -------------
  9e931ba5   proxy   abcdefghijk12   staging       41080   socks5h://127.0.0.1:41080   203.0.113.7
 ---------- ------- --------------- ------------- ------- --------------------------- -------------

 ! [NOTE] A SOCKS proxy on 127.0.0.1:41080, through …
 !        Point a tool at it: export ALL_PROXY=socks5h://127.0.0.1:41080 NO_PROXY=localhost,127.0.0.1
 !        (curl, PHP, git and Python read ALL_PROXY; Node's fetch does not)
 !        Close it with: ackroyd cloud:tunnel:close 9e931ba5

$ ackroyd cloud:proxy:run -p abcdefghijk12 -e staging -- curl -s https://api.ipify.org
203.0.113.7
 ! [NOTE] Ran curl -s https://api.ipify.org through … (egress IP 203.0.113.7), with
 !        ALL_PROXY=socks5h://127.0.0.1:43517: exit code 0.
 !        The proxy is closed.
```

The egress IP is asked through the proxy from `ACKROYD_IP_CHECK_URL` (a page that answers with the
caller's IP); when that fails, a warning says so and the proxy is used anyway.

### API Mesh and App Builder

Use `--org`, `--project` and `-w` to select an organization, project and workspace. Each accepts
a name, title, ID or unique part of a name or title. Both command groups use `ACKROYD_ADOBE_ORG`
when you omit `--org`. Mesh also uses `ACKROYD_ADOBE_PROJECT` when you omit `--project`.
App Builder ignores that setting because each app has its own project. For any remaining choices,
Ackroyd uses the selection shown by `aio where`.

```sh
ackroyd mesh:logs --project 'API Mesh' -w stage --since 2h --requests --format csv
ackroyd appbuilder:logs --project 'Shop API' -w Development --errors --since 2h
ackroyd appbuilder:logs --project 'Shop API' -w Development --grep 'timeout|failed'
```

Mesh logs are sampled. The most recent minute is unavailable, and a missing RayID does not
prove that a request never ran.

App Builder reads the workspace’s Runtime login from the Developer Console without writing a
`.env` file. It returns the latest 20 activations by default. Set `--limit` to a value from 1 to
200. With `--errors`, Ackroyd searches up to 1,000 recent activations for failures. Narrow the
search with `--action`, `--since` or `--until` to look further back. Use `--logs` for log entries
in activation order, oldest first. `--grep` implies `--logs` and applies a case-insensitive PCRE
pattern to whole entries, so a matching stack trace stays together.

### Output

Ackroyd commands accept `--format text`, `--format csv` and `--format json`. For CSV and JSON,
Ackroyd sends data to standard output and diagnostics to standard error. Use `--steps` to follow
the command’s progress on standard error.

## For agents

### Explore before running a command

Run `ackroyd` or `ackroyd help` for a quick guide. Use these commands to discover
the available actions and inspect one without connecting to a cloud environment.

```sh
ackroyd list --raw
ackroyd cloud:db:query --help
ackroyd cloud:db:query --pipeline
```

`--help` explains the inputs. `--pipeline` shows the steps, possible errors and handlers.
Neither runs the query. Once you have confirmed the target and permission to proceed,
run the command with `--steps` to see timings on standard error while keeping JSON on
standard output.

```sh
ackroyd cloud:db:query -e staging --format json --steps 'SELECT store_id, code FROM store'
```

### Permissions

- **Kinds:** every command is `read` (changes nothing), `tunnel` (opens network access, changes
  nothing remotely), `write`, or `exec` (runs a command it is given: `cloud:proxy:run`). A risky
  action is always a command of its own (`cloud:fastly:purge` beside `cloud:fastly:vcl`), never an
  option, so an agent's settings can allow commands by their names.
- **Arbitrary commands** can run through `cloud:proxy:run`, including a shell. Grant `exec`
  only to agents that may run any local program. Set `ACKROYD_ALLOW=read,tunnel` to exclude it
  and all write commands.
- **Use allowlists, not denylists:** allow `ackroyd cloud:tunnel:list`, `ackroyd cloud:db:query`,
  … by prefix. Options may come before the command's name (`ackroyd -n cloud:fastly:purge`), which
  slips past a denylist.
- **`ACKROYD_ALLOW`:** a comma-separated list of kinds (`read,tunnel`). Any other kind is refused
  before it runs, with exit code 3. A guardrail: the real boundary is the account the agent uses.
- **Production confirmation** applies to opening proxies and RabbitMQ tunnels, running a
  command through a proxy and changing Fastly. Ackroyd checks the environment type reported by
  the API. In production, confirm in a terminal or pass `--allow-production`. Non-interactive
  runs (`-n`) require the flag in production.

### Exit codes

| Code | Meaning |
|---|---|
| 0 | Done |
| 1 | Failed (the message says why) |
| 2 | Used wrongly: a missing argument, a value of the wrong type, an invalid `--grep` pattern |
| 3 | Refused: `ACKROYD_ALLOW` leaves the kind out, or a production environment was not confirmed |
| 4 | Reserved |
| 5 | `magento-cloud`, `ssh` or `aio` is not installed or not on the `PATH` |
| 6 | `magento-cloud` failed: not logged in, no such project or environment; every node of a `--follow` ended |
| 7 | A tunnel could not be opened or closed, or what it leads to didn't answer (RabbitMQ's login) |
| 8 | Not found (a tunnel's id, an environment's RabbitMQ, Fastly or database, a Fastly version, subroutine, ACL or ACL entry, a URL's host among the Fastly service's domains, a log, an error report; an Adobe organization, project or workspace, a workspace's mesh or I/O Runtime namespace, a mesh request, an App Builder action) |
| 9 | The database statement breaks a rule of `cloud:db:query`, or the read-only transaction refused it |
| 10 | `self-update` could not update the phar |
| 11 | Fastly's API failed: the token rejected, no such version, a change refused |
| 12 | `aio` or Adobe's APIs failed: not logged in (or the login expired), the login refused, no answer |
| 130 | Stopped with Ctrl+C |

## Database safety

`cloud:db:query` runs one statement, on the environment over SSH, through four layers:

1. **The replica, when there is one** (the `database-slave` relationship, else `database`), so a
   heavy read doesn't slow the primary. It can be a moment behind the primary: `--primary` reads
   `database` instead, for rows written a moment ago. The replica is no guarantee: on a Pro cluster
   it is another node of the same Galera cluster, with the same user and every privilege on the
   database, so it would take a write. A read-only database user would be the real guarantee; the
   environments give the application's user only.
2. **A read-only transaction** around the statement, rolled back. MariaDB refuses any write in it,
   one hidden in a stored function too: that is exit code 9, as a rule's refusal is.
3. **The rules:** exactly one statement (quotes and comments understood), one that only reads
   (`SELECT`, `SHOW`, `DESCRIBE`, `EXPLAIN`, `WITH … SELECT`), with nothing that writes anywhere in
   it, no `INTO OUTFILE`, `FOR UPDATE`, `GET_LOCK()`, `SLEEP()` and the like, and no `/*! … */`
   comments (MariaDB runs what is in them).
4. **The server protected:** a time limit on the statement (`--seconds`, 30 by default) and a
   `LIMIT` added to a `SELECT` that has none (`--rows`, 100 by default).

The statement is run by PHP on the node (PDO), not by the `mysql` client: there are no client
commands (`\!`, `\.`), and multi-statements are off, so the server runs one statement at most. The
database login is read there, from the environment's relationships, and never leaves the node.

A long statement, or one with quotes a shell would change, can be piped in: `-` as the statement
reads it from the standard input, under the same rules.

```sh
ackroyd cloud:db:query - < orders.sql
```

Rows are printed, never stored. A NULL is an empty cell in the table; `--format json` tells it
from an empty string.

## Settings

All optional, read from the environment:

| Variable | What |
|---|---|
| `ACKROYD_ALLOW` | The kinds of command that may run (`read,tunnel`); every kind when unset or blank |
| `ACKROYD_HOME` | Ackroyd's own folder; `~/.ackroyd` when unset |
| `ACKROYD_MAGENTO_CLOUD` | The `magento-cloud` to run; found on the `PATH` when unset |
| `ACKROYD_SSH` | The `ssh` to run; found on the `PATH` when unset |
| `ACKROYD_IP_CHECK_URL` | The page asked for the egress IP through a proxy; `https://api.ipify.org` when unset |
| `ACKROYD_BROWSER` | The program `--browser` opens a page with; `open` on macOS, `xdg-open` elsewhere, when unset |
| `ACKROYD_AIO` | The `aio` to run (its folder is put first on the `PATH`, for the `node` nvm keeps there); found on the `PATH` when unset |
| `ACKROYD_ADOBE_ORG` | The Adobe organization (name or id) when `--org` is not given; `aio`'s selected one when unset |
| `ACKROYD_ADOBE_PROJECT` | The project holding the API Mesh (name, title or id) when `--project` is not given; `aio`'s selected one when unset |
| `ACKROYD_MESH_API_KEY` | The API key API Mesh's admin API is called with; the one of `aio`'s API Mesh plugin when unset |

Ackroyd writes only to its own folder (the tunnels it started, in `tunnels/`), to a folder you
name with an option (`cloud:fastly:vcl --snippets <folder>`), and to the phar itself on
`self-update`.

## From source

From a checkout, use Composer to install dependencies. To build the phar, install
[Box 4.7.1](https://github.com/box-project/box/releases/tag/4.7.1) as well.

```sh
composer install
bin/ackroyd list --raw
box compile --no-interaction
php build/ackroyd.phar --version
```

[AGENTS.md](AGENTS.md) covers the checks; [ADDING-A-COMMAND.md](ADDING-A-COMMAND.md) how a
command is built.
Ackroyd is built with [Turnout](https://github.com/tkotosz/turnout): each command is a pipeline of
small steps, every error answered.

## License

MIT, see [LICENSE](LICENSE).
