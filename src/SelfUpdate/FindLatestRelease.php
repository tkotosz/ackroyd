<?php

declare(strict_types=1);

namespace Ackroyd\SelfUpdate;

use Tkotosz\NoThrow\NoThrow;

/** The latest release on GitHub, with its phar and checksum. */
final readonly class FindLatestRelease
{
    #[NoThrow]
    public function __construct(private Releases $releases)
    {
    }

    public function __invoke(UpdateRequest $request): Update|UpdateFailed
    {
        $release = $this->releases->latest();

        return $release instanceof Release ? new Update($request, $release) : $release;
    }
}
