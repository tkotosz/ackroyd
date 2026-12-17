<?php

declare(strict_types=1);

namespace Ackroyd\Tests\Unit\Core;

use Ackroyd\Core\CloudErrorOutput;
use Ackroyd\Core\Error\CloudProblem;
use PHPUnit\Framework\TestCase;

/** magento-cloud's error output read: why it failed, and its message without its own advice. */
final class CloudErrorOutputTest extends TestCase
{
    public function testOutputThatIsNoMessageOfItsOwnKeepsItsLastLines(): void
    {
        $output = "Warning: one\r\ntwo\n\nthree\nfour\nfive\nConnection to ssh.example closed by remote host.\n";

        self::assertSame(
            "two\nthree\nfour\nfive\nConnection to ssh.example closed by remote host.",
            CloudErrorOutput::message($output),
        );
        self::assertSame(CloudProblem::Other, CloudErrorOutput::problem($output));
    }

    public function testALongMessageIsCut(): void
    {
        $projects = implode("\n", array_map(static fn (int $i): string => "  project$i - Made Up $i", range(1, 20)));
        $message = CloudErrorOutput::message("\n  [InvalidArgumentException]\n  Specified project not found: x\n"
            . "  Your projects are:\n$projects\n\nUsage: magento-cloud ssh\n");

        self::assertCount(12, explode("\n", $message));
        self::assertStringStartsWith("Specified project not found: x\nYour projects are:\nproject1", $message);
    }

    public function testItsAdviceIsLeftOut(): void
    {
        $output = "\n  [Some\\Namespaced\\Exception]\n  It went wrong.\n  To fix it, run:\n"
            . "    magento-cloud fix --all\n  Or try running:\n  magento-cloud other\n\n"
            . "For more information, type: magento-cloud help ssh\n";

        self::assertSame('It went wrong.', CloudErrorOutput::message($output));
        self::assertSame(
            CloudProblem::NotLoggedIn,
            CloudErrorOutput::problem("\n  [LoginRequiredException]\n  The SSO session has expired. Log in again.\n"),
        );
    }

    public function testARemoteCommandsErrorOutputIsNeverReadAsMagentoClouds(): void
    {
        $output = "[2026-12-17T10:00:00] app.ERROR: Authentication is required\n"
            . "Specified project not found: shop\nPHP Fatal error: made up\n";

        self::assertSame(CloudProblem::Other, CloudErrorOutput::problem($output));
        self::assertSame(
            "[2026-12-17T10:00:00] app.ERROR: Authentication is required\n"
            . "Specified project not found: shop\nPHP Fatal error: made up",
            CloudErrorOutput::message($output),
        );
    }

    public function testALogLinesTimeIsNoExceptionLine(): void
    {
        $output = "first\n[2026-12-17T10:00:00]\nmade up error\n";

        self::assertSame("first\n[2026-12-17T10:00:00]\nmade up error", CloudErrorOutput::message($output));
        self::assertSame(CloudProblem::Other, CloudErrorOutput::problem($output));
    }
}
