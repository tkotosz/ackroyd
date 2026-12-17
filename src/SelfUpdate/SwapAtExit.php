<?php

declare(strict_types=1);

namespace Ackroyd\SelfUpdate;

use Ackroyd\Core\ExitCode;

/**
 * The rename done when this run ends, after its output: PHP loads a phar's classes as they are
 * first used, from the file at the phar's path, so a run that replaced its own phar and went on
 * would load them from the new one and die half-way. At the end only PHP's own functions run.
 * Should the rename still fail there (the folder was checked writable just before), the download
 * is removed and the run ends with UPDATE_FAILED.
 */
final readonly class SwapAtExit implements Swap
{
    public function swap(string $download, string $phar): void
    {
        $failed = ExitCode::UPDATE_FAILED;
        register_shutdown_function(static function () use ($download, $phar, $failed): void {
            // @phpstan-ignore theCodingMachineSafe.function (Safe's functions may not be loaded yet)
            if (@rename($download, $phar)) {
                return;
            }
            $why = error_get_last()['message'] ?? 'the rename failed';
            // @phpstan-ignore theCodingMachineSafe.function (as above)
            @unlink($download);
            // @phpstan-ignore theCodingMachineSafe.function (as above)
            @fwrite(STDERR, "Not updated: can't replace $phar: $why.\n");
            exit($failed);
        });
    }
}
