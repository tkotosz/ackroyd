<?php

declare(strict_types=1);

namespace Ackroyd\SelfUpdate;

use Tkotosz\NoThrow\NoThrow;

use function Safe\preg_match;

/**
 * Only a newer release replaces the phar: the same or an older one is "already the latest", and a
 * development build (no version number) is replaced only with `--force`, as is any version with it.
 */
final readonly class CheckNewer
{
    public function __invoke(Update $update): Update|AlreadyLatest|DevelopmentBuild
    {
        $running = $update->request->version;
        $latest = $update->release->version;
        if ($update->request->force) {
            return $update;
        }
        if (preg_match('/^\d+\.\d+\.\d+/', $running) !== 1) {
            return new DevelopmentBuild($running, $latest);
        }

        return version_compare($latest, $running, '>') ? $update : new AlreadyLatest($running, $latest);
    }
}
