<?php

declare(strict_types=1);

namespace Ackroyd\Core;

use Tkotosz\NoThrow\NoThrow;

use function Safe\file_get_contents;

/** What was piped to Ackroyd, read to its end (the tests name a file instead). */
final readonly class StandardInput
{
    #[NoThrow]
    public function __construct(private string $stream = 'php://stdin')
    {
    }

    public function read(): string
    {
        return file_get_contents($this->stream);
    }
}
