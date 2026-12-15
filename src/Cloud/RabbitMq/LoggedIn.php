<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\RabbitMq;

use Tkotosz\NoThrow\NoThrow;

/** The admin page answered with the login: as whom, with which RabbitMQ tags. */
final readonly class LoggedIn
{
    /** @param list<string> $tags `administrator`, `policymaker`, … */
    #[NoThrow]
    public function __construct(public AdminPage $page, public array $tags)
    {
    }
}
