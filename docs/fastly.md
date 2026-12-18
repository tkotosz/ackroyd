# Fastly

## Compare the active configuration

```sh
ackroyd cloud:fastly:versions -e staging
ackroyd cloud:fastly:vcl -e staging --sub vcl_recv
ackroyd cloud:fastly:vcl -e staging --diff=-2..-1
```

Check which version is active before comparing it with the latest edit.
The subroutine command reads the active version by default. Use `--fastly-version=42`
for a specific version. The diff above compares the two newest versions.
For a local copy of each snippet, use `--snippets` with an empty directory.
Existing files there can be overwritten and unrelated files left behind.

Ackroyd reads the credentials over SSH. If the environment has no Fastly configuration,
the version listing stops before calling Fastly. A rejected token gives exit code 11.

Scroll right to follow the steps. The solid blue line carries results and the dashed red
line leads to error handlers. Use `--steps` to see which steps ran.

```{container} pipeline
![ReadFastlyCredentials precedes ShowVersions. The handlers distinguish missing configuration, Fastly errors and cloud failures.](pictures/fastly.png)
```

## Check an address

```sh
ackroyd cloud:fastly:acl:list -e staging
ackroyd cloud:fastly:acl:list -e staging --ip 192.0.2.7
```

The second command considers ranges and negated entries. Check the match result for each
ACL and confirm that the active VCL actually consults it.

## Change an ACL

Changes take effect immediately. Replace the example ACL and IP before running either
command. Adding an existing entry does nothing. Removal needs the exact IP or range
stored in the entry.

```sh
ackroyd cloud:fastly:acl:add -e staging partners 192.0.2.7 --comment 'Integration test'
ackroyd cloud:fastly:acl:remove -e staging partners 192.0.2.7
```

## Purge cached content

Choose a URL on the service’s domain or a surrogate key. A soft purge marks objects stale.
Omitting `--soft` removes them. The service’s VCL can refuse a URL purge.

```sh
ackroyd cloud:fastly:purge -e staging --url https://shop.example.com/product --soft
```

A purge with `--all` sends traffic back to the origin while the cache refills.
It cannot be combined with `--soft`. See [production confirmation](automation.md).

## Command reference

- [cloud:fastly:versions](commands/cloud-fastly-versions.md)
- [cloud:fastly:vcl](commands/cloud-fastly-vcl.md)
- [cloud:fastly:acl:list](commands/cloud-fastly-acl-list.md)
- [cloud:fastly:acl:add](commands/cloud-fastly-acl-add.md)
- [cloud:fastly:acl:remove](commands/cloud-fastly-acl-remove.md)
- [cloud:fastly:purge](commands/cloud-fastly-purge.md)
