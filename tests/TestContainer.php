<?php

declare(strict_types=1);

namespace Ackroyd\Tests;

use Tkotosz\Container\Container;
use Turnout\Kernel;

/** Ackroyd's own container, as the binary boots it, with services replaced where a test says. */
final class TestContainer
{
    /** @param array<class-string, object|string|null> $services */
    public static function create(array $services = []): Container
    {
        return Kernel::boot(dirname(__DIR__), $services)->container();
    }
}
