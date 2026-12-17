<?php

declare(strict_types=1);

namespace Ackroyd\Core\Mesh;

use Tkotosz\NoThrow\NoThrow;

/** What `PythonLiteral` gives for a text that is not a literal: where it stopped making sense. */
final readonly class NotALiteral
{
    #[NoThrow]
    public function __construct(public int $at)
    {
    }
}
