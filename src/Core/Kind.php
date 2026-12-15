<?php

declare(strict_types=1);

namespace Ackroyd\Core;

/**
 * What a command does, given as its `#[Command]` tag: `list` shows it, `Policy` decides by it.
 * An agent's settings can allow a kind of command by its name's prefix, or with `ACKROYD_ALLOW`.
 */
enum Kind: string
{
    /** reads and prints; changes nothing anywhere */
    case Read = 'read';

    /** opens network access (a proxy, a forwarded port); changes nothing remotely */
    case Tunnel = 'tunnel';

    /** changes something: a cache purged, an ACL edited, this tool replaced */
    case Write = 'write';

    /** runs a command of the user's (through a proxy): as powerful as a shell, allowed as carefully */
    case Exec = 'exec';
}
