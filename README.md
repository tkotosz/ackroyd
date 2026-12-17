# Ackroyd

A command-line toolkit for Adobe Commerce on cloud infrastructure: the commands developers keep
needing and the official command-line tools don't give, for people and for the AI agents working
for them. An outbound proxy through an environment, RabbitMQ's admin page, Fastly without handling
its credentials, safe read-only database queries, logs from every node at once, and readable API
Mesh and App Builder logs.

Ackroyd builds on the official `magento-cloud` command line (and, for API Mesh and App Builder,
Adobe's `aio`) and
borrows its login: it has none of its own, and never writes or prints a credential.

> [COMMANDS.md](COMMANDS.md) says what each command was checked against by hand.

Ackroyd is an independent project, not made or endorsed by Adobe. Adobe and Adobe Commerce are
trademarks of Adobe.

## Requirements

- PHP 8.4 or newer, with the curl extension, on the command line.
- `magento-cloud`, logged in (`magento-cloud auth:info`), and `ssh`.
- For the `mesh:` and `appbuilder:` commands: Adobe's `aio`, logged in (`aio login`). Its
  selection (`aio where`) is only read, never changed.

## Install

There is no release yet: until there is, build the phar from source (see "From source").

Download `ackroyd.phar` from the latest release, make it executable and put it on your `PATH`:

```sh
chmod +x ackroyd.phar
mv ackroyd.phar ~/.local/bin/ackroyd
ackroyd --version
ackroyd self-update   # later: replaces it with the latest release
```

The phar checks the PHP version and extensions it needs before anything else.

## Commands

`ackroyd list` shows every command with its kind; `ackroyd help <command>` its arguments, options
and details.
Commands that work on an environment take `-p <project>` and `-e <environment>` as `magento-cloud`
does, and leave them out to use the project and branch of the folder they run in.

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
| `cloud:logs` | read | Logs from every node at once, merged by time, each line prefixed with its node; one log or several, filtered on the server (`--grep`, `--since`, `--level`), rotated files included; `--count` per day; `--follow` (`-f`) until Ctrl+C |
| `cloud:logs:list` | read | The logs every node has, named as `cloud:logs` takes them: size, last change, rotated files |
| `cloud:logs:report` | read | An error report from whichever node has it: message, fields and trace |
| `mesh:logs` | read | What failed in API Mesh over a time (`--since`, `--until`; the last 30 minutes when not given, any time of the last 30 days): the failed calls to the sources by call and status (time taken, 5xx without an answer from the origin, a RayID and `x-request-id`), the errors (a Fastly error page by its title, node and XID) and operations; `--requests` one row per failed call instead (with `--format csv` for a ticket). The log files are read in memory, never written |
| `mesh:logs:request` | read | One API Mesh request by its RayID: its calls to the sources (status, time, `x-request-id`) and its errors |
| `mesh:logs:recent` | read | API Mesh's recent requests: RayID, time, status, level |
| `appbuilder:logs` | read | App Builder (I/O Runtime) activations, newest first: time, action, status, duration, id and a failed one's error; by action (`--action`: its name, `package/action` or a part), time (`--since`, `--until`), failed ones only (`--errors`), how many (`--limit`, 20 unless given, at most 200); `--logs` their log lines instead, oldest first, each led by the action and activation, `--grep <regex>` only the log entries matching (a stack trace kept whole) |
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

The `mesh:` commands take the workspace with `-w` (`-w production`, `-w stage`), the project
holding the mesh with `--project` and the organization with `--org`: each by its name, title or id,
or a part of a name only one of them holds (`--project 'api mesh'`). When not given: the settings
`ACKROYD_ADOBE_PROJECT` and `ACKROYD_ADOBE_ORG`, else what `aio` has selected.

`appbuilder:logs` takes the workspace, project and organization the same way, except that each App
Builder app is a project of its own: without `--project` it is `aio`'s selected one, never
`ACKROYD_ADOBE_PROJECT`. It reads the workspace's I/O Runtime login from the Developer Console with
`aio`'s login, in memory only, as `aio app use` would (without writing it to a `.env`).

Every command takes `--format text|csv|json`. With `csv` or `json` the standard output holds only
the data and every message goes to the error output, so a program reads one and checks the other.

## For agents

- **Kinds:** every command is `read` (changes nothing), `tunnel` (opens network access, changes
  nothing remotely), `write`, or `exec` (runs a command it is given: `cloud:proxy:run`). A risky
  action is always a command of its own (`cloud:fastly:purge` beside `cloud:fastly:vcl`), never an
  option, so an agent's settings can allow commands by their names.
- **`exec` is a shell:** allowing `ackroyd cloud:proxy:run` lets an agent run any command through
  it (`… -- rm -rf ~`). Allow it only as you would allow the commands it runs, or not at all:
  `ACKROYD_ALLOW=read,tunnel` refuses it.
- **Use allowlists, not denylists:** allow `ackroyd cloud:tunnel:list`, `ackroyd cloud:db:query`,
  … by prefix. Options may come before the command's name (`ackroyd -n cloud:fastly:purge`), which
  slips past a denylist.
- **`ACKROYD_ALLOW`:** a comma-separated list of kinds (`read,tunnel`). Any other kind is refused
  before it runs, with exit code 3. A guardrail: the real boundary is the account the agent uses.
- **Production is a separate step:** a command that works on an environment whose type is
  production (the API's word, not the environment's name) asks to confirm in a terminal. Without
  a terminal (an agent, a script, `-n`) it is refused unless `--allow-production` is given. The
  `tunnel`, `exec` and `write` commands that reach an environment have it.

### Exit codes

| Code | Meaning |
|---|---|
| 0 | Done |
| 1 | Failed (the message says why) |
| 2 | Used wrongly: a missing argument, a value of the wrong type, a `--grep` the nodes can't compile |
| 3 | Refused: `ACKROYD_ALLOW` leaves the kind out, or a production environment was not confirmed |
| 4 | Not used (it was "not ported yet") |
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
| `ACKROYD_ALLOW` | The kinds of command that may run (`read,tunnel`); every kind when unset |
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

```sh
composer install
bin/ackroyd list
box compile          # builds build/ackroyd.phar (Box 4.7, https://github.com/box-project/box)
```

[AGENTS.md](AGENTS.md) covers the checks; [ADDING-A-COMMAND.md](ADDING-A-COMMAND.md) how a
command is built.
Ackroyd is built with [Turnout](https://github.com/tkotosz/turnout): each command is a pipeline of
small steps, every error answered.

## License

MIT, see [LICENSE](LICENSE).
