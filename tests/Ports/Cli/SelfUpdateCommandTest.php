<?php

declare(strict_types=1);

namespace Ackroyd\Tests\Ports\Cli;

use Ackroyd\Core\ExitCode;
use Ackroyd\SelfUpdate\Releases;
use Ackroyd\SelfUpdate\SelfUpdateCommand;
use Ackroyd\SelfUpdate\SelfUpdateInput;
use Ackroyd\SelfUpdate\Swap;
use Ackroyd\SelfUpdate\SwapNow;
use Ackroyd\SelfUpdate\ThisPhar;
use Ackroyd\Tests\Folders;
use Ackroyd\Tests\Unit\SelfUpdate\ReleaseFiles;
use PHPUnit\Framework\TestCase;
use Turnout\Console\Outcome;

use function Safe\file_put_contents;
use function Safe\mkdir;

/** self-update, from releases kept as files: replaced, already the latest, or refused with a reason. */
final class SelfUpdateCommandTest extends TestCase
{
    private string $folder;
    private string $installed;

    protected function setUp(): void
    {
        $this->folder = Folders::make('self-update');
        mkdir("$this->folder/release");
        $this->installed = "$this->folder/ackroyd";
        file_put_contents($this->installed, 'the old phar');
    }

    protected function tearDown(): void
    {
        Folders::remove($this->folder);
    }

    public function testANewerReleaseReplacesThePhar(): void
    {
        ReleaseFiles::make("$this->folder/release", 'v1.3.0');

        self::assertEquals(
            Outcome::success("Updated Ackroyd from 1.2.0 to 1.3.0 ($this->installed)."),
            $this->update('1.2.0'),
        );
        self::assertFileEquals("$this->folder/release/ackroyd.phar", $this->installed);
    }

    public function testTheLatestIsLeftAsItIs(): void
    {
        ReleaseFiles::make("$this->folder/release", '1.2.0');

        self::assertEquals(
            Outcome::success('Ackroyd 1.2.0 is the latest (the latest release is 1.2.0).'),
            $this->update('1.2.0'),
        );
        self::assertStringEqualsFile($this->installed, 'the old phar');
    }

    public function testADevelopmentBuildNeedsForce(): void
    {
        ReleaseFiles::make("$this->folder/release", '1.2.0');

        self::assertEquals(
            Outcome::failure(
                'This is a development build (dev), not a release: --force replaces it with 1.2.0.',
            )->exitingWith(ExitCode::UPDATE_FAILED),
            $this->update('dev'),
        );
        self::assertEquals(
            Outcome::success("Updated Ackroyd from dev to 1.2.0 ($this->installed)."),
            $this->update('dev', force: true),
        );
    }

    public function testAFailureLeavesThePharAsItWas(): void
    {
        ReleaseFiles::make("$this->folder/release", '1.3.0', checksum: str_repeat('a', 64));

        self::assertEquals(
            Outcome::failure(
                "Not updated: the download of 1.3.0 doesn't match its checksum: not installed.",
            )->exitingWith(ExitCode::UPDATE_FAILED),
            $this->update('1.2.0'),
        );
        self::assertStringEqualsFile($this->installed, 'the old phar');
    }

    public function testFromACheckoutThereIsNothingToReplace(): void
    {
        self::assertEquals(
            Outcome::failure(
                'self-update replaces the phar, and this runs from a checkout: update it with git instead.',
            )->exitingWith(ExitCode::UPDATE_FAILED),
            Run::command(SelfUpdateCommand::class, new SelfUpdateInput(), $this->folder),
        );
    }

    private function update(string $running, bool $force = false): mixed
    {
        return Run::command(SelfUpdateCommand::class, new SelfUpdateInput($force), $this->folder, [
            ThisPhar::class => new ThisPhar($this->installed, $running),
            Releases::class => new Releases("file://$this->folder/release/latest.json"),
            Swap::class => new SwapNow(),
        ]);
    }
}
