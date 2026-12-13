<?php

declare(strict_types=1);

namespace Ackroyd\Core;

use RuntimeException;
use Safe\Exceptions\FilesystemException;
use Tkotosz\NoThrow\NoThrow;

use function Safe\mkdir;

/**
 * The user's folder of Ackroyd's own, `~/.ackroyd/` (or `ACKROYD_HOME`): the only place it writes.
 * A folder in it is made when first needed, readable by the user alone.
 */
final readonly class Home
{
    #[NoThrow]
    public function __construct(public string $path)
    {
    }

    /**
     * @param string|null $ackroydHome `ACKROYD_HOME`
     * @param string|null $home `HOME`
     * @throws RuntimeException when neither is set
     */
    public static function of(?string $ackroydHome, ?string $home): self
    {
        if ($ackroydHome !== null && $ackroydHome !== '') {
            return new self(rtrim($ackroydHome, '/'));
        }
        if ($home !== null && $home !== '') {
            return new self(rtrim($home, '/') . '/.ackroyd');
        }

        throw new RuntimeException('Neither ACKROYD_HOME nor HOME is set: Ackroyd has nowhere to keep its files');
    }

    /**
     * A folder in it, made when missing.
     *
     * @throws RuntimeException when it can't be made
     */
    public function folder(string $name): string
    {
        $folder = "$this->path/$name";
        if (is_dir($folder)) {
            return $folder;
        }
        try {
            mkdir($folder, 0o700, true);
        } catch (FilesystemException $failed) {
            if (!is_dir($folder)) {
                throw new RuntimeException("Can't make $folder: {$failed->getMessage()}", previous: $failed);
            }
        }

        return $folder;
    }
}
