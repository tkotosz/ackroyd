<?php

declare(strict_types=1);

namespace Ackroyd\SelfUpdate;

use Tkotosz\NoThrow\NoThrow;

/** A release on GitHub: its version (the tag) and where its phar and the phar's checksum are. */
final readonly class Release
{
    #[NoThrow]
    public function __construct(public string $version, public string $pharUrl, public string $checksumUrl)
    {
    }
}
