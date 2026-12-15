<?php

declare(strict_types=1);

namespace Ackroyd\Tests\Ports\Cli;

use Ackroyd\Cloud\Fastly\Vcl\ShowVclCommand;
use Ackroyd\Cloud\Fastly\Vcl\ShowVclInput;
use Ackroyd\Cloud\Fastly\Versions\ListVersionsCommand;
use Ackroyd\Cloud\Fastly\Versions\ListVersionsInput;
use Ackroyd\Core\ExitCode;
use Ackroyd\Core\Fastly\FastlyApi;
use Ackroyd\Tests\FakeServer;
use Ackroyd\Tests\Folders;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Turnout\Console\Outcome;
use Turnout\Console\Table;
use Turnout\Console\Tone;

use function Safe\file_get_contents;

/**
 * cloud:fastly:vcl and cloud:fastly:versions, the credentials read through the fake magento-cloud,
 * Fastly's API the fake one: what each prints, and each failure answered.
 */
final class FastlyCommandsTest extends TestCase
{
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

    public function testTheActiveVersionsVclIsPrinted(): void
    {
        $outcome = $this->vcl(new ShowVclInput('abc', 'staging'));

        self::assertEquals(
            Outcome::text(
                'sub vcl_recv {',
                '#FASTLY recv',
                '  return(lookup);',
                '}',
                '',
                'sub vcl_hash {',
                '  set req.hash += req.url;',
                '  return(hash);',
                '}',
            )->with(Tone::Note, 'Version 12 (active): its generated VCL.'),
            $outcome,
        );
    }

    public function testOneSubroutineOfANamedVersionIsPrintedThatVersionSaidActive(): void
    {
        self::assertEquals(
            Outcome::text('sub vcl_hash {', '  set req.hash += req.url;', '  return(hash);', '}')
                ->with(Tone::Note, 'Version 12 (active): vcl_hash, from its generated VCL.'),
            $this->vcl(new ShowVclInput('abc', 'tokensfile', fastlyVersion: 12, sub: 'vcl_hash')),
        );
    }

    public function testANamedVersionThatIsNotActiveIsNotSaidActive(): void
    {
        self::assertEquals(
            Outcome::text('sub vcl_recv {', '}')->with(Tone::Note, 'Version 11: its generated VCL.'),
            $this->vcl(new ShowVclInput('abc', 'staging', fastlyVersion: 11)),
        );
    }

    public function testANegativeVersionCountsBackFromTheLatest(): void
    {
        self::assertEquals(
            $this->vcl(new ShowVclInput('abc', 'staging', fastlyVersion: 11)),
            $this->vcl(new ShowVclInput('abc', 'staging', fastlyVersion: -3)),
        );
        self::assertEquals(
            Outcome::failure('No version -4: the service has 3 versions.')->exitingWith(ExitCode::NOT_FOUND),
            $this->vcl(new ShowVclInput('abc', 'staging', fastlyVersion: -4)),
        );
    }

    public function testASubroutineNotInTheVclIsNotFound(): void
    {
        self::assertEquals(
            Outcome::failure("Version 12 (active)'s generated VCL has no subroutine vcl_deliver.")
                ->exitingWith(ExitCode::NOT_FOUND),
            $this->vcl(new ShowVclInput('abc', 'staging', sub: 'vcl_deliver')),
        );
    }

    public function testTheDiffIsFastlys(): void
    {
        self::assertEquals(
            Outcome::text('- comment older', '+ comment blocklist')->with(
                Tone::Note,
                'Fastly\'s diff from version 11 to 12.',
                'When nothing changed, Fastly gives the whole configuration.',
            ),
            $this->vcl(new ShowVclInput('abc', 'staging', diff: '11..12')),
        );
    }

    public function testNegativeVersionsCountBackFromTheLatest(): void
    {
        self::assertEquals(
            $this->vcl(new ShowVclInput('abc', 'staging', diff: '11..12')),
            $this->vcl(new ShowVclInput('abc', 'staging', diff: '-3..-2')),
        );
        self::assertEquals(
            $this->vcl(new ShowVclInput('abc', 'staging', diff: '11..12')),
            $this->vcl(new ShowVclInput('abc', 'staging', diff: '11..-2')),
        );
        self::assertEquals(
            Outcome::failure('No version -4: the service has 3 versions.')->exitingWith(ExitCode::NOT_FOUND),
            $this->vcl(new ShowVclInput('abc', 'staging', diff: '-4..-1')),
        );
    }

    public function testEachSnippetIsWrittenToItsOwnFileADynamicOneReadOnItsOwn(): void
    {
        $folder = "$this->home/snippets/new";

        $outcome = $this->vcl(new ShowVclInput('abc', 'staging', snippets: "$folder/"));

        self::assertEquals(
            Outcome::table(Table::of([
                ['name' => 'block list', 'type' => 'recv', 'priority' => '50', 'dynamic' => false,
                    'file' => "$folder/block_list.vcl"],
                ['name' => 'rate limit', 'type' => 'recv', 'priority' => '100', 'dynamic' => true,
                    'file' => "$folder/rate_limit.vcl"],
                ['name' => 'block/list', 'type' => 'deliver', 'priority' => '10', 'dynamic' => false,
                    'file' => "$folder/block_list-2.vcl"],
            ], ['name', 'type', 'priority', 'dynamic', 'file']))->with(
                Tone::Note,
                "Version 12 (active): 3 snippets written to $folder/.",
            ),
            $outcome,
        );
        self::assertSame("# the same file name\n", file_get_contents("$folder/block_list-2.vcl"));
        self::assertSame("if (client.ip ~ blocked) { error 403; }\n", file_get_contents("$folder/block_list.vcl"));
        self::assertSame("# dynamic, read on its own\n", file_get_contents("$folder/rate_limit.vcl"));
    }

    public function testAFolderThatCantBeMadeIsSaid(): void
    {
        $outcome = $this->vcl(new ShowVclInput('abc', 'staging', snippets: '/proc/no-such/folder'));

        self::assertInstanceOf(Outcome::class, $outcome);
        self::assertSame(1, $outcome->code);
        self::assertStringStartsWith(
            "Can't write the snippets to /proc/no-such/folder: mkdir(): ",
            $outcome->messages[0]->lines[0],
            'the folder that could not be made said, before any file is written',
        );
    }

    /** @return iterable<string, array{ShowVclInput, array<string, string>}> */
    public static function badOptions(): iterable
    {
        yield 'a diff not two versions' => [
            new ShowVclInput(diff: '11-12'),
            ['diff' => 'two versions: <from>..<to>, e.g. 225..230 or --diff=-2..-1'],
        ];
        yield 'a diff of three' => [
            new ShowVclInput(diff: '1..2..3'),
            ['diff' => 'two versions: <from>..<to>, e.g. 225..230 or --diff=-2..-1'],
        ];
        yield 'a diff with a version and snippets' => [
            new ShowVclInput(fastlyVersion: 3, snippets: 'x', diff: '1..2'),
            ['fastly-version' => 'not with --diff', 'snippets' => 'not with --diff'],
        ];
        yield 'a subroutine of snippets' => [
            new ShowVclInput(sub: 'vcl_recv', snippets: 'x'),
            ['sub' => 'not with --snippets: a subroutine is part of the generated VCL'],
        ];
    }

    /** @param array<string, string> $problems */
    #[DataProvider('badOptions')]
    public function testOptionsThatDontGoTogetherAreRefusedBeforeAnythingIsAsked(
        ShowVclInput $input,
        array $problems,
    ): void {
        self::assertEquals(Outcome::invalid($problems), $this->vcl($input));
    }

    public function testAnEnvironmentWithoutFastlyIsNotFound(): void
    {
        self::assertEquals(
            Outcome::failure(
                "integration has no Fastly credentials: neither Adobe Commerce's Fastly variables nor "
                . '/mnt/shared/fastly_tokens.txt.',
                'Fastly is on the environments that serve through it (Pro production and staging), not on '
                . 'integration ones.',
            )->exitingWith(ExitCode::NOT_FOUND),
            $this->vcl(new ShowVclInput('abc', 'integration')),
        );
    }

    public function testFastlyRefusingTheTokenIsSaidWithoutTheToken(): void
    {
        $outcome = $this->versions(new ListVersionsInput('badtoken', 'staging'));

        self::assertEquals(
            Outcome::failure(
                'Fastly answered GET /service/svc123/details with HTTP 401.',
                'Provided credentials are missing or invalid',
            )->exitingWith(ExitCode::FASTLY_FAILED),
            $outcome,
        );
    }

    public function testFastlyNotAnsweringIsSaid(): void
    {
        // the port tests' own Fastly: a closed local port
        $outcome = Run::command(ShowVclCommand::class, new ShowVclInput('abc', 'staging'), $this->home);

        self::assertInstanceOf(Outcome::class, $outcome);
        self::assertSame(ExitCode::FASTLY_FAILED, $outcome->code);
        self::assertSame('Fastly did not answer GET /service/svc123/details.', $outcome->messages[0]->lines[0]);
    }

    public function testAVersionThatDoesntExistIsFastlysFailure(): void
    {
        self::assertEquals(
            Outcome::failure(
                'Fastly answered GET /service/svc123/version/99/generated_vcl with HTTP 404.',
                "Record not found: Couldn't find /service/svc123/version/99/generated_vcl",
            )->exitingWith(ExitCode::FASTLY_FAILED),
            $this->vcl(new ShowVclInput('abc', 'staging', fastlyVersion: 99)),
        );
    }

    public function testVersionZeroIsAskedOfFastlyNotCountedBack(): void
    {
        $outcome = $this->vcl(new ShowVclInput('abc', 'staging', fastlyVersion: 0));

        self::assertInstanceOf(Outcome::class, $outcome);
        self::assertSame(ExitCode::FASTLY_FAILED, $outcome->code);
        self::assertSame(
            'Fastly answered GET /service/svc123/version/0/generated_vcl with HTTP 404.',
            $outcome->messages[0]->lines[0],
        );
    }

    public function testASubroutinesNameIsTakenAsItIsNotAsAPattern(): void
    {
        self::assertEquals(
            Outcome::failure("Version 12 (active)'s generated VCL has no subroutine vcl.hash.")
                ->exitingWith(ExitCode::NOT_FOUND),
            $this->vcl(new ShowVclInput('abc', 'staging', sub: 'vcl.hash')),
        );
    }

    public function testTheVariablesComeBeforeTheTokensFile(): void
    {
        self::assertEquals(
            $this->versions(new ListVersionsInput('abc', 'staging')),
            $this->versions(new ListVersionsInput('abc', 'both')),
        );
    }

    public function testAServiceWithoutATokenIsNoFastly(): void
    {
        $outcome = $this->versions(new ListVersionsInput('abc', 'half'));

        self::assertInstanceOf(Outcome::class, $outcome);
        self::assertSame(ExitCode::NOT_FOUND, $outcome->code);
        self::assertStringStartsWith('half has no Fastly credentials', $outcome->messages[0]->lines[0]);
    }

    public function testALimitUnderOneListsOneVersion(): void
    {
        $outcome = $this->versions(new ListVersionsInput('abc', 'staging', 0));

        self::assertInstanceOf(Outcome::class, $outcome);
        self::assertSame([13], array_column($outcome->table->rows ?? [], 0));
    }

    public function testTheVersionsAreListedNewestFirst(): void
    {
        self::assertEquals(
            Outcome::table(Table::of([
                ['version' => 13, 'active' => false, 'locked' => false, 'updated' => '2026-12-12T10:00:00Z',
                    'comment' => ''],
                ['version' => 12, 'active' => true, 'locked' => true, 'updated' => '2026-12-10T10:00:00Z',
                    'comment' => 'blocklist'],
            ], ['version', 'active', 'locked', 'updated', 'comment']))->with(
                Tone::Note,
                'Service made-up-service: 3 versions, version 12 active.',
            ),
            $this->versions(new ListVersionsInput('abc', 'staging', 2)),
        );
    }

    private function vcl(ShowVclInput $input): mixed
    {
        return Run::command(ShowVclCommand::class, $input, $this->home, $this->api());
    }

    private function versions(ListVersionsInput $input): mixed
    {
        return Run::command(ListVersionsCommand::class, $input, $this->home, $this->api());
    }

    /** @return array<class-string, object> */
    private function api(): array
    {
        return [FastlyApi::class => new FastlyApi("http://127.0.0.1:{$this->fastly->port}")];
    }
}
