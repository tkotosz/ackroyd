<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Logs;

use Symfony\Component\Console\Attribute\Argument;
use Symfony\Component\Console\Attribute\Option;
use Tkotosz\NoThrow\NoThrow;

/** `cloud:logs:report <id> [-p <project>] [-e <environment>]` */
final readonly class ShowReportInput
{
    #[NoThrow]
    public function __construct(
        #[Argument('The report\'s id, from the error page ("Error log record number")')]
        public string $id,
        #[Option('The project id (when not given: the folder\'s project)', shortcut: 'p')]
        public ?string $project = null,
        #[Option('The environment (when not given: the folder\'s branch)', shortcut: 'e')]
        public ?string $environment = null,
    ) {
    }
}
