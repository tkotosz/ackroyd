<?php

declare(strict_types=1);

namespace Ackroyd\SelfUpdate;

use Ackroyd\Version;
use Phar;
use Tkotosz\NoThrow\NoThrow;

/** The phar this runs from (none from a checkout), and its version. */
final readonly class ThisPhar
{
    /** @param string|null $path the phar's file; null when running from a checkout */
    #[NoThrow]
    public function __construct(public ?string $path, public string $version)
    {
    }

    /** The one running now. */
    #[NoThrow]
    public static function running(): self
    {
        $path = Phar::running(false);

        return new self($path === '' ? null : $path, Version::running());
    }
}
