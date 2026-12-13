<?php

declare(strict_types=1);

namespace Ackroyd\SelfUpdate;

use Tkotosz\NoThrow\NoThrow;
use Turnout\Pipeline\DomainError;

/** The phar running is not a release (built from a commit, not a tag): replaced only with `--force`. */
final readonly class DevelopmentBuild implements DomainError
{
    #[NoThrow]
    public function __construct(public string $version, public string $latest)
    {
    }
}
