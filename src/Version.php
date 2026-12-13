<?php

declare(strict_types=1);

namespace Ackroyd;

use Tkotosz\NoThrow\NoThrow;

/** Ackroyd's version: filled in by Box when the phar is built (from the git tag); `dev` from a checkout. */
final class Version
{
    /** Box replaces the placeholder in every file it builds into the phar. */
    public const string BUILT = '@version@';

    #[NoThrow]
    public static function running(): string
    {
        // compared by its first character, not to the placeholder itself: Box would replace that too
        return str_starts_with(self::BUILT, '@') ? 'dev' : self::BUILT;
    }

    private function __construct()
    {
    }
}
