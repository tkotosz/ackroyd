# self-update

Replace the installed Ackroyd PHAR with the latest verified release.

```text
ackroyd self-update [options]
```

## Examples

```sh
ackroyd --version
ackroyd self-update
ackroyd --version
```

## Check the installed version

For a system installation owned by root, use `sudo ackroyd self-update`.
Ackroyd checks the release version, downloads the archive and verifies its checksum
before replacing the file. If you already have the latest release, the file stays in place.

Exit code 10 means the update failed. Read the message and check permissions on the
file and its directory. For a checksum failure, stop and repeat the
[verified installation](../install.md). A source checkout uses Git and Composer for updates.

## Options

| Option | How to use it |
| --- | --- |
| `--force` | Allow replacement of a development build or a version that is already current or newer. |
| `--format FORMAT` | Choose `text` (default), `csv` or `json` for Ackroyd’s output. |
| `--pipeline` | Show the steps and error handlers without running the command. No arguments needed. |
| `--steps` | Show progress on standard error. |

**Command kind** — `write` · [Exit codes and permissions](../automation.md)
