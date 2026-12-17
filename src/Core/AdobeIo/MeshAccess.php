<?php

declare(strict_types=1);

namespace Ackroyd\Core\AdobeIo;

use Ackroyd\Core\Error\AdobeCallFailed;
use Ackroyd\Core\Error\AdobeNotFound;
use Ackroyd\Core\Error\AdobeNotNamed;
use Ackroyd\Core\Error\AioFailed;
use Ackroyd\Core\Error\NoMesh;
use Ackroyd\Core\Error\NotLoggedIn;
use Ackroyd\Core\Error\ToolMissing;
use Tkotosz\NoThrow\NoThrow;

/**
 * What the `mesh:logs` commands start from: `aio`'s login, the workspace asked for (the project
 * from `--project`, else `ACKROYD_ADOBE_PROJECT`, else `aio`'s selection: one project holds the
 * mesh, its workspaces are the environments), and the workspace's mesh. `aio`'s selection is
 * never changed.
 */
final readonly class MeshAccess
{
    public const string PROJECT_SETTING = 'ACKROYD_ADOBE_PROJECT';

    #[NoThrow]
    public function __construct(
        private Aio $aio,
        private Targets $targets,
        private MeshApi $api,
        private ?string $project = null,
    ) {
    }

    public function mesh(
        ?string $org,
        ?string $project,
        ?string $workspace,
    ): MeshAccessed|NotLoggedIn|AioFailed|ToolMissing|AdobeNotFound|AdobeNotNamed|AdobeCallFailed|NoMesh {
        $login = $this->aio->login();
        if (!$login instanceof AdobeLogin) {
            return $login;
        }
        $found = $this->targets->workspace(
            $login,
            $org,
            $project !== null && trim($project) !== '' ? $project : $this->project,
            $workspace,
            self::PROJECT_SETTING,
        );
        if (!$found instanceof AdobeWorkspace) {
            return $found;
        }
        $mesh = $this->api->mesh($login, $found);

        return $mesh instanceof Mesh ? new MeshAccessed($login, $mesh) : $mesh;
    }
}
