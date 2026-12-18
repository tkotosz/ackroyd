# cloud:fastly:purge

Invalidate cached content by URL or surrogate key, or clear the entire service cache.

```text
ackroyd cloud:fastly:purge [options] (--url URL | --key KEY | --all)
```

**Changes Fastly immediately.** Check the target first. In production, confirm interactively or explicitly pass `--allow-production`.

## Examples

Replace the example domain or key with one belonging to the selected service.
Use a soft purge to mark matching content stale.

```sh
ackroyd cloud:fastly:purge -e staging --url 'https://shop.example.com/product' --soft
ackroyd cloud:fastly:purge -e staging --key catalog-product-42 --soft
```

## Choose the scope

Choose exactly one target. A URL targets one resource. A surrogate key can affect
many pages sharing a tag. Omitting `--soft` removes the matching objects.

**A full purge can sharply increase origin traffic** while the cache refills.
Reserve `--all` for cases where the entire service cache must be emptied.
It cannot be combined with `--soft`.

If the URL is refused, check that its host belongs to the selected Fastly service.
The service’s VCL can also reject a URL purge. Inspect the active configuration
before broadening the purge.

## Options

| Option | How to use it |
| --- | --- |
| `-p, --project ID` | Cloud project ID. Defaults to the project in the current folder. |
| `-e, --environment NAME` | Environment name. Defaults to the current branch. |
| `--url URL` | Target a single HTTP or HTTPS URL on a service domain. |
| `--key KEY` | Target all objects tagged with this surrogate key. |
| `--all` | Remove everything from this service’s cache. |
| `--soft` | Mark objects stale for a URL or key. |
| `--allow-production` | Approve production access without a prompt. Required in production with `-n`. |
| `--format FORMAT` | Choose `text` (default), `csv` or `json` for Ackroyd’s output. |
| `--pipeline` | Show the steps and error handlers without running the command. No arguments needed. |
| `--steps` | Show progress on standard error. |

**Command kind** — `write` · [Exit codes and permissions](../automation.md)

## See also

- [cloud:fastly:versions](cloud-fastly-versions.md)
- [cloud:fastly:vcl](cloud-fastly-vcl.md)
