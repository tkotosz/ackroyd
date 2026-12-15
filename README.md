# Ackroyd

A command-line toolkit for Adobe Commerce on cloud infrastructure: the commands developers keep
needing and the official command-line tools don't give, for people and for the AI agents working
for them. An outbound proxy through an environment, RabbitMQ's admin page, Fastly without handling
its credentials, safe read-only database queries, logs from every node at once, and readable API
Mesh and App Builder logs.

Ackroyd builds on the official `magento-cloud` command line and borrows its login: it has none of
its own, and never writes or prints a credential.

> **Status:** a skeleton. `cloud:proxy:open`, `cloud:proxy:run`, `cloud:rabbitmq:open`,
> `cloud:tunnel:list`, `cloud:tunnel:close`, `cloud:fastly:vcl`, `cloud:fastly:versions`,
> `cloud:logs`, `cloud:logs:list`, `cloud:logs:report` and `self-update` work; `cloud:db:query`
> checks statements but doesn't run them yet; every other command is named, with its options, and
> answers "not ported yet". [COMMANDS.md](COMMANDS.md) says where each one is.

Ackroyd is an independent project, not made or endorsed by Adobe. Adobe and Adobe Commerce are
trademarks of Adobe.

## Requirements

- PHP 8.4 or newer, on the command line (on Windows: in WSL, see below).
- `magento-cloud`, logged in (`magento-cloud auth:info`), and `ssh`.

## Install

Download `ackroyd.phar` from the latest release, make it executable and put it on your `PATH`:

```sh
chmod +x ackroyd.phar
mv ackroyd.phar ~/.local/bin/ackroyd
ackroyd --version
ackroyd self-update   # later: replaces it with the latest release
```

The phar checks the PHP version and extensions it needs before anything else.

## Commands

`ackroyd list` shows every command with its kind; `ackroyd help <command>` its arguments and options.
Commands that work on an environment take `-p <project>` and `-e <environment>` as `magento-cloud`
does, and leave them out to use the project and branch of the folder they run in.

| Command | Kind | What it does |
|---|---|---|
| `cloud:proxy:open` | tunnel | A SOCKS proxy through an environment, in the background, on a free (or `--port`) local port, with its egress IP; run again, it uses the open proxy again |
| `cloud:proxy:run` | exec | Runs a command with a proxy through an environment in `ALL_PROXY`, closes the proxy, exits with the command's exit code |
| `cloud:rabbitmq:open` | tunnel | RabbitMQ's admin page forwarded to a local port, its login checked (printed with `--show-login`); run again, it uses the open tunnel again |
| `cloud:tunnel:list` | read | The tunnels Ackroyd started, and whether each is up |
| `cloud:tunnel:close` | tunnel | Closes one tunnel, or all of them |
| `cloud:fastly:vcl` | read | The generated VCL of the active (or `--fastly-version`) version, one subroutine (`--sub`), its snippets written to a folder (`--snippets`: give an empty one, files already there are overwritten or left), or Fastly's diff between versions (`--diff`); a negative version counts back from the latest |
| `cloud:fastly:versions` | read | The Fastly service's latest versions: active, locked, updated, comment |
| `cloud:fastly:purge` | write | Purges a URL, a surrogate key, or everything |
| `cloud:fastly:acl:list` | read | An edge ACL's entries |
| `cloud:fastly:acl:add`, `…:remove` | write | Adds or removes an IP or range |
| `cloud:db:query` | read | One read-only statement (see "Database safety") |
| `cloud:logs` | read | Logs from every node at once, merged by time, each line prefixed with its node (and its log, when several are given: `cloud:logs exception graphql_exception system`); whole entries (a stack trace stays with its message) filtered on the server by `--grep`, `--since`, `--level`; rotated and .gz files read when `--since` reaches them; the last `--lines`; `--count` gives how many matched a day instead; `--follow` (`-f`) then prints every node's new entries as they come, until Ctrl+C (exit 6 when every node ends before that). Reads only logs: a name, `platform/<name>`, or a `.log` file under `var/log/` or `/var/log/` |
| `cloud:logs:list` | read | The logs every node has, named as `cloud:logs` takes them, the latest changed first: nodes, size, last change, rotated files and how far back they go |
| `cloud:logs:report` | read | An error report, from whichever node has it, its JSON shown as message, fields and trace |
| `mesh:logs` | read | API Mesh requests (edge meshes) |
| `appbuilder:logs` | read | App Builder (I/O Runtime) activations |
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
  tunnel commands have it; the `write` commands will.

### Exit codes

| Code | Meaning |
|---|---|
| 0 | Done |
| 1 | Failed (the message says why) |
| 2 | Used wrongly: a missing argument, a value of the wrong type |
| 3 | Refused: `ACKROYD_ALLOW` leaves the kind out, or a production environment was not confirmed |
| 4 | Not ported yet |
| 5 | `magento-cloud` or `ssh` is not installed or not on the `PATH` |
| 6 | `magento-cloud` failed: not logged in, no such project or environment |
| 7 | A tunnel could not be opened or closed, or what it leads to didn't answer (RabbitMQ's login) |
| 8 | Not found (a tunnel's id, an environment's RabbitMQ or Fastly, a Fastly version or subroutine) |
| 9 | The database statement breaks a rule of `cloud:db:query` |
| 10 | `self-update` could not update the phar |
| 11 | Fastly's API failed: the token rejected, no such version |
| 130 | Stopped with Ctrl+C |

## Database safety

`cloud:db:query` runs one statement, through four layers:

1. **A read-only database user**, when the environment has one (a replica first). The only real
   guarantee.
2. **A read-only transaction** around the statement, rolled back.
3. **The rules:** exactly one statement (quotes and comments understood), one that only reads
   (`SELECT`, `SHOW`, `DESCRIBE`, `EXPLAIN`, `WITH … SELECT`), with nothing that writes anywhere in
   it, no `INTO OUTFILE`, `FOR UPDATE`, `GET_LOCK()`, `SLEEP()` and the like, and no `/*! … */`
   comments (MariaDB runs what is in them).
4. **The server protected:** a time limit on the statement (`--seconds`, 30 by default) and a
   `LIMIT` added to a `SELECT` that has none (`--rows`, 100 by default).

Rows are printed only; they are written to a file only when an option asks for it.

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

Ackroyd writes only to its own folder: the tunnels it started (`tunnels/`), nothing else; and to a
folder you name with an option (`cloud:fastly:vcl --snippets <folder>`).

## Windows

Run Ackroyd in WSL, where PHP is. `windows/wsl-run.ps1` runs a command there exactly as written:
it passes the command as base64, so no layer of quoting (PowerShell, `wsl`, bash) can change it.

```powershell
.\windows\wsl-run.ps1 @'
ackroyd cloud:db:query "SELECT entity_id FROM sales_order WHERE increment_id = '000000042'"
'@
```

## From source

```sh
composer install
bin/ackroyd list
box compile          # builds build/ackroyd.phar (Box 4.7, https://github.com/box-project/box)
```

[AGENTS.md](AGENTS.md) covers the checks; [PORTING.md](PORTING.md) how a command is built.
Ackroyd is built with [Turnout](https://github.com/tkotosz/turnout): each command is a pipeline of
small steps, every error answered.

## License

MIT, see [LICENSE](LICENSE).
