# API Mesh and App Builder

## Pick the workspace

Start with `aio where`. Use `--org`, `--project` and `-w` to override the selection for
one command. Each accepts a name, title, ID or unique part of a name or title.
Both groups use `ACKROYD_ADOBE_ORG` by default. Only Mesh uses `ACKROYD_ADOBE_PROJECT`.
Remaining choices come from `aio`. Ackroyd leaves that selection unchanged.

## Trace a failed Mesh request

```sh
ackroyd mesh:logs --project 'API Mesh' -w stage --since 2h --requests
ackroyd mesh:logs:recent --project 'API Mesh' -w stage
ackroyd mesh:logs:request --project 'API Mesh' -w stage 0123456789abcdef
```

Start with the failed requests or recent list. Replace the example RayID in the last
command with a value from the list or the first part of the response’s `CF-Ray` header.
Look for a slow or failing source call and use its `x-request-id` to search upstream logs.

Without `--requests`, `mesh:logs` summarizes failures. The default window is 30 minutes.
Use `--since` and `--until` within the past 30 days. Logs are sampled and exclude the latest
minute, so an absent RayID does not prove a request never ran.

Scroll right to follow the steps. The solid blue line carries results and the dashed red
line leads to error handlers. Use `--steps` to see which steps ran.

```{container} pipeline
![FindMesh resolves the workspace before ShowRequest looks up the RayID. A missing request and an expired login take different paths.](pictures/mesh.png)
```

## Find an App Builder activation

```sh
ackroyd appbuilder:logs --project 'Shop API' -w Development --errors --since 2h
ackroyd appbuilder:logs --project 'Shop API' -w Development --grep 'timeout|failed'
```

Ackroyd reads the workspace’s Runtime login without writing a `.env` file.
It returns the latest 20 activations by default. Set `--limit` between 1 and 200.
With `--errors`, it examines up to 1,000 recent activations. Narrow the search with
`--action`, `--since` or `--until` to reach older failures.

Use `--logs` to read entries oldest first. `--grep` implies `--logs` and matches a
case-insensitive PCRE pattern against whole entries, keeping stack traces together.

## Command reference

- [mesh:logs](commands/mesh-logs.md)
- [mesh:logs:recent](commands/mesh-logs-recent.md)
- [mesh:logs:request](commands/mesh-logs-request.md)
- [appbuilder:logs](commands/appbuilder-logs.md)
