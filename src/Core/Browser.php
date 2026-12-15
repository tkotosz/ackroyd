<?php

declare(strict_types=1);

namespace Ackroyd\Core;

use Symfony\Component\Process\Exception\ExceptionInterface;
use Symfony\Component\Process\Process;
use Tkotosz\NoThrow\NoThrow;

/**
 * The user's browser, opened on a page: the program given by `ACKROYD_BROWSER`, else `open` on
 * macOS and `xdg-open` elsewhere. Run without a shell, the address as its only argument.
 */
final readonly class Browser
{
    public const string SETTING = 'ACKROYD_BROWSER';

    #[NoThrow]
    public function __construct(private string $binary, private float $timeout = 30.0)
    {
    }

    /** The program that opens a page on this system, when none is named. */
    #[NoThrow]
    public static function default(): string
    {
        return PHP_OS_FAMILY === 'Darwin' ? 'open' : 'xdg-open';
    }

    /** @return string|null why it could not be opened, or null when it was */
    public function open(string $url): ?string
    {
        $process = new Process([$this->binary, $url], timeout: $this->timeout);
        try {
            $process->run();
        } catch (ExceptionInterface $failed) {
            return "$this->binary failed: {$failed->getMessage()}";
        }
        $code = (int) $process->getExitCode();
        if ($code === 127 || $code === 126) {
            return "can't run $this->binary: install it, or name another with " . self::SETTING;
        }

        return $code === 0 ? null : "$this->binary ended with exit code $code";
    }
}
