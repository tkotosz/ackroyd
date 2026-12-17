<?php

declare(strict_types=1);

namespace Ackroyd\Tests\Unit\SelfUpdate;

use Ackroyd\SelfUpdate\AlreadyLatest;
use Ackroyd\SelfUpdate\CheckNewer;
use Ackroyd\SelfUpdate\DevelopmentBuild;
use Ackroyd\SelfUpdate\Download;
use Ackroyd\SelfUpdate\Downloaded;
use Ackroyd\SelfUpdate\FindThisPhar;
use Ackroyd\SelfUpdate\NotAPhar;
use Ackroyd\SelfUpdate\Release;
use Ackroyd\SelfUpdate\Releases;
use Ackroyd\SelfUpdate\Replace;
use Ackroyd\SelfUpdate\SelfUpdateInput;
use Ackroyd\SelfUpdate\Swap;
use Ackroyd\SelfUpdate\SwapNow;
use Ackroyd\SelfUpdate\ThisPhar;
use Ackroyd\SelfUpdate\Update;
use Ackroyd\SelfUpdate\Updated;
use Ackroyd\SelfUpdate\UpdateFailed;
use Ackroyd\SelfUpdate\UpdateRequest;
use Ackroyd\SelfUpdate\Verify;
use Ackroyd\Tests\Folders;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

use function Safe\chmod;
use function Safe\copy;
use function Safe\file_put_contents;
use function Safe\fileperms;
use function Safe\hash_file;
use function Safe\mkdir;
use function Safe\unlink;

/** The steps of self-update, on files: newer or not, downloaded, checked, put in place. */
final class UpdateStepsTest extends TestCase
{
    private string $folder;
    private string $installed;

    protected function setUp(): void
    {
        $this->folder = Folders::make('update');
        mkdir("$this->folder/release");
        mkdir("$this->folder/bin");
        $this->installed = "$this->folder/bin/ackroyd";
        file_put_contents($this->installed, 'the old phar');
        chmod($this->installed, 0o755);
    }

    protected function tearDown(): void
    {
        chmod("$this->folder/bin", 0o700);
        Folders::remove($this->folder);
    }

    /** @return iterable<string, array{string, string, bool, class-string}> */
    public static function versions(): iterable
    {
        yield 'a newer release' => ['1.2.0', '1.3.0', false, Update::class];
        yield 'a newer patch' => ['1.2.0', '1.2.1', false, Update::class];
        yield 'the same release' => ['1.2.0', '1.2.0', false, AlreadyLatest::class];
        yield 'an older release' => ['1.3.0', '1.2.0', false, AlreadyLatest::class];
        yield 'a development build' => ['dev', '1.2.0', false, DevelopmentBuild::class];
        yield 'a commit' => ['1a2b3c4', '1.2.0', false, DevelopmentBuild::class];
        yield 'commits after a release' => ['1.2.0-3-g1a2b3c4', '1.3.0', false, DevelopmentBuild::class];
        yield 'a version inside another name' => ['build-1.2.0', '1.3.0', false, DevelopmentBuild::class];
        yield 'the same, forced' => ['1.2.0', '1.2.0', true, Update::class];
        yield 'a development build, forced' => ['dev', '1.2.0', true, Update::class];
    }

    /** @param class-string $result */
    #[DataProvider('versions')]
    public function testOnlyANewerReleaseReplacesThePhar(
        string $running,
        string $latest,
        bool $force,
        string $result,
    ): void {
        $update = new Update(
            new UpdateRequest($this->installed, $running, $force),
            new Release($latest, 'file:///x', 'file:///y'),
        );

        $checked = new CheckNewer()($update);

        self::assertInstanceOf($result, $checked);
        if ($checked instanceof AlreadyLatest || $checked instanceof DevelopmentBuild) {
            self::assertSame([$running, $latest], [$checked->version, $checked->latest]);
        }
    }

    public function testFromACheckoutThereIsNoPhar(): void
    {
        self::assertEquals(new NotAPhar(), new FindThisPhar(ThisPhar::running())(new SelfUpdateInput()));
        self::assertSame('dev', ThisPhar::running()->version);
        self::assertEquals(
            new UpdateRequest('/x/ackroyd', '1.2.0', true),
            new FindThisPhar(new ThisPhar('/x/ackroyd', '1.2.0'))(new SelfUpdateInput(force: true)),
        );
        self::assertEquals(
            new UpdateRequest('/x/ackroyd', '1.2.0', false),
            new FindThisPhar(new ThisPhar('/x/ackroyd', '1.2.0'))(new SelfUpdateInput()),
        );
    }

    public function testTheReleaseIsDownloadedCheckedAndPutInPlace(): void
    {
        $update = $this->update(ReleaseFiles::make("$this->folder/release", '1.3.0'));

        $downloaded = new Download(new Releases())($update);
        self::assertInstanceOf(Downloaded::class, $downloaded);
        self::assertSame("$this->folder/bin", dirname($downloaded->file));
        self::assertMatchesRegularExpression('/^\.ackroyd-[0-9a-f]{12}\.phar$/', basename($downloaded->file));
        self::assertSame($downloaded, new Verify(new Releases())($downloaded));
        $updated = new Replace(new SwapNow())($downloaded);

        self::assertEquals(new Updated($this->installed, '1.2.0', '1.3.0'), $updated);
        self::assertFileEquals("$this->folder/release/ackroyd.phar", $this->installed);
        self::assertSame(0o755, fileperms($this->installed) & 0o777);
        self::assertSame(['ackroyd'], Folders::names("$this->folder/bin"));
    }

    public function testADownloadNotMatchingItsChecksumIsDeleted(): void
    {
        $update = $this->update(ReleaseFiles::make("$this->folder/release", '1.3.0', checksum: str_repeat('0', 64)));
        $downloaded = new Download(new Releases())($update);
        self::assertInstanceOf(Downloaded::class, $downloaded);

        self::assertEquals(
            new UpdateFailed("the download of 1.3.0 doesn't match its checksum: not installed"),
            new Verify(new Releases())($downloaded),
        );
        self::assertSame(['ackroyd'], Folders::names("$this->folder/bin"));
        self::assertStringEqualsFile($this->installed, 'the old phar');
    }

    public function testAChecksumInCapitalsAfterSpacesIsFine(): void
    {
        $release = ReleaseFiles::make("$this->folder/release", '1.3.0');
        $checksum = hash_file('sha256', "$this->folder/release/ackroyd.phar");
        file_put_contents(
            "$this->folder/release/ackroyd.phar.sha256",
            '  ' . strtoupper($checksum) . "  ackroyd.phar\n",
        );
        $downloaded = new Download(new Releases())($this->update($release));
        self::assertInstanceOf(Downloaded::class, $downloaded);

        self::assertSame($downloaded, new Verify(new Releases())($downloaded));
    }

    public function testAChecksumFileWithoutAChecksumIsRefused(): void
    {
        $update = $this->update(ReleaseFiles::make("$this->folder/release", '1.3.0', checksum: 'not found'));
        $downloaded = new Download(new Releases())($update);
        self::assertInstanceOf(Downloaded::class, $downloaded);

        self::assertInstanceOf(UpdateFailed::class, new Verify(new Releases())($downloaded));
    }

    public function testADownloadSayingAnotherVersionIsDeleted(): void
    {
        $update = $this->update(ReleaseFiles::make("$this->folder/release", '1.3.0', says: '1.1.0'));
        $downloaded = new Download(new Releases())($update);
        self::assertInstanceOf(Downloaded::class, $downloaded);

        self::assertEquals(
            new UpdateFailed("the download of 1.3.0 doesn't run on this PHP (" . PHP_VERSION . '): Ackroyd 1.1.0'),
            new Verify(new Releases())($downloaded),
        );
        self::assertSame(['ackroyd'], Folders::names("$this->folder/bin"));
    }

    public function testAMissingChecksumFileIsAFailure(): void
    {
        $release = ReleaseFiles::make("$this->folder/release", '1.3.0');
        unlink("$this->folder/release/ackroyd.phar.sha256");
        $downloaded = new Download(new Releases())($this->update($release));
        self::assertInstanceOf(Downloaded::class, $downloaded);

        self::assertInstanceOf(UpdateFailed::class, new Verify(new Releases())($downloaded));
        self::assertSame(['ackroyd'], Folders::names("$this->folder/bin"));
    }

    public function testADownloadThatFailsLeavesNothing(): void
    {
        $failed = new Download(new Releases())(
            $this->update(new Release('1.3.0', "file://$this->folder/none", 'file:///x')),
        );

        self::assertInstanceOf(UpdateFailed::class, $failed);
        self::assertSame(['ackroyd'], Folders::names("$this->folder/bin"));
    }

    public function testAFolderThatCantBeWrittenIsSaid(): void
    {
        chmod("$this->folder/bin", 0o500);

        $failed = new Download(new Releases())($this->update(ReleaseFiles::make("$this->folder/release", '1.3.0')));

        self::assertEquals(
            new UpdateFailed(
                "$this->folder/bin can't be written to: run it as the user who installed it, or install it again",
            ),
            $failed,
        );
    }

    public function testAPharThatCantBeReplacedIsSaid(): void
    {
        $update = $this->update(ReleaseFiles::make("$this->folder/release", '1.3.0'));
        copy("$this->folder/release/ackroyd.phar", "$this->folder/bin/.ackroyd-download.phar");
        $downloaded = new Downloaded($update, "$this->folder/bin/.ackroyd-download.phar");
        unlink($this->installed);

        self::assertEquals(
            new UpdateFailed("can't replace $this->installed: it is not there any more"),
            new Replace(new SwapNow())($downloaded),
        );
        self::assertSame([], Folders::names("$this->folder/bin"));
    }

    public function testAPharInAFolderItCantWriteIsNotReplaced(): void
    {
        $update = $this->update(ReleaseFiles::make("$this->folder/release", '1.3.0'));
        // the download kept apart: in a folder that can't be written, it could not be removed
        copy("$this->folder/release/ackroyd.phar", "$this->folder/release/.ackroyd-download.phar");
        $downloaded = new Downloaded($update, "$this->folder/release/.ackroyd-download.phar");
        $swap = new class implements Swap {
            public bool $asked = false;

            public function swap(string $download, string $phar): void
            {
                $this->asked = true;
            }
        };
        chmod("$this->folder/bin", 0o555);
        try {
            $failed = new Replace($swap)($downloaded);
        } finally {
            chmod("$this->folder/bin", 0o755);
        }

        self::assertEquals(
            new UpdateFailed("can't replace $this->installed: its folder is not writable"),
            $failed,
        );
        self::assertFalse($swap->asked);
        self::assertFileDoesNotExist("$this->folder/release/.ackroyd-download.phar");
        self::assertSame(['ackroyd'], Folders::names("$this->folder/bin"));
    }

    private function update(Release $release): Update
    {
        return new Update(new UpdateRequest($this->installed, '1.2.0', false), $release);
    }
}
