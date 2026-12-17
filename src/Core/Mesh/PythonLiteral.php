<?php

declare(strict_types=1);

namespace Ackroyd\Core\Mesh;

use Tkotosz\NoThrow\NoThrow;

/**
 * A Python literal read into PHP values, as API Mesh writes a request's logs and exceptions (the
 * `Logs` and `Exceptions` columns: Python's `repr` of a list of dicts): lists and tuples (PHP
 * lists), dicts (arrays by key), strings in single or double quotes with Python's escapes
 * (`\x1b`, `\n`, `\'`, `\u00e9`; a code point written as UTF-8), integers, floats, `True`,
 * `False` and `None`. Nothing is evaluated.
 */
final class PythonLiteral
{
    private const string DIGITS = '0123456789';
    private const array SIMPLE_ESCAPES = [
        '\\' => '\\', '\'' => '\'', '"' => '"', 'n' => "\n", 'r' => "\r", 't' => "\t",
        'a' => "\x07", 'b' => "\x08", 'f' => "\f", 'v' => "\v", "\n" => '',
    ];
    private const array HEX_ESCAPES = ['x' => 2, 'u' => 4, 'U' => 8];

    private int $at = 0;
    private readonly int $length;

    #[NoThrow]
    private function __construct(private readonly string $text)
    {
        $this->length = strlen($text);
    }

    /** @return mixed the value, or NotALiteral when the text is not one literal */
    #[NoThrow]
    public static function parse(string $text): mixed
    {
        $parser = new self($text);
        $value = $parser->value();
        if ($value instanceof NotALiteral) {
            return $value;
        }
        $parser->space();

        return $parser->at === $parser->length ? $value : new NotALiteral($parser->at);
    }

    #[NoThrow]
    private function value(): mixed
    {
        $this->space();
        $next = $this->text[$this->at] ?? '';

        return match (true) {
            $next === '[' => $this->sequence(']'),
            $next === '(' => $this->sequence(')'),
            $next === '{' => $this->dict(),
            $next === '\'', $next === '"' => $this->string($next),
            $next === '-', $next === '+', $next === '.', $next !== '' && ctype_digit($next) => $this->number(),
            default => $this->word(),
        };
    }

    /** @return list<mixed>|NotALiteral */
    #[NoThrow]
    private function sequence(string $close): array|NotALiteral
    {
        ++$this->at;
        $items = [];
        while (true) {
            $this->space();
            if (($this->text[$this->at] ?? '') === $close) {
                ++$this->at;

                return $items;
            }
            $item = $this->value();
            if ($item instanceof NotALiteral) {
                return $item;
            }
            $items[] = $item;
            if (!$this->separated($close)) {
                return new NotALiteral($this->at);
            }
        }
    }

    /** @return array<mixed>|NotALiteral */
    #[NoThrow]
    private function dict(): array|NotALiteral
    {
        ++$this->at;
        $items = [];
        while (true) {
            $this->space();
            if (($this->text[$this->at] ?? '') === '}') {
                ++$this->at;

                return $items;
            }
            $key = $this->value();
            if (!is_string($key) && !is_int($key)) {
                return $key instanceof NotALiteral ? $key : new NotALiteral($this->at);
            }
            $this->space();
            if (($this->text[$this->at] ?? '') !== ':') {
                return new NotALiteral($this->at);
            }
            ++$this->at;
            $value = $this->value();
            if ($value instanceof NotALiteral) {
                return $value;
            }
            $items[$key] = $value;
            if (!$this->separated('}')) {
                return new NotALiteral($this->at);
            }
        }
    }

    /** After an item: a comma (passed), or the closing character (left for the loop to see). */
    #[NoThrow]
    private function separated(string $close): bool
    {
        $this->space();
        $next = $this->text[$this->at] ?? '';
        if ($next === ',') {
            ++$this->at;

            return true;
        }

        return $next === $close;
    }

    #[NoThrow]
    private function string(string $quote): string|NotALiteral
    {
        ++$this->at;
        $string = '';
        while (true) {
            $plain = strcspn($this->text, $quote . '\\', $this->at);
            $string .= substr($this->text, $this->at, $plain);
            $this->at += $plain;
            if ($this->at >= $this->length) {
                return new NotALiteral($this->at);
            }
            if ($this->text[$this->at] === $quote) {
                ++$this->at;

                return $string;
            }
            $escaped = $this->escape();
            if ($escaped instanceof NotALiteral) {
                return $escaped;
            }
            $string .= $escaped;
        }
    }

    /** The character a backslash and what follows it stand for, as Python reads it. */
    #[NoThrow]
    private function escape(): string|NotALiteral
    {
        $escape = $this->text[$this->at + 1] ?? '';
        $this->at += 2;
        if (isset(self::SIMPLE_ESCAPES[$escape])) {
            return self::SIMPLE_ESCAPES[$escape];
        }
        if (isset(self::HEX_ESCAPES[$escape])) {
            $hex = substr($this->text, $this->at, self::HEX_ESCAPES[$escape]);
            if (strlen($hex) !== self::HEX_ESCAPES[$escape] || !ctype_xdigit($hex)) {
                return new NotALiteral($this->at);
            }
            $this->at += strlen($hex);

            return self::utf8((int) hexdec($hex));
        }
        $octal = strspn($this->text, '01234567', $this->at - 1, 3);
        if ($octal > 0) {
            $this->at += $octal - 1;

            return self::utf8((int) octdec(substr($this->text, $this->at - $octal, $octal)));
        }

        // Python keeps a backslash that escapes nothing
        return $escape === '' ? new NotALiteral($this->at) : '\\' . $escape;
    }

    #[NoThrow]
    private function number(): int|float|NotALiteral
    {
        $start = $this->at;
        if (in_array($this->text[$this->at], ['-', '+'], true)) {
            ++$this->at;
        }
        $digits = strspn($this->text, self::DIGITS, $this->at);
        $this->at += $digits;
        $float = false;
        if (($this->text[$this->at] ?? '') === '.') {
            $float = true;
            ++$this->at;
            $fraction = strspn($this->text, self::DIGITS, $this->at);
            $this->at += $fraction;
            $digits += $fraction;
        }
        if ($digits === 0) {
            return new NotALiteral($start);
        }
        if (in_array($this->text[$this->at] ?? '', ['e', 'E'], true)) {
            $sign = in_array($this->text[$this->at + 1] ?? '', ['-', '+'], true) ? 1 : 0;
            $exponent = strspn($this->text, self::DIGITS, $this->at + 1 + $sign);
            if ($exponent > 0) {
                $float = true;
                $this->at += 1 + $sign + $exponent;
            }
        }
        $number = substr($this->text, $start, $this->at - $start);

        return $float ? (float) $number : (int) $number;
    }

    #[NoThrow]
    private function word(): bool|null|NotALiteral
    {
        foreach (['True' => true, 'False' => false, 'None' => null] as $word => $value) {
            if (substr_compare($this->text, $word, $this->at, strlen($word)) === 0) {
                $this->at += strlen($word);

                return $value;
            }
        }

        return new NotALiteral($this->at);
    }

    #[NoThrow]
    private function space(): void
    {
        $this->at += strspn($this->text, " \t\r\n", $this->at);
    }

    /** A code point written as UTF-8. */
    #[NoThrow]
    private static function utf8(int $point): string
    {
        return match (true) {
            $point < 0x80 => chr($point & 0x7F),
            $point < 0x800 => chr(0xC0 | $point >> 6) . chr(0x80 | $point & 0x3F),
            $point < 0x10000 => chr(0xE0 | $point >> 12) . chr(0x80 | $point >> 6 & 0x3F) . chr(0x80 | $point & 0x3F),
            default => chr(0xF0 | $point >> 18 & 0x07) . chr(0x80 | $point >> 12 & 0x3F)
                . chr(0x80 | $point >> 6 & 0x3F) . chr(0x80 | $point & 0x3F),
        };
    }
}
