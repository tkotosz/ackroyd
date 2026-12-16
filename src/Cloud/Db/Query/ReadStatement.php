<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Db\Query;

use Ackroyd\Core\Sql\Error\EmptyStatement;
use Ackroyd\Core\Sql\Error\ExecutableComment;
use Ackroyd\Core\Sql\Error\MoreThanOneStatement;
use Ackroyd\Core\Sql\Error\UnfinishedStatement;
use Ackroyd\Core\Sql\Statement;
use Ackroyd\Core\Sql\Statements;
use Ackroyd\Core\StandardInput;
use Tkotosz\NoThrow\NoThrow;

/**
 * Exactly one statement, read past its quotes and comments (from the standard input when it is
 * `-`); and limits above zero.
 */
final readonly class ReadStatement
{
    #[NoThrow]
    public function __construct(private Statements $statements, private StandardInput $standardInput)
    {
    }

    public function __invoke(
        QueryInput $input,
    ): Query|BadLimit|EmptyStatement|MoreThanOneStatement|UnfinishedStatement|ExecutableComment {
        if ($input->rows < 1) {
            return new BadLimit('rows');
        }
        if ($input->seconds < 1) {
            return new BadLimit('seconds');
        }
        $statement = $this->statements->one(
            $input->statement === QueryInput::FROM_STANDARD_INPUT ? $this->standardInput->read() : $input->statement,
        );

        return $statement instanceof Statement
            ? new Query($input, $statement, $input->rows, $input->seconds)
            : $statement;
    }
}
