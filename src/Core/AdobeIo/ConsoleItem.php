<?php

declare(strict_types=1);

namespace Ackroyd\Core\AdobeIo;

use Tkotosz\NoThrow\NoThrow;

/**
 * An organization, a project or a workspace of Adobe's Developer Console: its id, its name and
 * its title (what the Console shows: a project named `AppBuilder` may be titled `Storefront API
 * Mesh`), and an organization's IMS code (`…@AdobeOrg`), which API Mesh's API names it by.
 */
final readonly class ConsoleItem
{
    #[NoThrow]
    public function __construct(
        public string $id,
        public string $name,
        public string $title = '',
        public string $code = '',
    ) {
    }

    /** How a person knows it: its title, with its name when that differs (`Storefront API Mesh (AppBuilder)`). */
    #[NoThrow]
    public function label(): string
    {
        return match (true) {
            $this->title === '', strcasecmp($this->title, $this->name) === 0 => $this->name,
            $this->name === '' => $this->title,
            default => "$this->title ($this->name)",
        };
    }

    /** Whether it is the one asked for: its id, code, name or title, the case ignored. */
    #[NoThrow]
    public function is(string $asked): bool
    {
        foreach ([$this->id, $this->code, $this->name, $this->title] as $name) {
            if ($name !== '' && strcasecmp($name, $asked) === 0) {
                return true;
            }
        }

        return false;
    }

    /** Whether its name or title holds what was asked, the case ignored. */
    #[NoThrow]
    public function holds(string $asked): bool
    {
        $asked = strtolower($asked);

        return $asked !== ''
            && (str_contains(strtolower($this->name), $asked) || str_contains(strtolower($this->title), $asked));
    }
}
