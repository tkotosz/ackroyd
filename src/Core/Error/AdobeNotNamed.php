<?php

declare(strict_types=1);

namespace Ackroyd\Core\Error;

use Tkotosz\NoThrow\NoThrow;
use Turnout\Pipeline\DomainError;

/**
 * An organization, project or workspace was needed and none was named: not by an option, a
 * setting, or `aio`'s selection (the selected workspace is another project's).
 */
final readonly class AdobeNotNamed implements DomainError
{
    /**
     * @param string $kind `organization`, `project` or `workspace`
     * @param string $option the option naming it (`--org`, `-w`)
     * @param string|null $setting the variable naming it (`ACKROYD_ADOBE_ORG`), when there is one
     * @param list<string> $names those there are, when they are known
     */
    #[NoThrow]
    public function __construct(
        public string $kind,
        public string $option,
        public ?string $setting = null,
        public array $names = [],
    ) {
    }
}
