<?php

declare(strict_types=1);

namespace Ackroyd\Core\Sql;

use Ackroyd\Core\Sql\Error\ClauseNotAllowed;
use Ackroyd\Core\Sql\Error\EmptyStatement;
use Ackroyd\Core\Sql\Error\ExecutableComment;
use Ackroyd\Core\Sql\Error\KindNotAllowed;
use Ackroyd\Core\Sql\Error\MoreThanOneStatement;
use Ackroyd\Core\Sql\Error\UnfinishedStatement;
use Tkotosz\NoThrow\NoThrow;

/**
 * The rules `cloud:db:query` checks before a statement goes near a database (layer 3 of its
 * safety, see the README), and the limits it adds (layer 4). A small reader that knows MariaDB's
 * quotes and comments splits the text into pieces; the rules look at the pieces, never at the raw
 * text, so a keyword inside a string or a comment is not taken for one. Each rule is its own method
 * with its own error, run as its own step.
 *
 * These rules are not the guarantee (a read-only user and a read-only transaction are, layers 1
 * and 2): they refuse early, with a reason, what those would refuse late or not at all.
 */
final readonly class Statements
{
    /** What a statement may start with. */
    public const array KINDS = ['SELECT', 'SHOW', 'DESCRIBE', 'DESC', 'EXPLAIN', 'WITH'];

    /**
     * Reserved words that only a statement that changes something (or a session) has: refused
     * anywhere in the statement. Only reserved words, so a column called `start` or `begin`
     * stays fine; `UPDATE` after `FOR` is the lock the clause rule names.
     */
    public const array WRITES = [
        'INSERT', 'UPDATE', 'DELETE', 'REPLACE', 'CREATE', 'DROP', 'ALTER', 'RENAME', 'TRUNCATE',
        'GRANT', 'REVOKE', 'LOAD', 'CALL', 'LOCK', 'UNLOCK', 'PURGE', 'KILL', 'SET', 'HANDLER',
        'OPTIMIZE', 'ANALYZE', 'REPAIR', 'CHECKSUM', 'FLUSH', 'RESET', 'SHUTDOWN', 'INSTALL', 'UNINSTALL',
    ];

    /** Functions a read may not call: they lock, hold the server, or read the server's files. */
    public const array FUNCTIONS = ['GET_LOCK', 'RELEASE_LOCK', 'RELEASE_ALL_LOCKS', 'SLEEP', 'BENCHMARK', 'LOAD_FILE'];

    /**
     * The one statement in the text: split at every `;` outside quotes and comments; a `;` at
     * the end is fine.
     */
    public function one(
        string $sql,
    ): Statement|EmptyStatement|MoreThanOneStatement|UnfinishedStatement|ExecutableComment {
        $read = self::read($sql);
        if (!is_array($read)) {
            return $read;
        }
        $statements = array_values(array_filter($read, static fn (array $piece): bool => $piece['tokens'] !== []));
        if ($statements === []) {
            return new EmptyStatement();
        }
        if (count($statements) > 1) {
            return new MoreThanOneStatement(count($statements));
        }
        $tokens = $statements[0]['tokens'];

        return new Statement(
            substr($sql, $statements[0]['start'], $statements[0]['end'] - $statements[0]['start']),
            $tokens,
        );
    }

    /** Only statements that read: SELECT, SHOW, DESCRIBE, EXPLAIN, WITH, and nothing that writes anywhere in them. */
    #[NoThrow]
    public function onlyReads(Statement $statement): Statement|KindNotAllowed
    {
        $first = null;
        foreach ($statement->tokens as $token) {
            if ($token->kind !== TokenKind::Symbol || $token->text !== '(') {
                $first = $token;
                break;
            }
        }
        if ($first === null || !in_array(strtoupper($first->text), self::KINDS, true)) {
            return new KindNotAllowed($first === null ? '(' : strtoupper($first->text));
        }
        $tokens = $statement->tokens;
        foreach ($tokens as $at => $token) {
            $word = strtoupper($token->text);
            if ($token->kind !== TokenKind::Word || !in_array($word, self::WRITES, true)) {
                continue;
            }
            if (!self::readsAnyway($tokens, $at)) {
                return new KindNotAllowed($word);
            }
        }

        return $statement;
    }

    /**
     * Whether a reserved word that writes is something else where it stands: a function
     * (`REPLACE(name, …)`), the lock `FOR UPDATE` / `LOCK IN SHARE MODE` (the clause rule's),
     * `CHARACTER SET`, or what a SHOW shows (`SHOW CREATE TABLE`).
     *
     * @param list<Token> $tokens
     */
    #[NoThrow]
    private static function readsAnyway(array $tokens, int $at): bool
    {
        $token = $tokens[$at];
        $previous = $tokens[$at - 1] ?? null;
        $next = $tokens[$at + 1] ?? null;

        return ($next !== null && $next->kind === TokenKind::Symbol && $next->text === '(')
            || ($token->is('UPDATE') && $previous !== null && $previous->is('FOR'))
            || ($token->is('LOCK') && $next !== null && $next->is('IN'))
            || ($token->is('SET') && $previous !== null && ($previous->is('CHARACTER') || $previous->is('CHARSET')))
            || ($at === 1 && $tokens[0]->is('SHOW'));
    }

    /** No part that writes a file, takes a lock or holds the server: INTO …, FOR UPDATE, GET_LOCK(), … */
    #[NoThrow]
    public function noForbiddenClause(Statement $statement): Statement|ClauseNotAllowed
    {
        $tokens = $statement->tokens;
        foreach ($tokens as $at => $token) {
            $next = $tokens[$at + 1] ?? null;
            if ($token->is('INTO')) {
                return new ClauseNotAllowed(match (true) {
                    $next !== null && $next->is('OUTFILE') => 'INTO OUTFILE',
                    $next !== null && $next->is('DUMPFILE') => 'INTO DUMPFILE',
                    default => 'INTO',
                });
            }
            if ($token->is('FOR') && $next !== null && ($next->is('UPDATE') || $next->is('SHARE'))) {
                return new ClauseNotAllowed('FOR ' . strtoupper($next->text));
            }
            if ($token->is('LOCK') && $next !== null && $next->is('IN')) {
                return new ClauseNotAllowed('LOCK IN SHARE MODE');
            }
            $called = $next !== null && $next->kind === TokenKind::Symbol && $next->text === '(';
            if (
                $token->kind === TokenKind::Word
                && $called
                && in_array(strtoupper($token->text), self::FUNCTIONS, true)
            ) {
                return new ClauseNotAllowed(strtoupper($token->text) . '()');
            }
        }

        return $statement;
    }

    /**
     * The statement as it is sent (layer 4): a time limit on it (`SET STATEMENT
     * max_statement_time=<seconds> FOR …`, MariaDB's), and a `LIMIT` added to a SELECT or WITH
     * that has none of its own. Each is on a line of its own, so a comment ending the statement
     * can't swallow it.
     *
     * @param positive-int $rows
     * @param positive-int $seconds
     */
    #[NoThrow]
    public function limited(Statement $statement, int $rows, int $seconds): string
    {
        $text = $statement->text;
        if ($this->addsLimit($statement)) {
            $text .= "\nLIMIT $rows";
        }

        return "SET STATEMENT max_statement_time=$seconds FOR\n$text";
    }

    /** Whether `limited()` adds a `LIMIT`: a SELECT or WITH without one of its own. */
    #[NoThrow]
    public function addsLimit(Statement $statement): bool
    {
        foreach ($statement->topLevel() as $token) {
            if ($token->is('LIMIT')) {
                return false;
            }
        }

        return in_array($statement->kind(), ['SELECT', 'WITH'], true);
    }

    /**
     * The text's statements, each as its pieces and where it starts and ends in the text.
     *
     * @return list<array{tokens: list<Token>, start: int, end: int}>|UnfinishedStatement|ExecutableComment
     */
    private static function read(string $sql): array|UnfinishedStatement|ExecutableComment
    {
        $statements = [];
        $tokens = [];
        $start = null;
        $end = null;
        $depth = 0;
        $length = strlen($sql);
        $at = 0;
        while ($at < $length) {
            $char = $sql[$at];
            $next = $sql[$at + 1] ?? '';
            if (ctype_space($char)) {
                ++$at;
                continue;
            }
            if ($char === '#' || ($char === '-' && $next === '-' && self::endsDashes($sql, $at + 2))) {
                $newline = strpos($sql, "\n", $at);
                $at = $newline === false ? $length : $newline; // the newline itself is skipped as a space
                continue;
            }
            if ($char === '/' && $next === '*') {
                if (($sql[$at + 2] ?? '') === '!' || substr($sql, $at + 2, 2) === 'M!') {
                    return new ExecutableComment();
                }
                $close = strpos($sql, '*/', $at + 2);
                if ($close === false) {
                    return new UnfinishedStatement('a comment');
                }
                $at = $close + 2;
                continue;
            }
            if ($char === ';') {
                $statements[] = ['tokens' => $tokens, 'start' => $start ?? $at, 'end' => $end ?? $at];
                $tokens = [];
                $start = null;
                ++$at;
                continue;
            }
            $begin = $at;
            if ($char === "'" || $char === '"' || $char === '`') {
                $close = self::closing($sql, $at, $char);
                if ($close === null) {
                    return new UnfinishedStatement($char === '`' ? 'a quoted name' : 'a string');
                }
                $kind = $char === '`' ? TokenKind::QuotedName : TokenKind::Text;
                $at = $close + 1;
            } elseif ($char === '@') {
                $at = self::wordEnd($sql, $at, '@.$');
                $kind = TokenKind::Variable;
            } elseif (ctype_digit($char)) {
                $at = self::wordEnd($sql, $at, '.$');
                $kind = TokenKind::Number;
            } elseif (self::isWordChar($char, '$')) {
                $at = self::wordEnd($sql, $at, '$');
                $kind = TokenKind::Word;
            } else {
                $kind = TokenKind::Symbol;
                ++$at;
            }
            $text = substr($sql, $begin, $at - $begin);
            if ($kind === TokenKind::Symbol && $text === ')') {
                $depth = max(0, $depth - 1);
            }
            $tokens[] = new Token($kind, $text, $depth);
            if ($kind === TokenKind::Symbol && $text === '(') {
                ++$depth;
            }
            $start ??= $begin;
            $end = $at;
        }
        $statements[] = ['tokens' => $tokens, 'start' => $start ?? $length, 'end' => $end ?? $length];

        return $statements;
    }

    /** Whether two dashes before `$at` start a comment: MariaDB wants a space, a control character or the end after them. */
    #[NoThrow]
    private static function endsDashes(string $sql, int $at): bool
    {
        return $at >= strlen($sql) || ctype_space($sql[$at]) || ctype_cntrl($sql[$at]);
    }

    /** Where the quote opened at `$at` closes: a doubled quote stays inside, as does one after a backslash (not in backticks). */
    #[NoThrow]
    private static function closing(string $sql, int $at, string $quote): ?int
    {
        $length = strlen($sql);
        for ($i = $at + 1; $i < $length; ++$i) {
            if ($sql[$i] === '\\' && $quote !== '`') {
                ++$i;
                continue;
            }
            if ($sql[$i] === $quote) {
                if (($sql[$i + 1] ?? '') === $quote) {
                    ++$i;
                    continue;
                }

                return $i;
            }
        }

        return null;
    }

    #[NoThrow]
    private static function wordEnd(string $sql, int $at, string $extra): int
    {
        $length = strlen($sql);
        while ($at < $length && self::isWordChar($sql[$at], $extra)) {
            ++$at;
        }

        return $at;
    }

    /** A letter, a digit, `_`, a byte of a multibyte character (names may have them), or one of `$extra`. */
    #[NoThrow]
    private static function isWordChar(string $char, string $extra): bool
    {
        return ctype_alnum($char) || $char === '_' || ord($char) >= 0x80 || str_contains($extra, $char);
    }
}
