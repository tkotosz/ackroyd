<?php

declare(strict_types=1);

namespace Ackroyd\Tests\Unit\Core;

use Ackroyd\Core\ExitCode;
use Ackroyd\Core\Kind;
use Ackroyd\Core\Policy;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use stdClass;
use Turnout\Console\Command;
use Turnout\Console\Outcome;

/** ACKROYD_ALLOW: which kinds of command run. */
final class PolicyTest extends TestCase
{
    /** @return iterable<string, array{string|null, Kind}> */
    public static function allowed(): iterable
    {
        yield 'unset allows a write' => [null, Kind::Write];
        yield 'empty allows a write' => ['', Kind::Write];
        yield 'spaces allow a write' => ['  ', Kind::Write];
        yield 'read allows a read' => ['read', Kind::Read];
        yield 'a list allows a tunnel' => ['read,tunnel', Kind::Tunnel];
        yield 'spaces and case' => [' READ , Tunnel ', Kind::Tunnel];
        yield 'an empty item is skipped' => ['read,,write', Kind::Write];
    }

    #[DataProvider('allowed')]
    public function testAllowedKindsRun(?string $allow, Kind $kind): void
    {
        self::assertNull(new Policy($allow)->refuse(new Command('x:y', 'X', tags: [$kind]), new stdClass()));
    }

    public function testAKindLeftOutIsRefused(): void
    {
        $outcome = new Policy('read,tunnel')->refuse(
            new Command('cloud:fastly:purge', 'Purge', tags: [Kind::Write]),
            new stdClass(),
        );

        self::assertEquals(
            Outcome::failure('cloud:fastly:purge is a write command, and ACKROYD_ALLOW allows only read, tunnel')
                ->exitingWith(ExitCode::REFUSED),
            $outcome,
        );
    }

    public function testOnlyCommasAllowNothing(): void
    {
        $outcome = new Policy(',')->refuse(
            new Command('cloud:tunnel:list', 'List', tags: [Kind::Read]),
            new stdClass(),
        );

        self::assertEquals(
            Outcome::failure(
                'cloud:tunnel:list is a read command, and ACKROYD_ALLOW allows only nothing',
            )->exitingWith(ExitCode::REFUSED),
            $outcome,
        );
    }

    public function testANameThatIsNoKindIsRefused(): void
    {
        $outcome = new Policy('read,admin')->refuse(
            new Command('cloud:tunnel:list', 'List', tags: [Kind::Read]),
            new stdClass(),
        );

        self::assertEquals(
            Outcome::failure(
                'ACKROYD_ALLOW names "admin", which is not a kind (read, tunnel, write, exec)',
            )->exitingWith(ExitCode::REFUSED),
            $outcome,
        );
    }

    public function testACommandWithoutAKindIsRefused(): void
    {
        $outcome = new Policy(null)->refuse(new Command('x:y', 'X', tags: ['other']), new stdClass());

        self::assertEquals(
            Outcome::failure(
                'x:y says no kind (read, tunnel, write or exec), so it is not run',
            )->exitingWith(ExitCode::REFUSED),
            $outcome,
        );
    }

    public function testTheKindIsFoundAmongOtherTags(): void
    {
        self::assertNull(
            new Policy('read')->refuse(new Command('x:y', 'X', tags: ['other', Kind::Read]), new stdClass()),
        );
    }
}
