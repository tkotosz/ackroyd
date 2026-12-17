<?php

declare(strict_types=1);

namespace Ackroyd\Mesh\Logs;

use Ackroyd\Core\AdobeIo\MeshAccessed;
use Tkotosz\NoThrow\NoThrow;

/** The time asked for, and the mesh to read it from. */
final readonly class LogsFound
{
    #[NoThrow]
    public function __construct(public LogsAsked $asked, public MeshAccessed $accessed)
    {
    }
}
