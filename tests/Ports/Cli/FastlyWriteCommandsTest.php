<?php

declare(strict_types=1);

namespace Ackroyd\Tests\Ports\Cli;

use Ackroyd\Cloud\Fastly\AclAdd\AddAclEntryCommand;
use Ackroyd\Cloud\Fastly\AclAdd\AddAclEntryInput;
use Ackroyd\Cloud\Fastly\AclRemove\RemoveAclEntryCommand;
use Ackroyd\Cloud\Fastly\AclRemove\RemoveAclEntryInput;
use Ackroyd\Cloud\Fastly\Purge\PurgeFastlyCommand;
use Ackroyd\Cloud\Fastly\Purge\PurgeFastlyInput;
use Ackroyd\Core\ConfirmProduction;
use Ackroyd\Core\ExitCode;
use Ackroyd\Core\Fastly\FastlyApi;
use Ackroyd\Tests\FakeServer;
use Ackroyd\Tests\Folders;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Turnout\Console\Outcome;
use Turnout\Console\Table;
use Turnout\Console\Tone;
use Turnout\Pipeline\Answer;
use Turnout\Pipeline\AnswersBy;

use function Safe\file_get_contents;

/**
 * cloud:fastly:purge, cloud:fastly:acl:add and cloud:fastly:acl:remove, the credentials read
 * through the fake magento-cloud, Fastly's API the fake one, which writes down every write it is
 * sent: what each sends and prints, that nothing is sent when it refuses, and each failure answered.
 */
final class FastlyWriteCommandsTest extends TestCase
{
    private const array ENTRY_COLUMNS = ['ip', 'negated', 'comment', 'created'];

    private string $home;
    private string $log;
    private FakeServer $fastly;

    protected function setUp(): void
    {
        $this->home = Folders::make('home');
        $this->log = "$this->home/fastly-writes.log";
        $this->fastly = FakeServer::php('fastly/router.php', ['FAKE_FASTLY_LOG' => $this->log]);
    }

    protected function tearDown(): void
    {
        $this->fastly->stop();
        Folders::remove($this->home);
    }

    public function testAUrlOnTheServicesDomainIsPurged(): void
    {
        self::assertEquals(
            Outcome::success(
                'Purged https://www.example.com/page?id=1 from Fastly service svc123 (purge id purge-url-1).',
                'The next request for it goes to the origin.',
            ),
            $this->purge(new PurgeFastlyInput('abc', 'staging', url: 'https://www.example.com/page?id=1')),
        );
        self::assertSame(['POST /purge/www.example.com/page?id=1'], $this->writes());
    }

    public function testAUrlOnAWildcardDomainIsTheServicesToo(): void
    {
        $this->purge(new PurgeFastlyInput('abc', 'staging', url: 'http://Store.Shop.Example.com/cart'));

        self::assertSame(['POST /purge/Store.Shop.Example.com/cart'], $this->writes());
    }

    public function testAUrlIsTakenTrimmedItsSchemeInAnyCase(): void
    {
        $this->purge(new PurgeFastlyInput('abc', 'staging', url: ' HTTPS://www.example.com/page '));

        self::assertSame(['POST /purge/www.example.com/page'], $this->writes());
    }

    public function testAUrlPurgeTheVclRefusesIsSaidWithThePurgeThatWorks(): void
    {
        self::assertEquals(
            Outcome::failure(
                'Fastly refused to purge https://www.example.com/refused (HTTP 403: Error 403 Forbidden.).',
                'A URL purge runs through the service\'s own VCL, which refused it (the token was not the problem). '
                . 'Purge the surrogate key of what it shows (--key), as Adobe Commerce does, or everything (--all).',
            )->exitingWith(ExitCode::FASTLY_FAILED),
            $this->purge(new PurgeFastlyInput('abc', 'staging', url: 'https://www.example.com/refused')),
        );
    }

    public function testABlankUrlIsNoneGiven(): void
    {
        $this->purge(new PurgeFastlyInput('abc', 'staging', url: '  ', key: 'k'));

        self::assertSame(['POST /service/svc123/purge/k'], $this->writes());
    }

    /** @return iterable<string, array{string}> */
    public static function otherHosts(): iterable
    {
        yield 'a wildcard domain\'s own name' => ['https://shop.example.com/page'];
        yield 'a host ending like a wildcard domain' => ['https://evilshop.example.com/page'];
    }

    #[DataProvider('otherHosts')]
    public function testAWildcardDomainHoldsOnlyItsSubdomains(string $url): void
    {
        $outcome = $this->purge(new PurgeFastlyInput('abc', 'staging', url: $url));

        self::assertInstanceOf(Outcome::class, $outcome);
        self::assertSame(ExitCode::NOT_FOUND, $outcome->code);
        self::assertSame([], $this->writes());
    }

    public function testAUrlOfAnotherHostIsNotPurged(): void
    {
        self::assertEquals(
            Outcome::failure(
                'other.example.org is not a domain of Fastly service svc123: nothing was purged.',
                'Its domains: *.shop.example.com, www.example.com.',
            )->exitingWith(ExitCode::NOT_FOUND),
            $this->purge(new PurgeFastlyInput('abc', 'staging', url: 'https://other.example.org/page')),
        );
        self::assertSame([], $this->writes());
    }

    public function testASurrogateKeyIsPurged(): void
    {
        self::assertEquals(
            Outcome::success(
                'Purged surrogate key cat_p 12 from Fastly service svc123 (purge id purge-key-1).',
                'Everything cached with that key: the next request for each goes to the origin.',
            ),
            $this->purge(new PurgeFastlyInput('abc', 'staging', key: ' cat_p 12 ')),
        );
        self::assertSame(['POST /service/svc123/purge/cat_p%2012'], $this->writes());
    }

    public function testAKeyOrAUrlIsSoftPurgedWhenAsked(): void
    {
        self::assertEquals(
            Outcome::success(
                'Soft-purged surrogate key ch_demo_en from Fastly service svc123 (purge id purge-key-1): marked stale.',
                'Served stale while the next request revalidates it (within its stale-while-revalidate time), then '
                . 'fresh from the origin.',
            ),
            $this->purge(new PurgeFastlyInput('abc', 'staging', key: 'ch_demo_en', soft: true)),
        );
        $this->purge(new PurgeFastlyInput('abc', 'staging', url: 'https://www.example.com/page', soft: true));

        self::assertSame(
            ['POST /service/svc123/purge/ch_demo_en [soft]', 'POST /purge/www.example.com/page [soft]'],
            $this->writes(),
        );
    }

    public function testEverythingIsPurged(): void
    {
        self::assertEquals(
            Outcome::success(
                'Purged everything from Fastly service svc123.',
                'Every request goes to the origin until the cache fills again.',
            ),
            $this->purge(new PurgeFastlyInput('abc', 'staging', all: true)),
        );
        self::assertSame(['POST /service/svc123/purge_all'], $this->writes());
    }

    /** @return iterable<string, array{PurgeFastlyInput, array<string, string>}> */
    public static function badPurges(): iterable
    {
        yield 'nothing' => [
            new PurgeFastlyInput('abc', 'staging', key: ' '),
            ['purge' => 'one of --url, --key and --all'],
        ];
        yield 'two' => [
            new PurgeFastlyInput('abc', 'staging', key: 'k', all: true),
            ['purge' => 'one of --url, --key and --all, not more'],
        ];
        yield 'everything, softly' => [
            new PurgeFastlyInput('abc', 'staging', all: true, soft: true),
            ['soft' => 'not with --all: Fastly purges everything only hard'],
        ];
        yield 'a URL of another scheme' => [
            new PurgeFastlyInput('abc', 'staging', url: 'ftp://www.example.com/page'),
            ['url' => 'an http or https URL, e.g. https://www.example.com/page'],
        ];
        foreach (['.', '..'] as $key) {
            yield "relative key $key" => [
                new PurgeFastlyInput('abc', 'staging', key: $key),
                ['key' => 'a surrogate key other than . or ..'],
            ];
        }
        yield 'credentials' => [
            new PurgeFastlyInput('abc', 'staging', url: 'https://user:pass@www.example.com/page'),
            ['url' => 'a URL without credentials'],
        ];
        yield 'parent directory' => [
            new PurgeFastlyInput('abc', 'staging', url: 'https://www.example.com/../other.example.org/page'),
            ['url' => 'a URL without parent directory segments'],
        ];
        yield 'no URL' => [
            new PurgeFastlyInput('abc', 'staging', url: 'www.example.com/page'),
            ['url' => 'an http or https URL, e.g. https://www.example.com/page'],
        ];
    }

    /** @param array<string, string> $problems */
    #[DataProvider('badPurges')]
    public function testOptionsThatDontSayOnePurgeAreRefusedBeforeAnythingIsAsked(
        PurgeFastlyInput $input,
        array $problems,
    ): void {
        self::assertEquals(Outcome::invalid($problems), $this->purge($input));
        self::assertSame([], $this->writes());
    }

    public function testProductionIsAskedAboutAndNothingSentWithoutAYes(): void
    {
        $answers = new AnswersBy(Answer::to(ConfirmProduction::class, static fn (ConfirmProduction $q): ?bool => null));

        $outcome = $this->purge(new PurgeFastlyInput('abc', 'production', all: true), $answers);

        self::assertEquals(
            [new ConfirmProduction('production', 'purge everything from its Fastly cache')],
            $answers->asked(),
        );
        self::assertEquals(
            Outcome::failure(
                'production is a production environment: confirm it in a terminal, or add --allow-production.',
            )->exitingWith(ExitCode::REFUSED),
            $outcome,
        );
        self::assertSame([], $this->writes());
    }

    public function testProductionAnsweredNoSendsNothing(): void
    {
        $answers = new AnswersBy(Answer::to(ConfirmProduction::class, static fn (ConfirmProduction $q): bool => false));

        self::assertEquals(
            Outcome::failure('Not confirmed: nothing was done on production.')->exitingWith(ExitCode::REFUSED),
            $this->remove(new RemoveAclEntryInput('blocklist', '198.18.0.0/21', 'abc', 'production'), $answers),
        );
        self::assertSame([], $this->writes());
    }

    public function testAnEntryOnProductionIsAskedAbout(): void
    {
        $answers = new AnswersBy(Answer::to(ConfirmProduction::class, static fn (ConfirmProduction $q): ?bool => null));

        $outcome = $this->add(
            new AddAclEntryInput('blocklist', '203.0.113.9', project: 'abc', environment: 'production'),
            $answers,
        );

        self::assertEquals(
            [new ConfirmProduction('production', 'add 203.0.113.9 to edge ACL blocklist')],
            $answers->asked(),
        );
        self::assertInstanceOf(Outcome::class, $outcome);
        self::assertSame(ExitCode::REFUSED, $outcome->code);
        self::assertSame([], $this->writes());
    }

    public function testProductionAllowedIsNotAskedAbout(): void
    {
        $answers = new AnswersBy();

        $this->purge(new PurgeFastlyInput('abc', 'production', key: 'k', allowProduction: true), $answers);

        self::assertSame([], $answers->asked());
        self::assertSame(['POST /service/svc123/purge/k'], $this->writes());
    }

    public function testAnEntryIsAddedAndAVclNotCheckingItsAclSaid(): void
    {
        self::assertEquals(
            Outcome::table(Table::of([[
                'ip' => '203.0.113.0/24',
                'negated' => false,
                'comment' => 'a test',
                'created' => '2026-12-17T10:00:00Z',
            ]], self::ENTRY_COLUMNS))->with(
                Tone::Note,
                'Added 203.0.113.0/24 to ACL blocklist on version 12 (active): live at once, no new version.',
                'Remove it with: cloud:fastly:acl:remove blocklist 203.0.113.0/24',
            )->with(
                Tone::Warning,
                'The VCL of version 12 never checks ACL blocklist (… ~ blocklist): the entry changes nothing until it '
                . 'does.',
            ),
            $this->add(new AddAclEntryInput('blocklist', '203.0.113.0/24', ' a test ', 'abc', 'staging')),
        );
        self::assertSame(
            ['POST /service/svc123/acl/acl-block/entry ip=203.0.113.0&negated=0&comment=a+test&subnet=24'],
            $this->writes(),
        );
    }

    public function testAnAddressIsAddedWithoutASubnetToAnAclTheVclChecks(): void
    {
        $outcome = $this->add(
            new AddAclEntryInput('allowlist', '2001:0db8:0:0::7/128', project: 'abc', environment: 'oneacl'),
        );

        self::assertInstanceOf(Outcome::class, $outcome);
        self::assertCount(1, $outcome->messages, 'no warning: version 4 checks allowlist');
        self::assertSame(
            ['POST /service/svc321/acl/acl-allow/entry ip=2001%3Adb8%3A%3A7&negated=0&comment='],
            $this->writes(),
        );
    }

    /** @return iterable<string, array{string, string, string}> */
    public static function alreadyThere(): iterable
    {
        yield 'a range' => ['blocklist', '192.0.2.0/24', '192.0.2.0/24'];
        yield 'an address, held with its /32' => ['allowlist', '192.0.2.7', '192.0.2.7/32'];
        yield 'an IPv6 range written otherwise' => ['blocklist', '2001:0DB8:0::/32', '2001:db8::/32'];
    }

    #[DataProvider('alreadyThere')]
    public function testAnEntryAlreadyThereIsNotAddedAgain(string $acl, string $ip, string $held): void
    {
        $outcome = $this->add(new AddAclEntryInput($acl, $ip, project: 'abc', environment: 'staging'));

        self::assertInstanceOf(Outcome::class, $outcome);
        self::assertSame($held, $outcome->table?->rows[0][0]);
        self::assertStringEndsWith(': nothing was added.', $outcome->messages[0]->lines[0]);
        self::assertSame([], $this->writes());
    }

    public function testANegatedEntryAlreadyThereIsSaidSo(): void
    {
        $outcome = $this->add(new AddAclEntryInput('blocklist', '192.0.2.7', project: 'abc', environment: 'staging'));

        self::assertInstanceOf(Outcome::class, $outcome);
        self::assertSame(
            'ACL blocklist on version 12 (active) already holds 192.0.2.7, negated (left out): nothing was added.',
            $outcome->messages[0]->lines[0],
        );
    }

    /** @return iterable<string, array{string}> */
    public static function notRanges(): iterable
    {
        yield 'a name' => ['example.com'];
        yield 'a subnet too long' => ['192.0.2.0/33'];
        yield 'a subnet that is no number' => ['192.0.2.0/x'];
        yield 'a negative subnet' => ['2001:db8::/-1'];
    }

    #[DataProvider('notRanges')]
    public function testAnAddressThatIsNoneIsRefusedBeforeAnythingIsAsked(string $ip): void
    {
        $problems = ['ip' => 'an IPv4 or IPv6 address or range, e.g. 192.0.2.7, 192.0.2.0/24 or 2001:db8::/32'];

        $add = $this->add(new AddAclEntryInput('blocklist', $ip, project: 'abc'));
        $remove = $this->remove(new RemoveAclEntryInput('blocklist', $ip, 'abc'));

        self::assertEquals(Outcome::invalid($problems), $add);
        self::assertEquals(Outcome::invalid($problems), $remove);
    }

    public function testAnAclThatIsNotThereIsNotFound(): void
    {
        $outcome = $this->add(new AddAclEntryInput('nope', '192.0.2.1', project: 'abc', environment: 'staging'));

        self::assertInstanceOf(Outcome::class, $outcome);
        self::assertSame(ExitCode::NOT_FOUND, $outcome->code);
        self::assertStringStartsWith(
            'Version 12 (active) has no ACL nope; its ACLs: ',
            $outcome->messages[0]->lines[0],
        );
        self::assertSame([], $this->writes());
    }

    public function testAnAnswerWithoutTheEntryIsAFailure(): void
    {
        self::assertEquals(
            Outcome::failure(
                'Fastly answered POST /service/svc123/acl/acl-block/entry with HTTP 200.',
                'no entry in the answer',
            )->exitingWith(ExitCode::FASTLY_FAILED),
            $this->add(new AddAclEntryInput('blocklist', '203.0.113.9', 'empty', 'abc', 'staging')),
        );
    }

    public function testFastlyRefusingTheEntryIsSaid(): void
    {
        self::assertEquals(
            Outcome::failure(
                'Fastly answered POST /service/svc123/acl/acl-block/entry with HTTP 400.',
                'Bad request: Invalid value for ip',
            )->exitingWith(ExitCode::FASTLY_FAILED),
            $this->add(new AddAclEntryInput('blocklist', '203.0.113.9', 'refused', 'abc', 'staging')),
        );
    }

    public function testTheEntryOfExactlyThatRangeIsRemoved(): void
    {
        self::assertEquals(
            Outcome::table(Table::of([[
                'ip' => '198.18.0.0/21',
                'negated' => false,
                'comment' => 'benchmark',
                'created' => '2026-12-03T10:00:00Z',
            ]], self::ENTRY_COLUMNS))->with(
                Tone::Note,
                'Removed 198.18.0.0/21 from ACL blocklist on version 12 (active): live at once, no new version.',
            ),
            $this->remove(new RemoveAclEntryInput('blocklist', '198.18.0.0/21', 'abc', 'staging')),
        );
        self::assertSame(['DELETE /service/svc123/acl/acl-block/entry/e3'], $this->writes());
    }

    public function testAnAddressInsideARangeIsNotRemoved(): void
    {
        self::assertEquals(
            Outcome::failure(
                'ACL blocklist on version 12 (active) has no entry 198.18.0.5: nothing was removed.',
                'Only an entry of exactly that address or range is removed. The entries holding an address: '
                . 'cloud:fastly:acl:list blocklist --ip 198.18.0.5',
            )->exitingWith(ExitCode::NOT_FOUND),
            $this->remove(new RemoveAclEntryInput('blocklist', '198.18.0.5', 'abc', 'staging')),
        );
        self::assertSame([], $this->writes());
    }

    public function testAnEntryWrittenOtherwiseIsRemoved(): void
    {
        $this->remove(new RemoveAclEntryInput('allowlist', '192.0.2.7/32', 'abc', 'oneacl'));

        self::assertSame(['DELETE /service/svc321/acl/acl-allow/entry/e5'], $this->writes());
    }

    private function purge(PurgeFastlyInput $input, ?AnswersBy $answers = null): mixed
    {
        return Run::command(PurgeFastlyCommand::class, $input, $this->home, $this->api(), $answers);
    }

    private function add(AddAclEntryInput $input, ?AnswersBy $answers = null): mixed
    {
        return Run::command(AddAclEntryCommand::class, $input, $this->home, $this->api(), $answers);
    }

    private function remove(RemoveAclEntryInput $input, ?AnswersBy $answers = null): mixed
    {
        return Run::command(RemoveAclEntryCommand::class, $input, $this->home, $this->api(), $answers);
    }

    /** @return array<class-string, object> */
    private function api(): array
    {
        return [FastlyApi::class => new FastlyApi("http://127.0.0.1:{$this->fastly->port}")];
    }

    /** @return list<string> the writes the fake Fastly was sent, in order */
    private function writes(): array
    {
        if (!is_file($this->log)) {
            return [];
        }

        return array_values(array_filter(
            explode("\n", file_get_contents($this->log)),
            static fn (string $line): bool => $line !== '',
        ));
    }
}
