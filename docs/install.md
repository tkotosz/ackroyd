# Install and update

Run `php -v` to check that your command-line PHP is 8.4 or newer.
Check `php -m` for `curl` and `Phar`.

## Verify the download

Download the executable archive and its checksum into an empty directory.

```sh
curl -fsSLO https://github.com/tkotosz/ackroyd/releases/latest/download/ackroyd.phar
curl -fsSLO https://github.com/tkotosz/ackroyd/releases/latest/download/ackroyd.phar.sha256
shasum -a 256 -c ackroyd.phar.sha256
```

Continue only if the result is `ackroyd.phar: OK`. On Linux you can also use
`sha256sum -c ackroyd.phar.sha256`.

```sh
chmod +x ackroyd.phar
sudo mv ackroyd.phar /usr/local/bin/ackroyd
ackroyd --version
ackroyd list --raw
```

For a personal installation, move the file to a directory on your own `PATH` such as
`~/.local/bin` and omit `sudo`.

## Choose a target

For cloud commands, install `magento-cloud` and `ssh`. Check `magento-cloud auth:info`
and run `magento-cloud login` if needed. Inside a cloud checkout, Ackroyd can use the folder’s
project and current branch. Elsewhere, pass the project ID and environment explicitly.

```sh
ackroyd cloud:logs:list -p abcdefghijk12 -e staging
ackroyd help cloud:logs
```

Replace the example ID and environment with yours. If a cloud command exits with code 6,
check the login, project ID and environment name before retrying.

For [API Mesh and App Builder](adobe.md), install Adobe’s `aio`, run `aio login` and
check `aio where`.

## Update the installed file

Run `ackroyd self-update` with permission to replace the installed file.
Use `sudo ackroyd self-update` for the system installation above.
Ackroyd checks for a newer release and verifies the download before replacing the archive.
If the update fails, check the message and permissions. You can repeat the verified
installation from a fresh directory.

Scroll right to follow the steps. The solid blue line carries results and the dashed red
line leads to error handlers. Use `--steps` to see which steps ran.

```{container} pipeline
![The updater locates the archive, checks the latest version, downloads, verifies and replaces it. An up-to-date installation skips replacement.](pictures/update.png)
```

## Command reference

- [self-update](commands/self-update.md)
