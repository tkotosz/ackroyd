<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Db\Query;

use Symfony\Component\Console\Attribute\Argument;
use Symfony\Component\Console\Attribute\Option;
use Tkotosz\NoThrow\NoThrow;

/**
 * `cloud:db:query <statement|-> [-p <project>] [-e <environment>] [--rows <n>] [--seconds <n>]
 * [--primary]`
 */
final readonly class QueryInput
{
    /** The statement that says it is read from the standard input. */
    public const string FROM_STANDARD_INPUT = '-';

    #[NoThrow]
    public function __construct(
        #[Argument(
            'One statement that only reads: SELECT, SHOW, DESCRIBE, EXPLAIN or WITH … SELECT; '
            . '- reads it from the standard input',
        )]
        public string $statement,
        #[Option('The project id (when not given: the folder\'s project)', shortcut: 'p')]
        public ?string $project = null,
        #[Option('The environment (when not given: the folder\'s branch)', shortcut: 'e')]
        public ?string $environment = null,
        #[Option('The LIMIT added to a SELECT that has none')]
        public int $rows = 100,
        #[Option('How long the statement may run, in seconds (max_statement_time)')]
        public int $seconds = 30,
        #[Option('Read the primary (database), not the replica: for rows written a moment ago')]
        public bool $primary = false,
    ) {
    }
}
