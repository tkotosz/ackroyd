<?php

declare(strict_types=1);

namespace Ackroyd\Tests\Unit\Core;

use Ackroyd\Core\Csv;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class CsvTest extends TestCase
{
    /** @return iterable<string, array{string, list<list<string>>}> */
    public static function texts(): iterable
    {
        yield 'nothing' => ['', []];
        yield 'rows ending in LF and CRLF' => ["a,b\nc,d\r\n", [['a', 'b'], ['c', 'd']]];
        yield 'the last row without a line break' => ["a,b\nc,d,e", [['a', 'b'], ['c', 'd', 'e']]];
        yield 'an empty last value without a line break' => ["a,b\nc,", [['a', 'b'], ['c', '']]];
        yield 'an empty line' => ["a\n\nb\n", [['a'], [''], ['b']]];
        yield 'a quoted comma, quote and line break' => [
            "id,\"one, \"\"two\"\"\nthree\"\n",
            [['id', "one, \"two\"\nthree"]],
        ];
        yield 'a quoted empty value' => ["\"\",x\n", [['', 'x']]];
    }

    /** @param list<list<string>> $rows */
    #[DataProvider('texts')]
    public function testEachRowsValuesAreRead(string $text, array $rows): void
    {
        self::assertSame($rows, Csv::rows($text));
    }
}
