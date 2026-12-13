<?php

declare(strict_types=1);

namespace Ackroyd\Tests\Unit\SelfUpdate;

use Ackroyd\SelfUpdate\Release;

use function Safe\file_put_contents;
use function Safe\hash_file;
use function Safe\json_encode;

/**
 * A release as files in a folder, read through file:// addresses: the latest-release JSON, a
 * "phar" (a PHP script saying its version, as `ackroyd.phar --version` does), and its checksum.
 */
final class ReleaseFiles
{
    public static function make(
        string $folder,
        string $version,
        ?string $says = null,
        ?string $checksum = null,
    ): Release {
        $phar = "$folder/ackroyd.phar";
        file_put_contents($phar, '<?php echo "Ackroyd ' . ($says ?? $version) . '\n";');
        file_put_contents(
            "$folder/ackroyd.phar.sha256",
            ($checksum ?? hash_file('sha256', $phar)) . "  ackroyd.phar\n",
        );
        file_put_contents("$folder/latest.json", json_encode([
            'tag_name' => $version,
            'assets' => [
                ['name' => 'ackroyd.phar', 'browser_download_url' => "file://$phar"],
                ['name' => 'ackroyd.phar.sha256', 'browser_download_url' => "file://$folder/ackroyd.phar.sha256"],
            ],
        ]));

        return new Release(ltrim($version, 'v'), "file://$phar", "file://$folder/ackroyd.phar.sha256");
    }
}
