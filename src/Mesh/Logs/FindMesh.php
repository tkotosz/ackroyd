<?php

declare(strict_types=1);

namespace Ackroyd\Mesh\Logs;

use Ackroyd\Core\AdobeIo\MeshAccess;
use Ackroyd\Core\AdobeIo\MeshAccessed;
use Ackroyd\Core\Error\AdobeCallFailed;
use Ackroyd\Core\Error\AdobeNotFound;
use Ackroyd\Core\Error\AdobeNotNamed;
use Ackroyd\Core\Error\AioFailed;
use Ackroyd\Core\Error\NoMesh;
use Ackroyd\Core\Error\NotLoggedIn;
use Ackroyd\Core\Error\ToolMissing;
use Tkotosz\NoThrow\NoThrow;

/** `aio`'s login, the workspace asked for and its mesh. */
final readonly class FindMesh
{
    #[NoThrow]
    public function __construct(private MeshAccess $access)
    {
    }

    public function __invoke(
        LogsAsked $asked,
    ): LogsFound|NotLoggedIn|AioFailed|ToolMissing|AdobeNotFound|AdobeNotNamed|AdobeCallFailed|NoMesh {
        $input = $asked->input;
        $accessed = $this->access->mesh($input->org, $input->project, $input->workspace);

        return $accessed instanceof MeshAccessed ? new LogsFound($asked, $accessed) : $accessed;
    }
}
