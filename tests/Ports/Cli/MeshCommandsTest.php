<?php

declare(strict_types=1);

namespace Ackroyd\Tests\Ports\Cli;

use Ackroyd\Core\AdobeIo\AdobeApi;
use Ackroyd\Core\AdobeIo\Aio;
use Ackroyd\Core\AdobeIo\ConsoleApi;
use Ackroyd\Core\AdobeIo\MeshAccess;
use Ackroyd\Core\AdobeIo\MeshApi;
use Ackroyd\Core\AdobeIo\Targets;
use Ackroyd\Core\ExitCode;
use Ackroyd\Core\Since;
use Ackroyd\Mesh\Logs\ShowMeshLogsCommand;
use Ackroyd\Mesh\Logs\ShowMeshLogsInput;
use Ackroyd\Mesh\Recent\ShowRecentCommand;
use Ackroyd\Mesh\Recent\ShowRecentInput;
use Ackroyd\Mesh\Request\ShowRequestCommand;
use Ackroyd\Mesh\Request\ShowRequestInput;
use Ackroyd\Tests\FakeServer;
use Ackroyd\Tests\Folders;
use DateTimeImmutable;
use DateTimeZone;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Turnout\Console\Outcome;
use Turnout\Console\Table;
use Turnout\Console\Tone;

/**
 * mesh:logs, mesh:logs:request and mesh:logs:recent, aio's login and selection read from the fake
 * aio, the Console's and API Mesh's APIs the fake ones: the target found by name, part of a name
 * or aio's selection; what each prints; and each failure answered.
 */
final class MeshCommandsTest extends TestCase
{
    private const string STAGE = 'project Made Up API Mesh (AppBuilder), workspace Stage (mesh mesh-stage)';
    private const string SAMPLED = 'The mesh\'s logs are sampled: a request missing from them proves nothing.';

    private string $home;
    private FakeServer $adobe;

    protected function setUp(): void
    {
        $this->home = Folders::make('home');
        $this->adobe = FakeServer::php('adobe/router.php');
    }

    protected function tearDown(): void
    {
        $this->adobe->stop();
        Folders::remove($this->home);
        unset($_ENV['FAKE_AIO'], $_ENV['FAKE_AIO_SELECTION']);
    }

    public function testTheSelectionSuppliesEachMissingPart(): void
    {
        $expected = $this->recent(new ShowRecentInput());
        foreach (
            [
            new ShowRecentInput(' ', 'AppBuilder', 'Stage'),
            new ShowRecentInput(' Made UP ', null, 'Stage'),
            new ShowRecentInput('111111', '1001'),
            ] as $input
        ) {
            self::assertEquals($expected, $this->recent($input));
        }
    }

    public function testExplicitNamesOverrideSettings(): void
    {
        $aio = new Aio(Folders::fake('aio'));
        $targets = new Targets($aio, new ConsoleApi(new AdobeApi(), $this->url('console')), 'Other Org');
        $api = new MeshApi(new AdobeApi(), $this->url('api-admin'));
        $access = new MeshAccess($aio, $targets, $api, 'Shop API');
        $input = new ShowRecentInput('111111', '1001', '2002');
        self::assertEquals($this->recent($input), $this->recent($input, [MeshAccess::class => $access]));
    }

    public function testOneSuccessfulCallAndAMixOfCalls(): void
    {
        $one = $this->outcome($this->request(new ShowRequestInput(' success ')));
        self::assertStringStartsWith('Request original ', $one->messages[0]->lines[0]);
        self::assertSame('Its one call to a source succeeded.', $one->messages[0]->lines[1]);
        $mixed = $this->outcome($this->request(new ShowRequestInput('mixed')));
        self::assertSame([400, 200], array_column($mixed->table->rows ?? [], 1));
    }

    public function testRepeatedFailuresAndTheExclusiveEndOfTheWindow(): void
    {
        $from = '2026-12-16 04:00';
        $to = '2026-12-16 04:01';
        $group = $this->outcome($this->logs(new ShowMeshLogsInput($from, $to)));
        self::assertSame([
            [3, 'Commerce.shop', 500, '50.1–80.1', 2, "$from:00", "$from:02", 'repeat-0', 'req-0'],
        ], $group->table?->rows);
        self::assertSame('Errors: Down ×3, 503 backend read error (HTML) ×3.', $group->messages[0]->lines[2]);
        self::assertSame('Operations of the failed requests: Shop ×3.', $group->messages[0]->lines[3]);

        $rows = $this->outcome($this->logs(new ShowMeshLogsInput($from, $to, true)));
        self::assertSame(
            ['Down; 503 backend read error (HTML)', 'cache-xyz-made0000001-XYZ', '123456789'],
            array_slice($rows->table?->rows[0] ?? [], 9),
        );
        self::assertCount(5, $rows->messages[0]->lines);
    }

    public function testUnreadableAndEmptyWindows(): void
    {
        $one = $this->outcome($this->logs(new ShowMeshLogsInput('2026-12-16 04:01', '2026-12-16 04:02')));
        self::assertStringEndsWith('1 request, 1 failed.', $one->messages[0]->lines[0]);
        self::assertSame(
            "1 requests' logs could not be read as the mesh writes them: what they say may be missing here.",
            $one->messages[1]->lines[0],
        );
        $empty = $this->outcome($this->logs(new ShowMeshLogsInput('2026-12-16 04:02', '2026-12-16 04:03')));
        self::assertStringEndsWith('no requests logged.', $empty->messages[0]->lines[0]);
        self::assertCount(2, $empty->messages[0]->lines);
    }

    public function testTheRecentRequestsAreListedNewestFirst(): void
    {
        self::assertEquals(
            Outcome::table(Table::of([
                ['ray' => 'aaaa000000000002', 'time' => '2026-12-16 05:47:40', 'status' => 500, 'level' => 'error'],
                ['ray' => 'aaaa000000000001', 'time' => '2026-12-16 05:46:40', 'status' => 200, 'level' => 'debug'],
            ]))->with(
                Tone::Note,
                '2 recent requests of the ' . self::STAGE . ', times in UTC.',
                'mesh:logs:request <ray> shows one; mesh:logs --since reads any time of the last 30 days.',
            ),
            $this->recent(new ShowRecentInput('Made Up Org', 'AppBuilder', 'stage')),
        );
    }

    public function testWhatIsNotNamedIsAiosSelection(): void
    {
        self::assertEquals(
            $this->recent(new ShowRecentInput('111111', '1001', '2002')),
            $this->recent(new ShowRecentInput()),
        );
    }

    public function testThePartOfANameOnlyOneHoldsIsEnough(): void
    {
        self::assertEquals(
            $this->recent(new ShowRecentInput('Made Up Org', 'AppBuilder', 'stage')),
            $this->recent(new ShowRecentInput('made up', 'api mesh', 'sta')),
        );
    }

    public function testTheSettingsNameTheOrganizationAndTheProject(): void
    {
        $_ENV['FAKE_AIO_SELECTION'] = 'none';
        $aio = new Aio(Folders::fake('aio'));
        $console = new ConsoleApi(new AdobeApi(), $this->url('console'));
        $api = new MeshApi(new AdobeApi(), $this->url('api-admin'));
        $targets = new Targets($aio, $console, 'Made Up Org');

        $input = new ShowRecentInput(project: ' ', workspace: 'stage');
        $outcome = Run::command(ShowRecentCommand::class, $input, $this->home, [
            ...$this->apis(),
            Targets::class => $targets,
            MeshAccess::class => new MeshAccess($aio, $targets, $api, 'Made Up API Mesh'),
        ]);

        self::assertInstanceOf(Outcome::class, $outcome);
        self::assertSame(0, $outcome->code);
    }

    /** @return iterable<string, array{ShowRecentInput, string|null, array<string, string>}> */
    public static function notNamed(): iterable
    {
        yield 'no organization' => [new ShowRecentInput(), 'none', [
            'organization' => 'name one with --org or ACKROYD_ADOBE_ORG (aio has none selected): Made Up Org, '
                . 'Other Org',
        ]];
        yield 'no project' => [new ShowRecentInput('Other Org'), null, [
            'project' => 'name one with --project or ACKROYD_ADOBE_PROJECT (aio has none selected there)',
        ]];
        yield 'no workspace, aio\'s being another project\'s' => [new ShowRecentInput(project: 'AppBuilder'), 'shop', [
            'workspace' => 'name one with --workspace (-w) (aio has none selected there): Broken, Gone, NoMesh, '
                . 'Production, Stage',
        ]];
    }

    /** @param array<string, string> $problems */
    #[DataProvider('notNamed')]
    public function testWhatIsNeitherNamedNorSelectedIsAskedFor(
        ShowRecentInput $input,
        ?string $selection,
        array $problems,
    ): void {
        if ($selection !== null) {
            $_ENV['FAKE_AIO_SELECTION'] = $selection;
        }

        self::assertEquals(Outcome::invalid($problems), $this->recent($input));
    }

    /** @return iterable<string, array{ShowRecentInput, list<string>}> */
    public static function notFound(): iterable
    {
        yield 'an organization' => [new ShowRecentInput('Nowhere'), [
            'No organization "Nowhere".',
            'There are: Made Up Org, Other Org.',
        ]];
        yield 'a project' => [new ShowRecentInput(project: 'Storefront'), [
            'No project "Storefront" in organization Made Up Org.',
            'There are: Made Up API Mesh (AppBuilder), Shop API (ShopApi), Shop Management (ShopManagement).',
        ]];
        yield 'a project several match' => [new ShowRecentInput(project: 'shop'), [
            '"shop" matches several of the projects in organization Made Up Org: Shop API (ShopApi), '
            . 'Shop Management (ShopManagement).',
            'Name one of them (by its name, title or id).',
        ]];
        yield 'a workspace' => [new ShowRecentInput(workspace: 'qa'), [
            'No workspace "qa" in project Made Up API Mesh (AppBuilder).',
            'There are: Broken, Gone, NoMesh, Production, Stage.',
        ]];
        yield 'a workspace\'s mesh' => [new ShowRecentInput(workspace: 'nomesh'), [
            'The project Made Up API Mesh (AppBuilder), workspace NoMesh has no API Mesh.',
            'The MeshId is not in the selected workspace. RequestId: made-up',
        ]];
    }

    /** @param list<string> $lines */
    #[DataProvider('notFound')]
    public function testWhatDoesNotExistIsNotFound(ShowRecentInput $input, array $lines): void
    {
        self::assertEquals(
            Outcome::failure(...$lines)->exitingWith(ExitCode::NOT_FOUND),
            $this->recent($input),
        );
    }

    /** @return iterable<string, array{string, list<string>}> */
    public static function logins(): iterable
    {
        yield 'never logged in' => ['never', [
            'aio has no login.',
            'Log in with aio login (Ackroyd uses aio\'s login and never logs in itself).',
        ]];
        yield 'logged in long ago' => ['loggedout', [
            'aio\'s login has expired.',
            'Log in with aio login (Ackroyd uses aio\'s login and never logs in itself).',
        ]];
        yield 'a refresh refused' => ['refreshfails', [
            'aio could not refresh its login. Error: Cannot get token for context \'cli\': the refresh token was '
            . 'refused.',
            'Log in with aio login (Ackroyd uses aio\'s login and never logs in itself).',
        ]];
        yield 'a token refused' => ['badtoken', [
            'Adobe answered GET /console/organizations with HTTP 401.',
            'Oauth token is not valid',
            'aio\'s login was refused: log in again with aio login --force.',
        ]];
        yield 'what aio printed unreadable' => ['garbled', [
            'aio config get ims.contexts.cli failed.',
            'it did not print a JSON object',
        ]];
    }

    /** @param list<string> $lines */
    #[DataProvider('logins')]
    public function testALoginThatCantBeUsedIsSaidWithWhatToDo(string $login, array $lines): void
    {
        $_ENV['FAKE_AIO'] = $login;

        self::assertEquals(
            Outcome::failure(...$lines)->exitingWith(ExitCode::ADOBE_FAILED),
            $this->recent(new ShowRecentInput()),
        );
    }

    public function testAnExpiringLoginIsRefreshedByAio(): void
    {
        $_ENV['FAKE_AIO'] = 'expired';

        self::assertSame(0, $this->outcome($this->recent(new ShowRecentInput()))->code);
    }

    public function testAMissingAioIsSaid(): void
    {
        self::assertEquals(
            Outcome::failure(
                "Can't run aio (/no/such/aio): install it, put it on the PATH, or name it with ACKROYD_AIO.",
            )->exitingWith(ExitCode::TOOL_MISSING),
            $this->recent(new ShowRecentInput(), [Aio::class => new Aio('/no/such/aio')]),
        );
    }

    public function testAMeshThatCantBeReadIsAdobesFailure(): void
    {
        self::assertEquals(
            Outcome::failure(
                'Adobe answered GET /api-admin/organizations/ABC123@AdobeOrg/projects/1001/workspaces/2004/mesh '
                . 'with HTTP 500.',
                'Internal error. RequestId: made-up',
            )->exitingWith(ExitCode::ADOBE_FAILED),
            $this->recent(new ShowRecentInput(workspace: 'broken')),
        );
    }

    public function testAdobeNotAnsweringIsSaid(): void
    {
        // the port tests' own APIs: a closed local port
        $outcome = $this->outcome(Run::command(ShowRecentCommand::class, new ShowRecentInput(), $this->home));

        self::assertSame(ExitCode::ADOBE_FAILED, $outcome->code);
        self::assertSame('Adobe did not answer GET /console/organizations.', $outcome->messages[0]->lines[0]);
    }

    public function testOneRequestShowsItsCallsAndItsErrorsShort(): void
    {
        self::assertEquals(
            Outcome::table(Table::of([[
                'call' => 'Commerce.Commerce_categoryList',
                'status' => 503,
                'ms' => 30012,
                'x-request-id' => 'req-0002',
                'x-platform-server' => null,
                'failed' => true,
            ]]))->with(
                Tone::Note,
                'Request aaaa000000000002 of the ' . self::STAGE . ', 2026-12-16 05:46:42 UTC: GET '
                . 'Commerce_categoryList, status 500, outcome ok.',
                '1 of its 1 calls to the sources failed.',
            )->with(Tone::Warning, '503 backend read error (HTML) (Fastly cache-xyz-made0000001-XYZ, XID 123456789)'),
            $this->request(new ShowRequestInput('aaaa000000000002')),
        );
    }

    public function testARequestWithoutALogIsNotFound(): void
    {
        self::assertEquals(
            Outcome::failure(
                'No log of request cccc000000000009 in the ' . self::STAGE . '.',
                'Only recent requests are kept by their RayID, and the logs are sampled: try mesh:logs with --since '
                . 'and --until a few minutes around its time (any time of the last 30 days).',
            )->exitingWith(ExitCode::NOT_FOUND),
            $this->request(new ShowRequestInput('cccc000000000009')),
        );
    }

    public function testTheLogsAreSummedUpByFailedCall(): void
    {
        $outcome = $this->outcome($this->logs(new ShowMeshLogsInput('2026-12-16 05:40', '2026-12-16 05:50')));

        self::assertEquals(new Table(
            ['count', 'call', 'status', 'seconds', 'no origin', 'first', 'last', 'ray', 'x-request-id'],
            [
                [1, '(no failed call)', 429, null, null, '2026-12-16 05:46:44', '2026-12-16 05:46:44',
                    'bbbb000000000004', null],
                [1, 'Commerce.Commerce_categoryList', 503, '30.0', 1, '2026-12-16 05:46:42', '2026-12-16 05:46:42',
                    'bbbb000000000002', 'req-0002'],
                [1, 'Commerce.Commerce_generateCustomerToken', 401, '0.3', null, '2026-12-16 05:46:43',
                    '2026-12-16 05:46:43', 'bbbb000000000003', 'req-0003'],
            ],
        ), $outcome->table);
        self::assertSame([
            'Statuses: 200 ×2, 500 ×1, 429 ×1, 204 ×1.',
            'Errors: 503 backend read error (HTML) ×1, 429 Request limit exceeded ×1.',
            'Operations of the failed requests: Commerce_categoryList ×1, SignIn ×1, (not in the URL) ×1.',
            'One row per failed call of each request: --requests (with --format csv for a ticket); one request: '
            . 'mesh:logs:request <ray>.',
            self::SAMPLED,
        ], array_slice($outcome->messages[0]->lines, 1));
        self::assertStringEndsWith(' UTC: 5 requests, 3 failed.', $outcome->messages[0]->lines[0]);
        self::assertStringStartsWith(
            'Project Made Up API Mesh (AppBuilder), workspace Stage (mesh mesh-stage), ',
            $outcome->messages[0]->lines[0],
        );
    }

    public function testEachFailedCallIsARowWithRequests(): void
    {
        $outcome = $this->outcome($this->logs(new ShowMeshLogsInput('2026-12-16 05:40', '2026-12-16 05:50', true)));

        self::assertEquals(Table::of([
            ['time' => '2026-12-16 05:46:42', 'ray' => 'bbbb000000000002', 'operation' => 'Commerce_categoryList',
                'status' => 500, 'call' => 'Commerce.Commerce_categoryList', 'call status' => 503, 'ms' => 30012,
                'x-request-id' => 'req-0002', 'x-platform-server' => null, 'error' => '503 backend read error (HTML)',
                'fastly node' => 'cache-xyz-made0000001-XYZ', 'fastly xid' => '123456789'],
            ['time' => '2026-12-16 05:46:43', 'ray' => 'bbbb000000000003', 'operation' => 'SignIn', 'status' => 200,
                'call' => 'Commerce.Commerce_generateCustomerToken', 'call status' => 401, 'ms' => 286,
                'x-request-id' => 'req-0003', 'x-platform-server' => 'origin-2', 'error' => null, 'fastly node' => null,
                'fastly xid' => null],
            ['time' => '2026-12-16 05:46:44', 'ray' => 'bbbb000000000004', 'operation' => '', 'status' => 429,
                'call' => '(no failed call)', 'call status' => null, 'ms' => null, 'x-request-id' => null,
                'x-platform-server' => null, 'error' => '429 Request limit exceeded', 'fastly node' => null,
                'fastly xid' => null],
        ]), $outcome->table);
    }

    public function testALongerTimeIsReadInPiecesARequestCountedOnce(): void
    {
        $outcome = $this->outcome($this->logs(new ShowMeshLogsInput('2026-12-16 04:20', '2026-12-16 05:50')));

        // every piece's files hold the same requests: each counts only in the piece holding its time
        self::assertStringEndsWith(
            ' UTC (read in 3 pieces of 30 minutes at most): 5 requests, 3 failed.',
            $outcome->messages[0]->lines[0],
        );
    }

    /** @return iterable<string, array{ShowMeshLogsInput, array<string, string>}> */
    public static function badTimes(): iterable
    {
        yield 'bad end' => [new ShowMeshLogsInput(until: 'later'), [
            'until' => 'a time, UTC (2026-12-14 08:00) or how long ago (90m, 2h, 1d)',
        ]];
        yield 'no time' => [new ShowMeshLogsInput(since: 'yesterday', until: 'later'), [
            'since' => 'a time, UTC (2026-12-14 08:00) or how long ago (90m, 2h, 1d)',
            'until' => 'a time, UTC (2026-12-14 08:00) or how long ago (90m, 2h, 1d)',
        ]];
        yield 'too long ago' => [new ShowMeshLogsInput(since: '31d'), [
            'since' => 'within the last 30 days: Adobe keeps a mesh\'s logs that long',
        ]];
        yield 'the end before the start' => [new ShowMeshLogsInput(since: '10m', until: '20m'), [
            'until' => 'at least a minute after --since, and a minute ago at the latest (the logs reach no closer)',
        ]];
        yield 'too near now' => [new ShowMeshLogsInput(since: '90s'), [
            'until' => 'at least a minute after --since, and a minute ago at the latest (the logs reach no closer)',
        ]];
    }

    /** @param array<string, string> $problems */
    #[DataProvider('badTimes')]
    public function testATimeTheLogsDontReachIsRefusedBeforeAnythingIsAsked(
        ShowMeshLogsInput $input,
        array $problems,
    ): void {
        // aio isn't asked: a login it doesn't have would be said first
        $_ENV['FAKE_AIO'] = 'never';

        self::assertEquals(Outcome::invalid($problems), $this->logs($input));
    }

    public function testALogFileThatCantBeDownloadedIsAdobesFailure(): void
    {
        self::assertEquals(
            Outcome::failure(
                'Adobe answered GET /files/one.csv with HTTP 403.',
                'AccessDenied: Request has expired',
                'A log file\'s download link expires within minutes: run the command again.',
            )->exitingWith(ExitCode::ADOBE_FAILED),
            $this->logs(new ShowMeshLogsInput(workspace: 'gone')),
        );
    }

    /** @param array<class-string, object> $services */
    private function recent(ShowRecentInput $input, array $services = []): mixed
    {
        return Run::command(ShowRecentCommand::class, $input, $this->home, [...$this->apis(), ...$services]);
    }

    private function request(ShowRequestInput $input): mixed
    {
        return Run::command(ShowRequestCommand::class, $input, $this->home, $this->apis());
    }

    /** Run at a fixed time: the fake's requests are of 2026-12-16 05:46 UTC, a request a day older too. */
    private function logs(ShowMeshLogsInput $input): mixed
    {
        return Run::command(ShowMeshLogsCommand::class, $input, $this->home, [
            ...$this->apis(),
            Since::class => new Since(new DateTimeImmutable('2026-12-16 06:00:00', new DateTimeZone('UTC'))),
        ]);
    }

    /** @return array<class-string, object> */
    private function apis(): array
    {
        return [
            ConsoleApi::class => new ConsoleApi(new AdobeApi(), $this->url('console')),
            MeshApi::class => new MeshApi(new AdobeApi(), $this->url('api-admin')),
        ];
    }

    private function url(string $path): string
    {
        return "http://127.0.0.1:{$this->adobe->port}/$path";
    }

    private function outcome(mixed $outcome): Outcome
    {
        self::assertInstanceOf(Outcome::class, $outcome);

        return $outcome;
    }
}
