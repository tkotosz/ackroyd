<?php

declare(strict_types=1);

namespace Ackroyd\Core\Sql;

/** What a piece of a statement is. Comments and whitespace are dropped while reading. */
enum TokenKind
{
    /** a keyword or a name written plainly: `SELECT`, `sales_order` */
    case Word;

    /** a string in quotes: `'pending'`, `"x"` (MariaDB reads double quotes as strings by default) */
    case Text;

    /** a name in backticks: `` `order` `` */
    case QuotedName;

    /** a number: `10`, `1.5` */
    case Number;

    /** a variable: `@x`, `@@version` */
    case Variable;

    /** anything else, one character: `(`, `,`, `*`, `;` */
    case Symbol;
}
