<?php

declare(strict_types=1);

namespace Ackroyd\Tests\Ports\Cli;

use Ackroyd\Cloud\Fastly\AclList\ListAclCommand;
use Ackroyd\Cloud\Fastly\AclList\ListAclInput;
use Ackroyd\Core\ExitCode;
use Ackroyd\Core\Fastly\FastlyApi;
use Ackroyd\Tests\FakeServer;
use Ackroyd\Tests\Folders;
use PHPUnit\Framework\TestCase;
use Turnout\Console\Outcome;
use Turnout\Console\Table;
use Turnout\Console\Tone;

/**
 * cloud:fastly:acl:list, the credentials read through the fake magento-cloud, Fastly's API the
 * fake one: every ACL, one ACL's entries, the entries holding an address, and each failure.
 */
final class FastlyAclCommandTest extends TestCase
{
    private const array ENTRY = ['ip', 'negated', 'comment', 'created', 'updated'];
    private const array HOLDING = ['acl', 'matches', 'ip', 'negated', 'comment', 'created', 'updated'];

    private string $home;
    private FakeServer $fastly;

    protected function setUp(): void
    {
        $this->home = Folders::make('home');
        $this->fastly = FakeServer::php('fastly/router.php');
    }

    protected function tearDown(): void
    {
        $this->fastly->stop();
        Folders::remove($this->home);
    }

    public function testEveryAclIsListedByNameWithItsEntriesEveryPageRead(): void
    {
        self::assertEquals(
            Outcome::table(Table::of([
                ['acl' => 'allowlist', 'entries' => 1, 'updated' => '2026-11-01T10:00:00Z'],
                ['acl' => 'big', 'entries' => 150, 'updated' => '2026-10-01T10:00:00Z'],
                ['acl' => 'blocklist', 'entries' => 4, 'updated' => '2026-12-05T10:00:00Z'],
                ['acl' => 'empty', 'entries' => 0, 'updated' => null],
                ['acl' => 'repeating', 'entries' => 100, 'updated' => '2026-10-01T10:00:00Z'],
            ], ['acl', 'entries', 'updated']))->with(Tone::Note, 'Version 12 (active): 5 ACLs, 255 entries.'),
            $this->list(new ListAclInput(project: 'abc', environment: 'staging')),
        );
    }

    public function testAnAclsEntriesAreListedOldestFirstThoseOfTheSameTimeAsFastlyListsThem(): void
    {
        self::assertEquals(
            Outcome::table(Table::of([
                ['ip' => '192.0.2.0/24', 'negated' => false, 'comment' => 'documentation range',
                    'created' => '2026-12-01T10:00:00Z', 'updated' => '2026-12-01T10:00:00Z'],
                ['ip' => '192.0.2.7', 'negated' => true, 'comment' => 'the office',
                    'created' => '2026-12-02T10:00:00Z', 'updated' => '2026-12-02T10:00:00Z'],
                ['ip' => '2001:db8::/32', 'negated' => false, 'comment' => 'IPv6 range',
                    'created' => '2026-12-03T10:00:00Z', 'updated' => '2026-12-03T10:00:00Z'],
                ['ip' => '198.18.0.0/21', 'negated' => false, 'comment' => 'benchmark',
                    'created' => '2026-12-03T10:00:00Z', 'updated' => '2026-12-05T10:00:00Z'],
            ], self::ENTRY))->with(Tone::Note, 'ACL blocklist on version 12 (active): 4 entries.'),
            $this->list(new ListAclInput('blocklist', project: 'abc', environment: 'staging')),
        );
    }

    public function testASubnetGivenAsAStringIsARangeAndAMissingCommentEmpty(): void
    {
        self::assertEquals(
            Outcome::table(Table::of([
                ['ip' => '192.0.2.7/32', 'negated' => false, 'comment' => '',
                    'created' => '2026-11-01T10:00:00Z', 'updated' => '2026-11-01T10:00:00Z'],
            ], self::ENTRY))->with(Tone::Note, 'ACL allowlist on version 12 (active): 1 entry.'),
            $this->list(new ListAclInput('allowlist', project: 'abc', environment: 'staging')),
        );
    }

    public function testAnAclOfMoreThanAPageIsReadWhole(): void
    {
        $outcome = $this->list(new ListAclInput('big', project: 'abc', environment: 'staging'));

        self::assertInstanceOf(Outcome::class, $outcome);
        self::assertSame(
            array_map(static fn (int $i): string => "198.51.100.$i", range(0, 149)),
            array_column($outcome->table->rows ?? [], 0),
        );
    }

    public function testAnEmptyAclHasNoRows(): void
    {
        self::assertEquals(
            Outcome::table(Table::of([], self::ENTRY))
                ->with(Tone::Note, 'ACL empty on version 12 (active): 0 entries.'),
            $this->list(new ListAclInput('empty', project: 'abc', environment: 'staging')),
        );
    }

    public function testTheEntriesHoldingAnAddressSayWhichAclsMatchItNegationsWinning(): void
    {
        self::assertEquals(
            Outcome::table(Table::of([
                ['acl' => 'allowlist', 'matches' => true, 'ip' => '192.0.2.7/32', 'negated' => false,
                    'comment' => '', 'created' => '2026-11-01T10:00:00Z', 'updated' => '2026-11-01T10:00:00Z'],
                ['acl' => 'blocklist', 'matches' => false, 'ip' => '192.0.2.0/24', 'negated' => false,
                    'comment' => 'documentation range', 'created' => '2026-12-01T10:00:00Z',
                    'updated' => '2026-12-01T10:00:00Z'],
                ['acl' => 'blocklist', 'matches' => false, 'ip' => '192.0.2.7', 'negated' => true,
                    'comment' => 'the office', 'created' => '2026-12-02T10:00:00Z',
                    'updated' => '2026-12-02T10:00:00Z'],
            ], self::HOLDING))->with(
                Tone::Note,
                '192.0.2.7 on version 12 (active): matched by allowlist; left out of blocklist by a negated '
                . 'entry (negations win).',
            ),
            $this->list(new ListAclInput(ip: '192.0.2.7', project: 'abc', environment: 'staging')),
        );
    }

    public function testAnAddressInARangeIsMatchedByItsAcl(): void
    {
        self::assertEquals(
            Outcome::table(Table::of([
                ['acl' => 'blocklist', 'matches' => true, 'ip' => '198.18.0.0/21', 'negated' => false,
                    'comment' => 'benchmark', 'created' => '2026-12-03T10:00:00Z',
                    'updated' => '2026-12-05T10:00:00Z'],
            ], self::HOLDING))->with(Tone::Note, '198.18.7.255 on version 12 (active): matched by blocklist.'),
            $this->list(new ListAclInput('blocklist', '198.18.7.255', 'abc', 'staging')),
        );
    }

    public function testAnIpv6AddressIsMatchedByAnIpv6Range(): void
    {
        $outcome = $this->list(new ListAclInput(ip: '2001:DB8:ffff::1', project: 'abc', environment: 'staging'));

        self::assertInstanceOf(Outcome::class, $outcome);
        self::assertSame([['blocklist', true, '2001:db8::/32']], array_map(
            static fn (array $row): array => array_slice($row, 0, 3),
            $outcome->table->rows ?? [],
        ));
    }

    public function testAnAddressOnlyANegatedEntryHoldsIsMatchedByNone(): void
    {
        $outcome = $this->list(new ListAclInput('blocklist', '192.0.2.7', 'abc', 'staging'));

        self::assertInstanceOf(Outcome::class, $outcome);
        self::assertSame(
            ['192.0.2.7 on version 12 (active): left out of blocklist by a negated entry (negations win).'],
            $outcome->messages[0]->lines,
        );
    }

    public function testAnAddressInNoEntryIsSaidForEveryAclOrTheOneNamed(): void
    {
        self::assertEquals(
            Outcome::table(Table::of([], self::HOLDING))
                ->with(Tone::Note, '198.18.8.0 on version 12 (active): in no entry of the 5 ACLs.'),
            $this->list(new ListAclInput(ip: '198.18.8.0', project: 'abc', environment: 'staging')),
        );
        self::assertEquals(
            Outcome::table(Table::of([], self::HOLDING))
                ->with(Tone::Note, '203.0.113.5 on version 12 (active): in no entry of ACL blocklist.'),
            $this->list(new ListAclInput('blocklist', '203.0.113.5', 'abc', 'staging')),
        );
    }

    public function testAnIpThatIsNotOneAddressIsRefusedBeforeAnythingIsAsked(): void
    {
        self::assertEquals(
            Outcome::invalid(['ip' => 'one IPv4 or IPv6 address, e.g. 192.0.2.7 or 2001:db8::7']),
            $this->list(new ListAclInput(ip: '192.0.2.0/24', project: 'missing')),
        );
    }

    public function testAnAclNotOnTheActiveVersionIsNotFoundItsAclsNamed(): void
    {
        self::assertEquals(
            Outcome::failure(
                'Version 12 (active) has no ACL blocked; its ACLs: allowlist, big, blocklist, empty, repeating.',
            )->exitingWith(ExitCode::NOT_FOUND),
            $this->list(new ListAclInput('blocked', project: 'abc', environment: 'staging')),
        );
    }

    public function testAVersionWithoutAclsHasNoneToNameOrList(): void
    {
        self::assertEquals(
            Outcome::failure('Version 3 (active) has no ACLs.')->exitingWith(ExitCode::NOT_FOUND),
            $this->list(new ListAclInput('blocklist', project: 'abc', environment: 'noacls')),
        );
        self::assertEquals(
            Outcome::table(Table::of([], ['acl', 'entries', 'updated']))
                ->with(Tone::Note, 'Version 3 (active): 0 ACLs, 0 entries.'),
            $this->list(new ListAclInput(project: 'abc', environment: 'noacls')),
        );
    }

    public function testOneAclAndOneEntryAreSaidSo(): void
    {
        self::assertEquals(
            Outcome::table(Table::of([
                ['acl' => 'allowlist', 'entries' => 1, 'updated' => '2026-11-01T10:00:00Z'],
            ], ['acl', 'entries', 'updated']))->with(Tone::Note, 'Version 4 (active): 1 ACL, 1 entry.'),
            $this->list(new ListAclInput(project: 'abc', environment: 'oneacl')),
        );
        self::assertEquals(
            Outcome::table(Table::of([], self::HOLDING))
                ->with(Tone::Note, '10.0.0.1 on version 4 (active): in no entry of the 1 ACL.'),
            $this->list(new ListAclInput(ip: '10.0.0.1', project: 'abc', environment: 'oneacl')),
        );
    }

    public function testAServiceWithoutAnActiveVersionHasNoAclInUse(): void
    {
        self::assertEquals(
            Outcome::failure('The service has no active version, so no ACL is in use.')
                ->exitingWith(ExitCode::NOT_FOUND),
            $this->list(new ListAclInput(project: 'abc', environment: 'inactive')),
        );
    }

    public function testAnEnvironmentWithoutFastlyIsNotFound(): void
    {
        $outcome = $this->list(new ListAclInput(project: 'abc', environment: 'integration'));

        self::assertInstanceOf(Outcome::class, $outcome);
        self::assertSame(ExitCode::NOT_FOUND, $outcome->code);
        self::assertStringStartsWith('integration has no Fastly credentials', $outcome->messages[0]->lines[0]);
    }

    public function testEachOfFastlysFailuresIsSaid(): void
    {
        self::assertEquals(
            Outcome::failure(
                'Fastly answered GET /service/svc123/details with HTTP 401.',
                'Provided credentials are missing or invalid',
            )->exitingWith(ExitCode::FASTLY_FAILED),
            $this->list(new ListAclInput(project: 'badtoken', environment: 'staging')),
        );
        self::assertEquals(
            Outcome::failure(
                'Fastly answered GET /service/svc789/version/5/acl with HTTP 404.',
                "Record not found: Couldn't find /service/svc789/version/5/acl",
            )->exitingWith(ExitCode::FASTLY_FAILED),
            $this->list(new ListAclInput(project: 'abc', environment: 'aclsfail')),
        );
        self::assertEquals(
            Outcome::failure(
                'Fastly answered GET /service/svc790/acl/acl-gone/entries?per_page=100&page=1 with HTTP 404.',
                "Record not found: Couldn't find /service/svc790/acl/acl-gone/entries",
            )->exitingWith(ExitCode::FASTLY_FAILED),
            $this->list(new ListAclInput(project: 'abc', environment: 'entriesfail')),
        );
    }

    private function list(ListAclInput $input): mixed
    {
        return Run::command(
            ListAclCommand::class,
            $input,
            $this->home,
            [FastlyApi::class => new FastlyApi("http://127.0.0.1:{$this->fastly->port}")],
        );
    }
}
