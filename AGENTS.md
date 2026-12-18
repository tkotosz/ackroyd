# Ackroyd

A command-line toolkit (a phar) for Adobe Commerce on cloud infrastructure, built with the Turnout
framework's console (`tkotosz/turnout`): each command a class making a pipeline of small steps,
ending in an `Outcome`, every error answered. README.md is for its users; this file is for working
on it.

## Layout

- `bin/ackroyd`: the binary and the phar's entry point (`Console::standalone()`).
- `config/services.php`: what autowiring can't do: the commands (`Cli`), the policy (`Guard`), the
  programs and folder it uses, all from environment variables.
- `src/Cli.php`: every command, listed by hand.
- `src/Core/`: what the commands share, knowing no command (phpat checks it): `MagentoCloud` (its
  errors read by `CloudErrorOutput`: why, and its message without its own advice),
  `Tunnels`, `Home`, `Policy` (the guard: kinds and `ACKROYD_ALLOW`), `Kind`, `ExitCode`, `Since`
  (`--since` / `--until` times), `Sql/` (the statement rules of `cloud:db:query`), `AdobeIo/`
  (`aio`'s login and selection, read only; the Developer Console's and API Mesh's APIs, I/O
  Runtime's with a workspace's Runtime login; the target found by name), `Mesh/` (a mesh request's
  log read: its Python literal, source calls and errors), `Fastly/` (the credentials read on an
  environment, Fastly's API, the edge ACLs).
- `src/Answer/`: answers to errors several commands share.
- `src/<Area>/<Command>/`: one folder per command: `<Name>Command`, `<Name>Input`, its steps, its
  data and errors.
- `tests/Unit/`, `tests/Ports/Cli/` (each command's pipeline on input objects, its collaborators
  pointed at the fakes), `tests/EndToEnd/` (the binary, and the phar built with Box: group `phar`),
  `tests/Fake/` (stand-ins for `magento-cloud`, `ssh`, `aio`, a release server and Adobe's APIs).
- `COMMANDS.md`: every command and its state. `ADDING-A-COMMAND.md`: how a command is built.

## Checks

```sh
composer install
vendor/bin/phpunit                    # unit, port and end-to-end tests on the binary
BOX=/path/to/box.phar vendor/bin/phpunit --group phar   # builds the phar with Box, runs it
ACKROYD_TEST_MARIADB=mysql://user:password@127.0.0.1:3306/db vendor/bin/phpunit --group mariadb
                                      # cloud:db:query's script on a throwaway MariaDB (it writes there)
vendor/bin/phpstan analyse            # level max, Turnout's extension, phpat
vendor/bin/phpcs                      # PSR-12; vendor/bin/phpcbf fixes most of it
infection --threads=max               # mutation testing, 95% of covered mutants at least
infection --threads=max --git-diff-lines --git-diff-base=origin/main --ignore-msi-with-no-mutations
                                      # the same on the lines a branch changes: what a PR's CI runs
```

Infection needs a coverage driver (pcov). The phar tests need Box (`box` on the `PATH`, or `BOX`
naming it; a `.phar` is run with `phar.readonly=0`). The MariaDB tests need a database they may
write to, its user with every privilege on it, as on an environment: `docker run -d -p
127.0.0.1:3306:3306 -e MARIADB_RANDOM_ROOT_PASSWORD=1 -e MARIADB_DATABASE=db -e MARIADB_USER=user
-e MARIADB_PASSWORD=password mariadb:11.8`; never a real environment's. CI runs all of it on PHP
8.4 and 8.5 (MariaDB on 8.4); mutation
testing on PHP 8.4, in a pull request on the lines it changes only, on `main` on all the code (an
escaped mutant there is fixed in a pull request of its own).

## Rules

- **Kinds in names:** every command is tagged with one `Kind`; a risky action is a command of its
  own, never an option. A command without a kind is refused by the policy.
- **Credentials are never written or printed**, and never kept between runs: read when needed
  (the Fastly token over SSH), held in memory for the run. The one exception is a login a command
  exists to give, printed only when an option asks for it: `cloud:rabbitmq:open --show-login`.
- **Programs run without a shell**, their arguments as a list.
- **Only the user's folder is written to** (`ACKROYD_HOME`, `~/.ackroyd`); nothing inside the phar,
  nothing where it runs (the end-to-end tests check both); and a folder an option names, only when
  it is given (`cloud:fastly:vcl --snippets <folder>`).
- **Personal data is printed, not stored:** query results and logs go to the output only, to a
  file only when an option asks for it.
- **Fixtures are made up:** captured outputs used in tests are scrubbed of tokens, project IDs,
  hostnames and personal data.
- **Names:** no Adobe trademark (or abbreviation of one) in Ackroyd's name, binary or package;
  "for Adobe Commerce" in a description.

## Documentation

Read the Docs and CI build the MyST pages with Sphinx. In a Python 3.13 virtual environment,
run `pip install -r docs/requirements.txt` and `sphinx-build -W --keep-going docs docs/_build/html`.
Serve the result with `python -m http.server 8000 --bind 127.0.0.1 --directory docs/_build/html`.

When a pictured pipeline changes, run `composer install` and start `vendor/bin/turnout view`
on its default localhost port. In another terminal with the virtual environment active, run
`pip install playwright`, `playwright install chromium --only-shell` and `python docs/pictures.py`.
Review and commit the changed PNGs. The viewer draws the definitions without running commands.
