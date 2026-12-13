<?php

declare(strict_types=1);

namespace Ackroyd\Tests\Unit\SelfUpdate;

use Ackroyd\SelfUpdate\Release;
use Ackroyd\SelfUpdate\Releases;
use Ackroyd\SelfUpdate\UpdateFailed;
use Ackroyd\Tests\Folders;
use PHPUnit\Framework\TestCase;

use function Safe\file_put_contents;
use function Safe\hash_file;
use function Safe\json_encode;

/** The latest release, read from a JSON document as GitHub's API gives it. */
final class ReleasesTest extends TestCase
{
    private string $folder;

    protected function setUp(): void
    {
        $this->folder = Folders::make('releases');
    }

    protected function tearDown(): void
    {
        Folders::remove($this->folder);
    }

    public function testTheLatestReleaseAndItsFiles(): void
    {
        $release = ReleaseFiles::make($this->folder, 'v1.2.0');

        self::assertEquals($release, new Releases("file://$this->folder/latest.json")->latest());
        self::assertSame('1.2.0', $release->version);
    }

    public function testAReleaseWithoutItsPharIsRefused(): void
    {
        file_put_contents("$this->folder/latest.json", json_encode([
            'tag_name' => '1.2.0',
            'assets' => [['name' => 'ackroyd.phar.sha256', 'browser_download_url' => 'file:///x'], ['name' => 'other']],
        ]));

        self::assertEquals(
            new UpdateFailed('the release 1.2.0 has no ackroyd.phar'),
            new Releases("file://$this->folder/latest.json")->latest(),
        );
    }

    public function testAReleaseWithoutItsChecksumIsRefused(): void
    {
        file_put_contents("$this->folder/latest.json", json_encode([
            'tag_name' => '1.2.0',
            'assets' => [['name' => 'ackroyd.phar', 'browser_download_url' => 'file:///x']],
        ]));

        self::assertEquals(
            new UpdateFailed('the release 1.2.0 has no ackroyd.phar.sha256'),
            new Releases("file://$this->folder/latest.json")->latest(),
        );
    }

    public function testAssetsThatAreNotFilesAreLeftOut(): void
    {
        file_put_contents("$this->folder/latest.json", json_encode([
            'tag_name' => '1.2.0',
            'assets' => [
                'not an asset',
                ['name' => 1, 'browser_download_url' => 'file:///x'],
                ['name' => 'ackroyd.phar'],
                ['name' => 'ackroyd.phar', 'browser_download_url' => 'file:///phar'],
                ['name' => 'ackroyd.phar.sha256', 'browser_download_url' => 'file:///sum'],
            ],
        ]));

        self::assertEquals(
            new Release('1.2.0', 'file:///phar', 'file:///sum'),
            new Releases("file://$this->folder/latest.json")->latest(),
        );
    }

    public function testADocumentWithoutAVersionIsRefused(): void
    {
        file_put_contents("$this->folder/latest.json", '{"message": "Not Found"}');

        self::assertEquals(
            new UpdateFailed("the latest release (file://$this->folder/latest.json) names no version"),
            new Releases("file://$this->folder/latest.json")->latest(),
        );
    }

    public function testAnUnreadableAddressIsAFailure(): void
    {
        $failed = new Releases("file://$this->folder/none.json")->latest();

        self::assertInstanceOf(UpdateFailed::class, $failed);
        self::assertStringStartsWith("can't read the latest release (file://$this->folder/none.json)", $failed->why);
    }

    public function testFilesAreDownloadedAndRead(): void
    {
        $release = ReleaseFiles::make($this->folder, '1.2.0');
        $releases = new Releases();

        self::assertNull($releases->download($release->pharUrl, "$this->folder/copy"));
        self::assertFileEquals("$this->folder/ackroyd.phar", "$this->folder/copy");
        $checksum = $releases->read($release->checksumUrl);
        self::assertIsString($checksum);
        self::assertSame(hash_file('sha256', "$this->folder/ackroyd.phar") . "  ackroyd.phar\n", $checksum);
        self::assertInstanceOf(
            UpdateFailed::class,
            $releases->download("file://$this->folder/none", "$this->folder/x"),
        );
        self::assertInstanceOf(UpdateFailed::class, $releases->read("file://$this->folder/none"));
        self::assertInstanceOf(Release::class, new Releases("file://$this->folder/latest.json")->latest());
    }
}
