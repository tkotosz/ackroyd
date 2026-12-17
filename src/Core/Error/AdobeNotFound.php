<?php

declare(strict_types=1);

namespace Ackroyd\Core\Error;

use Tkotosz\NoThrow\NoThrow;
use Turnout\Pipeline\DomainError;

/**
 * No organization, project or workspace is the one named, or several are: what was asked, and
 * the ones there are (or the ones it matched).
 */
final readonly class AdobeNotFound implements DomainError
{
    /**
     * @param string $kind `organization`, `project` or `workspace`
     * @param list<string> $names those there are, or those it matched when it matched several
     * @param string $where what it was looked for in (`project Storefront API Mesh`), '' for the organizations
     */
    #[NoThrow]
    public function __construct(
        public string $kind,
        public string $asked,
        public array $names,
        public bool $several = false,
        public string $where = '',
    ) {
    }
}
