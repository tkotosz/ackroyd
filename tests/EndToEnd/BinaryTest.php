<?php

declare(strict_types=1);

namespace Ackroyd\Tests\EndToEnd;

use Ackroyd\Tests\Folders;
use PHPUnit\Framework\TestCase;

/** bin/ackroyd of the checkout, run in a folder of its own on the fakes. */
final class BinaryTest extends TestCase
{
    private Tool $tool;

    protected function setUp(): void
    {
        $this->tool = new Tool(
            [PHP_BINARY, dirname(__DIR__, 2) . '/bin/ackroyd'],
            Folders::make('cwd'),
            Folders::make('home'),
        );
    }

    protected function tearDown(): void
    {
        Folders::remove($this->tool->folder);
        Folders::remove($this->tool->home);
    }

    public function testItSaysItIsADevelopmentVersion(): void
    {
        $ran = $this->tool->run(['--version', '--no-ansi']);

        self::assertSame(0, $ran->code);
        self::assertSame('Ackroyd dev', trim($ran->output));
    }

    public function testListShowsEveryCommandWithItsKind(): void
    {
        Journeys::listShowsEveryCommandWithItsKind($this->tool);
    }

    public function testTheGuideAppearsOnlyInGeneralTextHelpAndLists(): void
    {
        Journeys::theGuideAppearsOnlyInGeneralTextHelpAndLists($this->tool);
    }

    public function testACommandCanBeInspectedWithoutRunningIt(): void
    {
        Journeys::aCommandCanBeInspectedWithoutRunningIt($this->tool);
    }

    public function testAKindNotAllowedIsRefused(): void
    {
        Journeys::aKindNotAllowedIsRefused($this->tool);
    }

    public function testAProxyIsOpenedListedAndClosed(): void
    {
        Journeys::aProxyIsOpenedListedAndClosed($this->tool);
    }

    public function testACommandRunsThroughAProxy(): void
    {
        Journeys::aCommandRunsThroughAProxy($this->tool);
    }

    public function testAFailureHasItsOwnExitCode(): void
    {
        Journeys::aFailureHasItsOwnExitCode($this->tool);
    }

    public function testAStatementIsReadFromTheStandardInput(): void
    {
        Journeys::aStatementIsReadFromTheStandardInput($this->tool);
    }

    public function testProductionWithoutATerminalNeedsAllowProduction(): void
    {
        Journeys::productionWithoutATerminalNeedsAllowProduction($this->tool);
    }

    public function testWithoutAckroydHomeItWritesUnderHome(): void
    {
        $ran = $this->tool->run(['cloud:proxy:open'], ['ACKROYD_HOME' => '', 'HOME' => $this->tool->home]);

        self::assertSame(0, $ran->code, $ran->errors);
        self::assertSame(['.ackroyd'], Folders::names($this->tool->home));
    }
}
