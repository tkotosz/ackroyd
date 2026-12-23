<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Deploys;

use Tkotosz\NoThrow\NoThrow;
use Turnout\Pipeline\DomainError;

/** No such activity on the project (the id given), or no deploy on the environment yet (none given). */
final readonly class NoSuchDeploy implements DomainError
{
    #[NoThrow]
    public function __construct(public ?string $id)
    {
    }
}
