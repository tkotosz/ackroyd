<?php

declare(strict_types=1);

namespace Ackroyd\Core\Sql;

use Tkotosz\NoThrow\NoThrow;

/** One SQL statement, as typed, and its pieces (comments, whitespace and a closing `;` left out). */
final readonly class Statement
{
    /** @param non-empty-list<Token> $tokens */
    #[NoThrow]
    public function __construct(public string $text, public array $tokens)
    {
    }

    /** The first word: what kind of statement it is (`SELECT`), upper case. */
    #[NoThrow]
    public function kind(): string
    {
        return strtoupper($this->tokens[0]->text);
    }

    /**
     * The pieces outside any parentheses: the statement's own clauses, not its subqueries'.
     *
     * @return list<Token>
     */
    #[NoThrow]
    public function topLevel(): array
    {
        return array_values(array_filter($this->tokens, static fn (Token $token): bool => $token->depth === 0));
    }
}
