<?php

declare(strict_types=1);

namespace Ackroyd\Tests\Unit\Core\Mesh;

use Ackroyd\Core\Mesh\NotALiteral;
use Ackroyd\Core\Mesh\PythonLiteral;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** Python literals as API Mesh writes a request's logs (Python's repr), read; anything else is none. */
final class PythonLiteralTest extends TestCase
{
    /** @return iterable<string, array{string, mixed}> */
    public static function literals(): iterable
    {
        yield 'an empty list' => ['[]', []];
        yield 'a log entry, as the mesh writes it' => [
            "[{'Level': 'debug', 'Message': ['\\x1b[35mDEBUG\\x1b[0m', 'Parsing'], 'TimestampMs': 1797508754119}]",
            [['Level' => 'debug', 'Message' => ["\x1b[35mDEBUG\x1b[0m", 'Parsing'], 'TimestampMs' => 1797508754119]],
        ];
        yield 'JSON in a string, its line ends and quotes escaped' => [
            "['HTTP Details: ', '[\\n  {\\n    \"status\": 503\\n  }\\n]']",
            ['HTTP Details: ', "[\n  {\n    \"status\": 503\n  }\n]"],
        ];
        yield 'a string in double quotes holding a single quote' => ["\"it's \\\"quoted\\\"\"", 'it\'s "quoted"'];
        yield 'a string\'s escaped single quote and backslash' => ["'it\\'s a \\\\ path'", 'it\'s a \\ path'];
        yield 'characters as they are, and escaped' => ["'💥 caf\\xe9 \\u00e9 \\U0001f578'", '💥 café é 🕸'];
        yield 'tabs, returns, octal and a backslash escaping nothing' => ["'a\\tb\\rc\\0d\\101\\q'", "a\tb\rc\0dA\\q"];
        yield 'UTF-8 boundaries and mixed bits' => [
            "'\\x80\\u07ff\\u0800\\u20ac\\uffff\\U00010000\\U0010ffff'",
            "\u{80}\u{7ff}\u{800}€\u{ffff}\u{10000}\u{10ffff}",
        ];
        yield 'three octal digits only' => ["'\\1012'", 'A2'];
        yield 'whole float and adjacent numeric text' => ['[2., 1, 2]', [2.0, 1, 2]];
        yield 'numbers' => ['[0, -12, 3.5, 1e3, -2.5E-1, +7]', [0, -12, 3.5, 1000.0, -0.25, 7]];
        yield 'words' => ['[True, False, None]', [true, false, null]];
        yield 'a tuple' => ["('a', 1)", ['a', 1]];
        yield 'nesting and spaces' => [" { 'a' : [ {}, ( ) ] , 1: 'b' , } ", ['a' => [[], []], 1 => 'b']];
        yield 'a trailing comma' => ['[1, 2,]', [1, 2]];
    }

    #[DataProvider('literals')]
    public function testALiteralIsRead(string $literal, mixed $value): void
    {
        self::assertSame($value, PythonLiteral::parse($literal));
    }

    /** @return iterable<string, array{string}> */
    public static function notLiterals(): iterable
    {
        yield 'incomplete exponent' => ['1e+'];
        yield 'nothing' => [''];
        yield 'an unclosed list' => ['[1, 2'];
        yield 'an unclosed string' => ["'abc"];
        yield 'a string ending in a backslash' => ["'abc\\"];
        yield 'items without a comma' => ['[1 2]'];
        yield 'a dict without a colon' => ["{'a' 1}"];
        yield 'a dict keyed by a list' => ['{[1]: 2}'];
        yield 'a bad escape' => ["'\\xZZ'"];
        yield 'a short escape' => ["'\\u12'"];
        yield 'more after the value' => ['[] []'];
        yield 'a name' => ['datetime(2026)'];
        yield 'a sign alone' => ['-'];
        yield 'JSON\'s words' => ['[true, null]'];
    }

    #[DataProvider('notLiterals')]
    public function testAnythingElseIsNone(string $text): void
    {
        self::assertInstanceOf(NotALiteral::class, PythonLiteral::parse($text));
    }
}
