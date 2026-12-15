# Porting a command

Every command in [COMMANDS.md](COMMANDS.md) marked "skeleton" exists with its name, kind, input
(every argument and option) and pipeline, its steps named for what they will do. Each step gives
`NotPortedYet` until it is ported. Porting fills the steps in, one command at a time. The complete
example to copy is `cloud:proxy:open` (`src/Cloud/Proxy/`) with `cloud:tunnel:list` and
`cloud:tunnel:close` (`src/Cloud/Tunnel/`).

## Steps

1. **List what the existing script does**, step by step, and every way it can fail. Each step
   becomes a class; each failure a domain error (a class implementing `DomainError`) or, for what
   can't be answered (a bug, a broken disk), an exception.
2. **Give each step its real types.** A skeleton step takes and gives the command's input
   (`ShowLogsInput|NotPortedYet`); a ported step takes what the step before gives and gives a
   value of its own (`LogFiles`, `NodeLines`) or its errors. The command's pipeline then reads as
   the flow, and PHPStan checks it end to end.
3. **Put shared work in `src/Core/`:** what more than one command needs (running a command on
   every node over SSH, Fastly's API with the token in memory), as a plain class the container
   builds, tested on its own. `src/Core/` never uses a command's folder.
4. **Answer every error**, in the command's pipeline (`pipeError`): a message saying what failed
   and what to do, and an exit code from `ExitCode` when a caller should tell it apart (add one
   there, and to the README's table, for a new kind of failure).
5. **Keep the rules:** the kind fits what it does (a command that changes anything is `write`); a
   command working on an environment (a tunnel, a write) checks for production first
   (`Core\Production`, its question answered with `ConfirmProduction::answeredOn()`, an
   `--allow-production` option); no credential written or printed; data printed, written to a
   file only when an option asks.
6. **Test it:** unit tests for the new steps and shared classes; the command's port test
   (`tests/Ports/Cli/`) with its collaborators pointed at fakes (extend `tests/Fake/` with the
   outputs the command reads, made up or scrubbed); the end-to-end journeys if it is a command
   people run first.
7. **Check it by hand on a staging environment**, never production first.
8. **Update [COMMANDS.md](COMMANDS.md):** its state, what was checked by hand and where (the
   environment type, not its name), and what is still open.

## What a real project must show

Some answers only a real Adobe Commerce Cloud project gives; find them while porting and write
them into COMMANDS.md: log paths on Pro and on Starter, the three Pro nodes and how to address
each, the host of RabbitMQ's admin page on Pro, whether the project has a read-only database user,
and the variables that hold the Fastly credentials.
