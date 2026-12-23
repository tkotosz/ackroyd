<?php

declare(strict_types=1);

namespace Ackroyd\Core;

use Tkotosz\NoThrow\NoThrow;

/** CSV as `magento-cloud` writes it: a value with a comma, a quote or a line break quoted, a quote in it doubled. */
final readonly class Csv
{
    /**
     * Each row's values, the last row too when no line break ends it; a line ending in CRLF as one
     * in LF, an empty line a row of one empty value.
     *
     * @return list<list<string>>
     */
    #[NoThrow]
    public static function rows(string $text): array
    {
        $rows = [];
        $row = [];
        $value = '';
        $quoted = false;
        $length = strlen($text);
        for ($at = 0; $at < $length; $at++) {
            $character = $text[$at];
            if ($quoted) {
                if ($character !== '"') {
                    $value .= $character;
                } elseif (($text[$at + 1] ?? '') === '"') {
                    $value .= '"';
                    $at++;
                } else {
                    $quoted = false;
                }
            } elseif ($character === '"') {
                $quoted = true;
            } elseif ($character === ',') {
                $row[] = $value;
                $value = '';
            } elseif ($character === "\n") {
                $rows[] = [...$row, $value];
                $row = [];
                $value = '';
            } elseif ($character !== "\r") {
                $value .= $character;
            }
        }
        if ($row !== [] || $value !== '') {
            $rows[] = [...$row, $value];
        }

        return $rows;
    }
}
