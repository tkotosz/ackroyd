<?php

declare(strict_types=1);

namespace Ackroyd\Core\Sql;

use Tkotosz\NoThrow\NoThrow;

/** One piece of a statement, as written, and how deep in parentheses it is. */
final readonly class Token
{
    #[NoThrow]
    public function __construct(public TokenKind $kind, public string $text, public int $depth)
    {
    }

    /** Whether it is this keyword, written plainly (in any case): never a string or a quoted name. */
    #[NoThrow]
    public function is(string $keyword): bool
    {
        return $this->kind === TokenKind::Word && strcasecmp($this->text, $keyword) === 0;
    }
}
