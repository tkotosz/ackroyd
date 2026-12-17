<?php

declare(strict_types=1);

namespace Ackroyd\Core\AdobeIo;

use Ackroyd\Core\Error\AdobeCallFailed;
use Ackroyd\Core\Error\AdobeNotFound;
use Ackroyd\Core\Error\AdobeNotNamed;
use Ackroyd\Core\Error\AioFailed;
use Ackroyd\Core\Error\NoRuntime;
use Ackroyd\Core\Error\NotLoggedIn;
use Ackroyd\Core\Error\ToolMissing;
use Tkotosz\NoThrow\NoThrow;

/**
 * What the `appbuilder:` commands start from: `aio`'s login, the workspace asked for (each App
 * Builder app is a project of its own: `--project`, else `aio`'s selection; the mesh project's
 * setting is not used), and the workspace's Runtime namespace and login from the Developer
 * Console, in memory only. `aio`'s selection is never changed.
 */
final readonly class RuntimeAccess
{
    #[NoThrow]
    public function __construct(private Aio $aio, private Targets $targets, private ConsoleApi $console)
    {
    }

    public function namespace(
        ?string $org,
        ?string $project,
        ?string $workspace,
    ): RuntimeNamespace|NotLoggedIn|AioFailed|ToolMissing|AdobeNotFound|AdobeNotNamed|AdobeCallFailed|NoRuntime {
        $login = $this->aio->login();
        if (!$login instanceof AdobeLogin) {
            return $login;
        }
        $found = $this->targets->workspace($login, $org, $project, $workspace);
        if (!$found instanceof AdobeWorkspace) {
            return $found;
        }

        return $this->console->runtime($login, $found);
    }
}
