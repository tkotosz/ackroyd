<?php

declare(strict_types=1);

namespace Ackroyd\Tests\Ports\Cli;

use Ackroyd\AppBuilder\Logs\CheckActivationOptions;
use Ackroyd\AppBuilder\Logs\ShowActivationsCommand;
use Ackroyd\AppBuilder\Logs\ShowActivationsInput;
use Ackroyd\Core\AdobeIo\AdobeApi;
use Ackroyd\Core\AdobeIo\ConsoleApi;
use Ackroyd\Core\AdobeIo\RuntimeApi;
use Ackroyd\Core\ExitCode;
use Ackroyd\Core\Since;
use Ackroyd\Tests\FakeServer;
use Ackroyd\Tests\Folders;
use DateTimeImmutable;
use DateTimeZone;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Turnout\Console\Message;
use Turnout\Console\Outcome;
use Turnout\Console\Tone;

/**
 * appbuilder:logs, aio's login and selection read from the fake aio, the Console's API and I/O
 * Runtime's the fake ones: the workspace's Runtime login read from the Console, the activations
 * listed (by action, time, failed only, page by page), their log lines printed and grepped, and
 * each failure answered.
 */
final class AppBuilderLogsTest extends TestCase
{
    private const string DEV = 'project Menu API (MenuApi), workspace Development (namespace made-up-dev)';
    private const string NOTED = 'Project Menu API (MenuApi), workspace Development (namespace made-up-dev)';
    private const string KEPT = 'I/O Runtime keeps activations and their logs for a few days only.';
    private const string LOGS = 'Their log lines: --logs (only the lines matching a regex: --grep <regex>).';
    private const string MORE = 'More: --limit (at most 200), or a time (--since, --until).';

    private string $home;
    private FakeServer $adobe;

    protected function setUp(): void
    {
        $this->home = Folders::make('home');
        $this->adobe = FakeServer::php('adobe/router.php');
        $_ENV['FAKE_AIO_SELECTION'] = 'menu';
    }

    protected function tearDown(): void
    {
        $this->adobe->stop();
        Folders::remove($this->home);
        unset($_ENV['FAKE_AIO'], $_ENV['FAKE_AIO_SELECTION']);
    }

    public function testTheLatestActivationsNewestFirstWithAFailedOnesError(): void
    {
        $outcome = $this->activations(new ShowActivationsInput(limit: 3));

        self::assertSame([
            ['2026-12-16 05:46:40', 'menu/get-menus', 'ok', 100, 'ok-0', null],
            ['2026-12-16 05:46:09', 'menu/menu-data', 'application error', 40, 'app-error', 'Menu not found'],
            ['2026-12-16 05:45:40', 'menu/get-menus', 'ok', 101, 'ok-1', null],
        ], self::rows($outcome));
        self::assertSame(['time', 'action', 'status', 'ms', 'activation', 'error'], $outcome->table?->columns);
        self::assertEquals(
            [new Message(Tone::Note, [
                self::NOTED . ': the latest 3 activations (there are more).',
                self::MORE,
                self::LOGS,
                self::KEPT,
            ])],
            $outcome->messages,
        );
    }

    public function testTheWorkspaceIsNamedOrAiosSelection(): void
    {
        $expected = $this->activations(new ShowActivationsInput(limit: 2));
        foreach (
            [
            new ShowActivationsInput(project: 'menu api', workspace: 'development', limit: 2),
            new ShowActivationsInput('1002', '3001', '111111', limit: 2),
            ] as $input
        ) {
            unset($_ENV['FAKE_AIO_SELECTION']);
            self::assertEquals($expected, $this->activations($input));
        }
    }

    public function testTheActivationsArePagedThroughToTheLimit(): void
    {
        $all = $this->activations(new ShowActivationsInput(limit: 200));
        self::assertCount(59, self::rows($all));
        self::assertSame('internal-error', self::rows($all)[58][4]);
        self::assertSame([self::NOTED . ': 59 activations.', self::LOGS, self::KEPT], $all->messages[0]->lines);
        self::assertCount(20, self::rows($this->activations(new ShowActivationsInput())));

        // a full page, as many as asked: one more page tells whether there are more
        $fifty = $this->activations(new ShowActivationsInput(limit: 50));
        self::assertCount(50, self::rows($fifty));
        self::assertStringEndsWith('the latest 50 activations (there are more).', $fifty->messages[0]->lines[0]);
    }

    /** @return iterable<string, array{string, string}> */
    public static function actions(): iterable
    {
        yield 'its name' => ['MENU-DATA', 'menu/menu-data'];
        yield 'its path, the case ignored' => [' Menu/Get-Menus ', 'menu/get-menus'];
        yield 'a part only one holds' => ['clean', 'cron/cleanup'];
        yield 'a part, the case ignored' => ['OWORL', 'helloWorld'];
        yield 'one outside a package' => ['helloworld', 'helloWorld'];
        yield 'its name, though others hold it' => ['get-menus', 'menu/get-menus'];
    }

    #[DataProvider('actions')]
    public function testAnActionIsFoundByItsNameItsPathOrAPart(string $asked, string $path): void
    {
        $outcome = $this->activations(new ShowActivationsInput(action: $asked, limit: 1));

        self::assertStringStartsWith(self::NOTED . ", action $path: ", $outcome->messages[0]->lines[0]);
        if ($path !== 'helloWorld') {
            self::assertSame($path, self::rows($outcome)[0][1]);
        }
    }

    public function testABlankActionIsEveryAction(): void
    {
        self::assertEquals(
            $this->activations(new ShowActivationsInput(limit: 2)),
            $this->activations(new ShowActivationsInput(action: ' ', limit: 2)),
        );
    }

    public function testTheActionsArePagedThrough(): void
    {
        $outcome = $this->activations(new ShowActivationsInput(workspace: 'Busy', action: 'ping-59'));

        self::assertSame(
            'Project Menu API (MenuApi), workspace Busy (namespace made-up-busy), action busy/ping-59: no activations.',
            $outcome->messages[0]->lines[0],
        );
    }

    public function testAnActionNoneOrSeveralHoldIsNotFound(): void
    {
        $none = $this->activations(new ShowActivationsInput(action: 'nope'));
        self::assertEquals(Outcome::failure(
            'No action "nope" in the ' . self::DEV . '.',
            'Its actions: cron/cleanup, helloWorld, menu/get-menus, menu/get-menus-v2, menu/menu-copy, '
            . 'menu/menu-data.',
        )->exitingWith(ExitCode::NOT_FOUND), $none);

        $several = $this->activations(new ShowActivationsInput(action: 'menu-'));
        self::assertEquals(Outcome::failure(
            '"menu-" matches several actions of the ' . self::DEV . ': menu/menu-copy, menu/menu-data.',
            'Name one of them (its name, or package/action).',
        )->exitingWith(ExitCode::NOT_FOUND), $several);
    }

    public function testOnlyTheFailedOnesWithTheirErrors(): void
    {
        $outcome = $this->activations(new ShowActivationsInput(errors: true));

        self::assertSame([
            ['2026-12-16 05:46:09', 'menu/menu-data', 'application error', 40, 'app-error', 'Menu not found'],
            [
                '2026-12-16 04:56:40', 'menu/menu-copy', 'developer error', 60000, 'developer-error',
                '{"message":"menu/menu-copy exceeded its time limit of 60000 ms."}',
            ],
            ['2026-12-15 04:46:40', 'cron/cleanup', 'internal error', 0, 'internal-error', null],
        ], self::rows($outcome));
        self::assertSame(self::NOTED . ': 3 failed activations.', $outcome->messages[0]->lines[0]);
    }

    public function testLookingForFailedOnesStopsAfterTheLatestThousand(): void
    {
        $outcome = $this->activations(new ShowActivationsInput(workspace: 'Busy', errors: true));

        self::assertSame([], self::rows($outcome));
        self::assertSame([
            'Project Menu API (MenuApi), workspace Busy (namespace made-up-busy): no failed activations.',
            'Only the latest 1000 activations were looked through for failed ones: name a time (--since, --until) '
            . 'or an action to look further back.',
            self::KEPT,
        ], $outcome->messages[0]->lines);
    }

    public function testATimeIsAskedOfTheApiBothEndsIncluded(): void
    {
        $outcome = $this->activations(
            new ShowActivationsInput(since: '2026-12-16 05:44:40', until: '2026-12-16 05:46:09'),
        );

        self::assertSame(['app-error', 'ok-1', 'ok-2'], array_column(self::rows($outcome), 4));
        self::assertSame(
            self::NOTED . ', 2026-12-16 05:44:40 to 2026-12-16 05:46:09 UTC: 3 activations.',
            $outcome->messages[0]->lines[0],
        );
        $since = $this->activations(new ShowActivationsInput(since: '1m', limit: 5));
        self::assertSame(['ok-0', 'app-error'], array_column(self::rows($since), 4));
        self::assertStringStartsWith(self::NOTED . ', since 2026-12-16 05:46:00 UTC: ', $since->messages[0]->lines[0]);
        $until = $this->activations(new ShowActivationsInput(action: 'cron', until: '1d'));
        self::assertSame(['cron', 'internal-error'], array_column(self::rows($until), 4));
        self::assertStringStartsWith(
            self::NOTED . ', action cron/cleanup, up to 2026-12-15 05:47:00 UTC: 2 activations.',
            $until->messages[0]->lines[0],
        );
        // up to the end of the second asked for: 05:46:09.999 included
        $one = $this->activations(new ShowActivationsInput(since: '2026-12-16 05:46:09', until: '2026-12-16 05:46:09'));
        self::assertSame(['app-error'], array_column(self::rows($one), 4));
    }

    public function testTheLogLinesOldestFirstEachLedByItsActivation(): void
    {
        $outcome = $this->activations(new ShowActivationsInput(since: '2026-12-16 05:45:40', logs: true));

        self::assertEquals(Outcome::text(
            'menu/get-menus ok-1 2026-12-16T05:45:40.005Z stdout: reading menus (ok-1)',
            'menu/get-menus ok-1 2026-12-16T05:45:40.090Z stdout: 12 menus read',
            'menu/menu-data app-error 2026-12-16T05:46:10.009Z stderr: Menu not found for location 42',
            'menu/menu-data app-error     at menu (index.js:1:2)',
            'menu/menu-data app-error 2026-12-16 05:46:09 application error: Menu not found',
            'menu/get-menus ok-0 2026-12-16T05:46:40.005Z stdout: reading menus (ok-0)',
            'menu/get-menus ok-0 2026-12-16T05:46:40.090Z stdout: 12 menus read',
        )->with(Tone::Note, self::NOTED . ', since 2026-12-16 05:45:40 UTC: 3 activations.', self::KEPT), $outcome);

        $silent = $this->activations(new ShowActivationsInput(action: 'menu-copy', logs: true));
        self::assertSame([
            'menu/menu-copy developer-error 2026-12-16 04:56:40 developer error: '
            . '{"message":"menu/menu-copy exceeded its time limit of 60000 ms."}',
        ], $silent->messages[0]->lines);
    }

    public function testGrepKeepsTheLinesMatchingAndTheActivationsHoldingThem(): void
    {
        $outcome = $this->activations(new ShowActivationsInput(limit: 5, grep: 'NOT found|ok-2\)'));

        self::assertEquals(Outcome::text(
            'menu/get-menus ok-2 2026-12-16T05:44:40.005Z stdout: reading menus (ok-2)',
            'menu/menu-data app-error 2026-12-16T05:46:10.009Z stderr: Menu not found for location 42',
            'menu/menu-data app-error     at menu (index.js:1:2)',
            'menu/menu-data app-error 2026-12-16 05:46:09 application error: Menu not found',
        )->with(
            Tone::Note,
            self::NOTED . ': the latest 5 activations (there are more), 2 with lines matching.',
            self::MORE,
            self::KEPT,
        ), $outcome);
        $none = $this->activations(new ShowActivationsInput(limit: 2, grep: 'a~b'));
        self::assertSame([], $none->messages[0]->lines);
    }

    /** @return iterable<string, array{ShowActivationsInput, array<string, string>}> */
    public static function badOptions(): iterable
    {
        yield 'times that are none' => [
            new ShowActivationsInput(since: 'yesterday', until: 'soon'),
            ['since' => CheckActivationOptions::TIME, 'until' => CheckActivationOptions::TIME],
        ];
        yield 'the end before the start' => [
            new ShowActivationsInput(since: '1h', until: '2h'),
            ['until' => 'not before --since'],
        ];
        yield 'no activations' => [new ShowActivationsInput(limit: 0), ['limit' => 'from 1 to 200']];
        yield 'too many' => [new ShowActivationsInput(limit: 201), ['limit' => 'from 1 to 200']];
        yield 'a pattern that does not compile' => [
            new ShowActivationsInput(grep: 'menu('),
            ['grep' => 'a regular expression (PCRE) that compiles'],
        ];
    }

    /** @param array<string, string> $problems */
    #[DataProvider('badOptions')]
    public function testOptionsGivenWronglyAreRefusedBeforeAnythingIsAsked(
        ShowActivationsInput $input,
        array $problems,
    ): void {
        $_ENV['FAKE_AIO'] = 'never';

        $handler = self::errorHandler();
        error_clear_last();

        self::assertEquals(Outcome::invalid($problems), $this->activations($input));
        // a pattern that doesn't compile is said once, as a problem: PHP's warning is not shown
        self::assertNull(error_get_last());
        self::assertSame($handler, self::errorHandler());
    }

    public function testTheEdgesOfTheLimitAreGiven(): void
    {
        self::assertCount(1, self::rows($this->activations(new ShowActivationsInput(limit: 1))));
        self::assertCount(59, self::rows($this->activations(new ShowActivationsInput(limit: 200, grep: ''))));
    }

    public function testAWorkspaceWithoutRuntimeIsNotFound(): void
    {
        self::assertEquals(Outcome::failure(
            'The project Menu API (MenuApi), workspace NoRuntime has no I/O Runtime namespace.',
            'Only an App Builder workspace with Runtime enabled has activations.',
        )->exitingWith(ExitCode::NOT_FOUND), $this->activations(new ShowActivationsInput(workspace: 'NoRuntime')));
        unset($_ENV['FAKE_AIO_SELECTION']);
        self::assertSame(ExitCode::NOT_FOUND, $this->activations(new ShowActivationsInput())->code);
        self::assertSame(
            ExitCode::NOT_FOUND,
            $this->activations(new ShowActivationsInput('1002', 'NoLogin'))->code,
        );
    }

    public function testAnIncompleteWorkspaceDownloadNeverPrintsTheCredentials(): void
    {
        $outcome = $this->activations(new ShowActivationsInput(workspace: 'Incomplete'));

        self::assertSame(ExitCode::ADOBE_FAILED, $outcome->code);
        self::assertStringNotContainsString('private-key', print_r($outcome, true));
        self::assertSame('Could not read the workspace configuration.', $outcome->messages[0]->lines[1]);
    }

    public function testALoginRuntimeRefusesIsSaid(): void
    {
        $outcome = $this->activations(new ShowActivationsInput(workspace: 'WrongLogin'));

        self::assertSame(ExitCode::ADOBE_FAILED, $outcome->code);
        self::assertSame([
            'Adobe answered GET /runtime/api/v1/namespaces/made-up-dev/activations with HTTP 401.',
            'The supplied authentication is invalid',
            'The workspace\'s Runtime login was refused. It is read from the Developer Console on every run: if it '
            . 'was just changed, run the command again.',
        ], $outcome->messages[0]->lines);
        self::assertStringNotContainsString('an-old-key', print_r($outcome, true));
    }

    public function testAiosLoginIsNeeded(): void
    {
        $_ENV['FAKE_AIO'] = 'loggedout';

        $outcome = $this->activations(new ShowActivationsInput());

        self::assertSame(ExitCode::ADOBE_FAILED, $outcome->code);
        self::assertStringStartsWith('Log in with aio login', $outcome->messages[0]->lines[1]);
    }

    private function activations(ShowActivationsInput $input): Outcome
    {
        $outcome = Run::command(ShowActivationsCommand::class, $input, $this->home, [
            ConsoleApi::class => new ConsoleApi(new AdobeApi(), $this->url('console')),
            RuntimeApi::class => new RuntimeApi(new AdobeApi(), $this->url('runtime/api/v1')),
            Since::class => new Since(new DateTimeImmutable('2026-12-16 05:47:00', new DateTimeZone('UTC'))),
        ]);
        self::assertInstanceOf(Outcome::class, $outcome);

        return $outcome;
    }

    private static function errorHandler(): mixed
    {
        $handler = set_error_handler(null);
        restore_error_handler();

        return $handler;
    }

    /** @return list<list<scalar|null>> */
    private static function rows(Outcome $outcome): array
    {
        self::assertNotNull($outcome->table);

        return $outcome->table->rows;
    }

    private function url(string $path): string
    {
        return "http://127.0.0.1:{$this->adobe->port}/$path";
    }
}
