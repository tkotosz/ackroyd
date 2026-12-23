<?php

declare(strict_types=1);

namespace Ackroyd\Tests\Ports\Cli;

use Ackroyd\Cloud\Logs\CheckLogOptions;
use Ackroyd\Cloud\Logs\ListLogsCommand;
use Ackroyd\Cloud\Logs\ListLogsInput;
use Ackroyd\Cloud\Logs\LogScript;
use Ackroyd\Cloud\Logs\MergeByTime;
use Ackroyd\Cloud\Logs\NewEntries;
use Ackroyd\Cloud\Logs\ReadEveryNode;
use Ackroyd\Cloud\Logs\ShowLogFiles;
use Ackroyd\Cloud\Logs\ShowLogsCommand;
use Ackroyd\Cloud\Logs\ShowLogsInput;
use Ackroyd\Cloud\Logs\ShowOrFollow;
use Ackroyd\Cloud\Logs\ShowReportCommand;
use Ackroyd\Cloud\Logs\ShowReportInput;
use Ackroyd\Core\ExitCode;
use Ackroyd\Core\MagentoCloud;
use Ackroyd\Tests\Folders;
use DateTimeImmutable;
use DateTimeZone;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Process\Process;
use Turnout\Console\Message;
use Turnout\Console\Outcome;
use Turnout\Console\Table;
use Turnout\Console\Tone;
use Turnout\Pipeline\Answer;
use Turnout\Pipeline\AnswersBy;
use Turnout\Pipeline\Stop;
use Turnout\Pipeline\Waiting;

use function Safe\file_put_contents;
use function Safe\gzencode;
use function Safe\json_encode;
use function Safe\mkdir;
use function Safe\putenv;
use function Safe\symlink;
use function Safe\touch;

/**
 * cloud:logs and cloud:logs:report on made-up nodes: the fake magento-cloud runs each node's
 * script here, in that node's folder, so the script itself is what is tested, once with the
 * awk on the PATH and once with mawk (an integration environment's), when it is installed.
 */
final class LogsCommandsTest extends TestCase
{
    private string $nodes;
    private string $home;

    /** @return iterable<string, array{string}> */
    public static function awks(): iterable
    {
        yield 'awk' => [''];
        yield 'mawk' => ['/usr/bin/mawk'];
    }

    protected function setUp(): void
    {
        $this->nodes = Folders::make('nodes');
        $this->home = Folders::make('home');
        // Symfony's Process passes on only what $_SERVER or $_ENV hold too, not what putenv() set
        $_ENV['FAKE_NODES'] = $this->nodes;
        $this->staging();
        $this->integration();
    }

    protected function tearDown(): void
    {
        unset($_ENV['FAKE_NODES'], $_ENV['FAKE_AWK_DIR']);
        Folders::remove($this->nodes);
        Folders::remove($this->home);
    }

    #[DataProvider('awks')]
    public function testEveryNodesEntriesAreMergedByTimeAStackTraceKeptWithItsEntry(string $awk): void
    {
        $this->use($awk);

        self::assertEquals(
            Outcome::text(
                "3| [2026-12-15T10:00:01.000000+00:00] main.DEBUG: debug on three, won't stop [] []",
                '1| [2026-12-15T10:00:01.100000+00:00] main.INFO: first on one [] []',
                '2| [2026-12-15T10:00:02.000000+00:00] main.INFO: second on two [] []',
                '1| [2026-12-15T10:00:03.000000+00:00] main.ERROR: payment failed [] []',
                '2| [2026-12-15T10:00:03.500000+00:00] main.CRITICAL: Exception: Boom {"exception":"(Boom)"}',
                '2| #0 /app/vendor/Made/Up.php(12): Made\Up->call()',
                '2| #1 {main} []',
            )->with(Tone::Note, 'system from 3 nodes: the last 5 of 5 entries.'),
            $this->logs(new ShowLogsInput(['system'])),
        );
    }

    #[DataProvider('awks')]
    public function testTheFiltersKeepWholeEntriesAndLinesKeepsTheLastOnes(string $awk): void
    {
        $this->use($awk);

        self::assertEquals(
            Outcome::text(
                '2| [2026-12-15T10:00:03.500000+00:00] main.CRITICAL: Exception: Boom {"exception":"(Boom)"}',
                '2| #0 /app/vendor/Made/Up.php(12): Made\Up->call()',
                '2| #1 {main} []',
            )->with(Tone::Note, 'system from 3 nodes: the last 1 of 1 entries that matched.'),
            $this->logs(new ShowLogsInput(['system'], grep: 'MADE\\\\UP->')),
        );
        self::assertEquals(
            Outcome::text(
                '1| [2026-12-15T10:00:03.000000+00:00] main.ERROR: payment failed [] []',
                '2| [2026-12-15T10:00:03.500000+00:00] main.CRITICAL: Exception: Boom {"exception":"(Boom)"}',
                '2| #0 /app/vendor/Made/Up.php(12): Made\Up->call()',
                '2| #1 {main} []',
            )->with(Tone::Note, 'system from 3 nodes: the last 2 of 2 entries that matched.'),
            $this->logs(new ShowLogsInput(['system'], level: 'ERROR')),
        );
        self::assertEquals(
            Outcome::text(
                '1| [2026-12-15T10:00:03.000000+00:00] main.ERROR: payment failed [] []',
                '2| [2026-12-15T10:00:03.500000+00:00] main.CRITICAL: Exception: Boom {"exception":"(Boom)"}',
                '2| #0 /app/vendor/Made/Up.php(12): Made\Up->call()',
                '2| #1 {main} []',
            )->with(Tone::Note, 'system from 3 nodes: the last 2 of 3 entries that matched.'),
            $this->logs(new ShowLogsInput(['system'], since: '2026-12-15 10:00:02', grep: 'o', lines: 2)),
        );
    }

    #[DataProvider('awks')]
    public function testRotatedFilesAreReadOnlyWhenSinceReachesThem(string $awk): void
    {
        $this->use($awk);

        self::assertSame(
            ['[2026-12-15T09:00:00+00:00] main.INFO: cron today [] []'],
            $this->lines(new ShowLogsInput(['cron'], instance: '1')),
        );
        self::assertSame(
            [
                '[2026-12-14T09:00:00+00:00] main.INFO: cron yesterday [] []',
                '[2026-12-15T09:00:00+00:00] main.INFO: cron today [] []',
            ],
            $this->lines(new ShowLogsInput(['cron'], instance: '1', since: '2026-12-14')),
        );
        self::assertSame(
            [
                '[2026-12-13T09:00:00+00:00] main.INFO: cron two days ago, gzipped [] []',
                '[2026-12-14T09:00:00+00:00] main.INFO: cron yesterday [] []',
                '[2026-12-15T09:00:00+00:00] main.INFO: cron today [] []',
            ],
            $this->lines(new ShowLogsInput(['cron'], instance: '1', since: '2026-12-13T08:00')),
        );
    }

    #[DataProvider('awks')]
    public function testAPlatformLogIsFoundWhereTheEnvironmentKeepsIt(string $awk): void
    {
        $this->use($awk);

        self::assertSame(
            ['1| 203.0.113.9 - - [15/Dec/2026:10:00:05 +0000] "GET /made-up HTTP/1.1" 200 12 "-" "curl"'],
            $this->lines(new ShowLogsInput(['platform/access'], since: '2026-12-15 10:00:05')),
        );
        self::assertSame(
            ['2026/12/15 10:00:06 [error] 1#0: *1 made-up error'],
            $this->lines(new ShowLogsInput(['platform/error'], environment: 'integration')),
        );
        self::assertSame(
            [
                "[2026-12-15 10:00:01.000000] Launching command 'one'.",
                "[2026-12-15 10:01:01.000000] Launching command 'two'.",
            ],
            $this->lines(new ShowLogsInput(['platform/cron'], environment: 'integration')),
        );
    }

    public function testTwoNodesArePrefixedAndOneIsNot(): void
    {
        self::assertEquals(
            Outcome::text(
                '1| [2026-12-15T10:00:01+00:00] main.INFO: one of a pair [] []',
                '2| [2026-12-15T10:00:02+00:00] main.INFO: two of a pair [] []',
            )->with(Tone::Note, 'system from 2 nodes: the last 2 of 2 entries.'),
            $this->logs(new ShowLogsInput(['system'], environment: 'pair')),
        );
        self::assertEquals(
            Outcome::text('2026/12/15 10:00:06 [error] 1#0: *1 made-up error')
                ->with(Tone::Note, 'platform/error from one node: the last 1 of 1 entries.'),
            $this->logs(new ShowLogsInput(['platform/error'], environment: 'integration')),
        );
    }

    public function testAQuoteInTheFilterIsMatchedAsItIs(): void
    {
        self::assertSame(
            ["3| [2026-12-15T10:00:01.000000+00:00] main.DEBUG: debug on three, won't stop [] []"],
            $this->lines(new ShowLogsInput(['system'], grep: "won't", lines: 1)),
        );
    }

    public function testNothingMatchingIsSaid(): void
    {
        self::assertEquals(
            Outcome::text()->with(Tone::Note, 'No entry of system matched, on 3 nodes.'),
            $this->logs(new ShowLogsInput(['system'], grep: 'nothing says this')),
        );
    }

    #[DataProvider('awks')]
    public function testSeveralLogsAreMergedByTimeEachLinePrefixedWithItsNodeAndLog(string $awk): void
    {
        $this->use($awk);

        self::assertEquals(
            Outcome::text(
                '1 exception| [2026-12-15T10:00:00+00:00] main.CRITICAL: one [] []',
                "3 system| [2026-12-15T10:00:01.000000+00:00] main.DEBUG: debug on three, won't stop [] []",
                '1 system| [2026-12-15T10:00:01.100000+00:00] main.INFO: first on one [] []',
                '2 system| [2026-12-15T10:00:02.000000+00:00] main.INFO: second on two [] []',
                '1 system| [2026-12-15T10:00:03.000000+00:00] main.ERROR: payment failed [] []',
                '2 system| [2026-12-15T10:00:03.500000+00:00] main.CRITICAL: Exception: Boom {"exception":"(Boom)"}',
                '2 system| #0 /app/vendor/Made/Up.php(12): Made\Up->call()',
                '2 system| #1 {main} []',
            )
                ->with(Tone::Note, 'exception, system from 3 nodes: the last 6 of 6 entries.')
                ->with(Tone::Warning, 'Nodes 2, 3 have no exception.'),
            $this->logs(new ShowLogsInput(['exception', 'system', 'exception'])),
        );
        self::assertEquals(
            Outcome::text(
                "platform/cron| [2026-12-15 10:00:01.000000] Launching command 'one'.",
                'platform/error| 2026/12/15 10:00:06 [error] 1#0: *1 made-up error',
                "platform/cron| [2026-12-15 10:01:01.000000] Launching command 'two'.",
            )
                ->with(Tone::Note, 'platform/error, platform/cron, nope from one node: the last 3 of 3 entries.')
                ->with(Tone::Warning, 'No node has nope.'),
            $this->logs(new ShowLogsInput(['platform/error', 'platform/cron', 'nope'], environment: 'integration')),
        );
    }

    #[DataProvider('awks')]
    public function testCountGivesTheEntriesThatMatchedADayEveryNodeTogether(string $awk): void
    {
        $this->use($awk);

        self::assertEquals(
            Outcome::table(Table::of([['day' => '2026-12-15', 'entries' => 5]]))
                ->with(Tone::Note, 'system on 3 nodes: 5 entries, on 1 day.', self::CURRENT),
            $this->logs(new ShowLogsInput(['system'], count: true)),
        );
        self::assertEquals(
            Outcome::table(Table::of([
                ['day' => '2026-12-13', 'entries' => 1],
                ['day' => '2026-12-14', 'entries' => 1],
                ['day' => '2026-12-15', 'entries' => 1],
            ]))->with(Tone::Note, 'cron on one node: 3 entries matched, on 3 days.'),
            $this->logs(new ShowLogsInput(['cron'], instance: '1', since: '2026-12-13T08:00', count: true)),
        );
        self::assertEquals(
            Outcome::table(Table::of([['day' => '2026-12-15', 'exception' => 1, 'system' => 2, 'entries' => 3]]))
                ->with(Tone::Note, 'exception, system on 3 nodes: 3 entries matched, on 1 day.')
                ->with(Tone::Warning, 'Nodes 2, 3 have no exception.'),
            $this->logs(new ShowLogsInput(['exception', 'system'], level: 'error', since: '2026-12-15', count: true)),
        );
    }

    #[DataProvider('awks')]
    public function testCountPutsEntriesWithoutATimeLastAndSaysWhenNoneMatched(string $awk): void
    {
        $this->use($awk);
        $this->file(
            'integration/1/home/var/log/notime.log',
            "no time here\nnor here\n[2026-12-15T10:00:00+00:00] main.INFO: then one [] []\n",
        );

        self::assertEquals(
            Outcome::table(Table::of([
                ['day' => '2026-12-15', 'entries' => 1],
                ['day' => '(no time)', 'entries' => 1],
            ]))->with(Tone::Note, 'notime on one node: 2 entries, on 2 days.', self::CURRENT),
            $this->logs(new ShowLogsInput(['notime'], environment: 'integration', count: true)),
        );
        self::assertEquals(
            Outcome::table(Table::of([], ['day', 'entries']))
                ->with(Tone::Note, 'No entry of notime matched, on one node.', self::CURRENT),
            $this->logs(new ShowLogsInput(['notime'], environment: 'integration', grep: 'nothing', count: true)),
        );
        self::assertEquals(
            Outcome::table(Table::of([['day' => '2026-12-15', 'entries' => 1]]))
                ->with(Tone::Note, 'notime on one node: 1 entry matched, on 1 day.', self::CURRENT),
            $this->logs(new ShowLogsInput(['notime'], environment: 'integration', grep: 'then', count: true)),
        );
    }

    #[DataProvider('awks')]
    public function testUntilKeepsTheEntriesUpToItsTime(string $awk): void
    {
        $this->use($awk);

        self::assertEquals(
            Outcome::text(
                "3| [2026-12-15T10:00:01.000000+00:00] main.DEBUG: debug on three, won't stop [] []",
                '1| [2026-12-15T10:00:01.100000+00:00] main.INFO: first on one [] []',
                '2| [2026-12-15T10:00:02.000000+00:00] main.INFO: second on two [] []',
            )->with(Tone::Note, 'system from 3 nodes: the last 3 of 3 entries that matched.'),
            $this->logs(new ShowLogsInput(['system'], until: '2026-12-15 10:00:02')),
        );
        self::assertSame(
            ['2| [2026-12-15T10:00:02.000000+00:00] main.INFO: second on two [] []'],
            $this->lines(new ShowLogsInput(['system'], since: '2026-12-15T10:00:02', until: '2026-12-15T10:00:02')),
        );
    }

    #[DataProvider('awks')]
    public function testAPhpFpmLogsLinesAreEntriesWithTheirTimeAndLevel(string $awk): void
    {
        $this->use($awk);
        $this->file('integration/1/log/app.log', <<<'LOG'
            [15-Dec-2026 10:00:01] NOTICE: fpm is running, pid 200
            NOTICE: the log buffer is full (1024). The access log request has been truncated.
            [15-Dec-2026 10:00:05] WARNING: [pool web] child 7 exited on signal 9 (SIGKILL) after 66.2 seconds
            NOTICE: the log buffer is full (1024). The access log request has been truncated.

            LOG);
        $killed = '[15-Dec-2026 10:00:05] WARNING: [pool web] child 7 exited on signal 9 (SIGKILL) after 66.2 seconds';
        $full = 'NOTICE: the log buffer is full (1024). The access log request has been truncated.';

        self::assertEquals(
            Outcome::text($killed, $full)
                ->with(Tone::Note, 'platform/app from one node: the last 2 of 4 entries.'),
            $this->logs(new ShowLogsInput(['platform/app'], environment: 'integration', lines: 2)),
        );
        self::assertSame(
            [$killed, $full],
            $this->lines(new ShowLogsInput(['platform/app'], environment: 'integration', since: '2026-12-15 10:00:02')),
        );
        self::assertSame(
            [$killed],
            $this->lines(new ShowLogsInput(['platform/app'], environment: 'integration', level: 'warning')),
        );
        self::assertSame(
            [$killed],
            $this->lines(new ShowLogsInput(['platform/app'], environment: 'integration', grep: 'signal 9')),
        );
        self::assertSame(
            ['[15-Dec-2026 10:00:01] NOTICE: fpm is running, pid 200', $full],
            $this->lines(new ShowLogsInput(['platform/app'], environment: 'integration', until: '2026-12-15 10:00:04')),
        );
    }

    #[DataProvider('awks')]
    public function testCountGivesTheEntriesThatMatchedAnHourOrAMinute(string $awk): void
    {
        $this->use($awk);
        $this->file('integration/1/home/var/log/hours.log', <<<'LOG'
            no time here
            [2026-12-15T09:00:10+00:00] main.INFO: one [] []
            [2026-12-15T09:00:50+00:00] main.INFO: two [] []
            [2026-12-15T09:01:00+00:00] main.INFO: three [] []
            [2026-12-15T10:30:00+00:00] main.INFO: four [] []

            LOG);

        self::assertEquals(
            Outcome::table(Table::of([
                ['hour' => '2026-12-15 09:00', 'entries' => 3],
                ['hour' => '2026-12-15 10:00', 'entries' => 1],
                ['hour' => '(no time)', 'entries' => 1],
            ]))->with(Tone::Note, 'hours on one node: 5 entries, on 3 hours.', self::CURRENT),
            $this->logs(new ShowLogsInput(['hours'], environment: 'integration', count: true, per: 'hour')),
        );
        self::assertEquals(
            Outcome::table(Table::of([
                ['minute' => '2026-12-15 09:00', 'entries' => 2],
                ['minute' => '2026-12-15 09:01', 'entries' => 1],
            ]))->with(Tone::Note, 'hours on one node: 3 entries matched, on 2 minutes.'),
            $this->logs(new ShowLogsInput(
                ['hours'],
                environment: 'integration',
                since: '2026-12-15 09:00',
                until: '2026-12-15 09:59',
                count: true,
                per: 'MINUTE',
            )),
        );
        self::assertEquals(
            Outcome::table(Table::of([['minute' => '2026-12-15 10:30', 'entries' => 1]]))
                ->with(Tone::Note, 'hours on one node: 1 entry matched, on 1 minute.'),
            $this->logs(new ShowLogsInput(
                ['hours'],
                environment: 'integration',
                since: '2026-12-15 10:00',
                count: true,
                per: 'minute',
            )),
        );
    }

    private const string CURRENT = 'Only the current files were counted: --since (7d, 2026-12-01) reaches back '
        . 'into the rotated ones.';

    #[DataProvider('awks')]
    public function testWithoutALogEveryMagentoLogIsReadAnEntryInSeveralShownOnce(string $awk): void
    {
        $this->use($awk);
        $this->everyLog();

        self::assertEquals(
            Outcome::text(
                '1 cron| [2026-12-15T09:00:00+00:00] main.INFO: cron today [] []',
                '1 exception| [2026-12-15T10:00:00+00:00] main.CRITICAL: one [] []',
                "3 system| [2026-12-15T10:00:01.000000+00:00] main.DEBUG: debug on three, won't stop [] []",
                '1 debug,system| [2026-12-15T10:00:01.100000+00:00] main.INFO: first on one [] []',
                '3 debug| [2026-12-15T10:00:01.100000+00:00] main.INFO: first on one [] []',
                '2 system| [2026-12-15T10:00:02.000000+00:00] main.INFO: second on two [] []',
                '1 var/log/payment/converge.log| [2026-12-15T10:00:02.500000+00:00] main.INFO: paid [] []',
                '1 debug,system| [2026-12-15T10:00:03.000000+00:00] main.ERROR: payment failed [] []',
                '1 debug| [2026-12-15T10:00:03.000000+00:00] main.ERROR: payment failed [] []',
                '2 system| [2026-12-15T10:00:03.500000+00:00] main.CRITICAL: Exception: Boom {"exception":"(Boom)"}',
                '2 system| #0 /app/vendor/Made/Up.php(12): Made\Up->call()',
                '2 system| #1 {main} []',
            )->with(Tone::Note, 'the Magento logs from 3 nodes: the last 10 of 12 entries.', MergeByTime::SHOWN_ONCE),
            $this->logs(new ShowLogsInput()),
        );
        self::assertEquals(
            Outcome::text(
                'exception| [2026-12-15T10:00:00+00:00] main.CRITICAL: one [] []',
                'debug,system| [2026-12-15T10:00:03.000000+00:00] main.ERROR: payment failed [] []',
                'debug| [2026-12-15T10:00:03.000000+00:00] main.ERROR: payment failed [] []',
            )->with(
                Tone::Note,
                'the Magento logs from one node: the last 3 of 4 entries that matched.',
                MergeByTime::SHOWN_ONCE,
            ),
            $this->logs(new ShowLogsInput(instance: '1', level: 'error')),
        );
    }

    #[DataProvider('awks')]
    public function testWithoutALogTheCountHasAColumnForEachMagentoLogThatMatched(string $awk): void
    {
        $this->use($awk);
        $this->everyLog();
        $day = static fn (string $day, int $cron, int $debug, int $exception, int $system, int $paid): array => [
            'day' => $day,
            'cron' => $cron,
            'debug' => $debug,
            'exception' => $exception,
            'system' => $system,
            'var/log/payment/converge.log' => $paid,
            'entries' => $cron + $debug + $exception + $system + $paid,
        ];

        self::assertEquals(
            Outcome::table(Table::of([
                $day('2026-12-13', 1, 0, 0, 0, 0),
                $day('2026-12-14', 1, 0, 0, 0, 0),
                $day('2026-12-15', 1, 4, 1, 5, 1),
            ]))->with(
                Tone::Note,
                'the Magento logs on 3 nodes: 14 entries matched, on 3 days.',
                MergeByTime::COUNTED_IN_EACH,
            ),
            $this->logs(new ShowLogsInput(since: '2026-12-13T08:00', count: true)),
        );
        self::assertEquals(
            Outcome::table(Table::of([
                ['day' => '2026-12-15', 'debug' => 2, 'exception' => 1, 'system' => 2, 'entries' => 5],
            ]))
                ->with(
                    Tone::Note,
                    'the Magento logs on 3 nodes: 5 entries matched, on 1 day.',
                    MergeByTime::COUNTED_IN_EACH,
                    self::CURRENT,
                ),
            $this->logs(new ShowLogsInput(level: 'error', count: true)),
        );
        self::assertEquals(
            Outcome::table(Table::of([], ['day', 'entries']))
                ->with(Tone::Note, 'No entry of the Magento logs matched, on 3 nodes.', self::CURRENT),
            $this->logs(new ShowLogsInput(grep: 'nothing says this', count: true)),
        );
    }

    public function testWithoutALogANodeWithoutMagentoLogsIsNotFound(): void
    {
        self::assertEquals(
            Outcome::failure(
                'No node has a Magento log (no .log file under var/log).',
                'A Magento log is named as in var/log (exception, system, debug), a platform one as '
                . 'platform/<name> (platform/access, platform/error, platform/cron); cloud:logs:list shows them.',
            )->exitingWith(ExitCode::NOT_FOUND),
            $this->logs(new ShowLogsInput(environment: 'integration')),
        );
    }

    public function testNodesWithoutTheLogAreWarnedAboutAndNoNodeIsNotFound(): void
    {
        $outcome = $this->logs(new ShowLogsInput(['exception']));
        self::assertInstanceOf(Outcome::class, $outcome);
        self::assertEquals(new Message(Tone::Warning, ['Nodes 2, 3 have no exception.']), $outcome->messages[2]);

        self::assertEquals(
            Outcome::failure(
                "No node has the log nope ($this->nodes/staging/1/home/var/log/nope.log).",
                'A Magento log is named as in var/log (exception, system, debug), a platform one as '
                . 'platform/<name> (platform/access, platform/error, platform/cron); cloud:logs:list shows them.',
            )->exitingWith(ExitCode::NOT_FOUND),
            $this->logs(new ShowLogsInput(['nope'])),
        );
        self::assertSame(
            "No node has any of the logs nope, gone ($this->nodes/staging/1/home/var/log/nope.log, …).",
            $this->firstLogLine(new ShowLogsInput(['nope', 'gone'])),
        );
    }

    /** @return iterable<string, array{ShowLogsInput, array<string, string>}> */
    public static function badOptions(): iterable
    {
        $notALog = ['log' => CheckLogOptions::LOG_FORMS];
        yield 'following every log' => [
            new ShowLogsInput(follow: true),
            ['follow' => CheckLogOptions::FOLLOW_NAMED],
        ];
        yield 'a log going up' => [new ShowLogsInput(['../etc/passwd']), $notALog];
        yield 'a log with a space' => [new ShowLogsInput(['sys tem']), $notALog];
        yield "Magento's config" => [new ShowLogsInput(['app/etc/env.php']), $notALog];
        yield 'a file by its full path' => [new ShowLogsInput(['/app/x/app/etc/env.php']), $notALog];
        yield 'var/log, then up' => [new ShowLogsInput(['var/log/../../app/etc/env.php']), $notALog];
        yield 'a token file' => [new ShowLogsInput(['/mnt/shared/fastly_tokens.txt']), $notALog];
        yield 'a platform log going up' => [new ShowLogsInput(['platform/../x']), $notALog];
        yield 'not a .log under var/log' => [new ShowLogsInput(['var/log/secrets.txt']), $notALog];
        yield 'a log, then a file that is none' => [new ShowLogsInput(['system', 'app/etc/env.php']), $notALog];
        yield 'a time, a level and a count' => [
            new ShowLogsInput(['system'], since: 'yesterday', level: 'loud', lines: 0),
            [
                'since' => 'a time, UTC (2026-12-14 08:00) or how long ago (90m, 2h, 1d)',
                'level' => 'debug, info, notice, warning, error, critical, alert, emergency',
                'lines' => 'at least 1',
            ],
        ];
        yield 'counting a follow' => [
            new ShowLogsInput(['system'], count: true, follow: true),
            ['count' => 'not with --follow: counts are of what is there'],
        ];
        yield 'an end that is no time' => [
            new ShowLogsInput(['system'], until: 'tomorrow'),
            ['until' => CheckLogOptions::TIME],
        ];
        yield 'an end before the start' => [
            new ShowLogsInput(['system'], since: '2026-12-15 10:00', until: '2026-12-15 09:59'),
            ['until' => 'not before --since'],
        ];
        yield 'an end to a follow' => [
            new ShowLogsInput(['system'], until: '1h', follow: true),
            ['until' => 'not with --follow: a follow has no end'],
        ];
        yield 'counting a week' => [
            new ShowLogsInput(['system'], count: true, per: 'week'),
            ['per' => 'day, hour, minute'],
        ];
        yield 'a period without counting' => [
            new ShowLogsInput(['system'], per: 'hour'),
            ['per' => 'only with --count'],
        ];
    }

    /** @param array<string, string> $problems */
    #[DataProvider('badOptions')]
    public function testOptionsGivenWronglyAreRefusedBeforeAnythingIsAsked(ShowLogsInput $input, array $problems): void
    {
        // a project magento-cloud doesn't know: had anything been asked, it would have failed
        $unknownProject = new ShowLogsInput(
            $input->logs,
            'missing',
            since: $input->since,
            until: $input->until,
            level: $input->level,
            lines: $input->lines,
            count: $input->count,
            per: $input->per,
            follow: $input->follow,
        );

        self::assertEquals(Outcome::invalid($problems), $this->logs($unknownProject));
    }

    #[DataProvider('awks')]
    public function testALogFileIsReadUnderVarLogOrThePlatformsLogFolder(string $awk): void
    {
        $this->use($awk);
        $this->file(
            'integration/1/home/var/log/payment/converge.log',
            "[2026-12-15T10:00:07+00:00] main.INFO: paid [] []\n",
        );

        self::assertSame(
            ['[2026-12-15T10:00:07+00:00] main.INFO: paid [] []'],
            $this->lines(new ShowLogsInput(['var/log/payment/converge.log'], environment: 'integration')),
        );
        self::assertSame(
            ['2026/12/15 10:00:06 [error] 1#0: *1 made-up error'],
            $this->lines(new ShowLogsInput(['/var/log/error.log'], environment: 'integration')),
        );
    }

    #[DataProvider('awks')]
    public function testAGrepAwkCannotCompileIsRefused(string $awk): void
    {
        $this->use($awk);

        self::assertEquals(
            Outcome::invalid(['grep' => ReadEveryNode::GREP]),
            $this->logs(new ShowLogsInput(['system'], grep: '(')),
        );
    }

    #[DataProvider('awks')]
    public function testFollowingPrintsEveryNodesNewMatchingEntriesAsTheyCome(string $awk): void
    {
        $this->use($awk);
        $printed = [];
        $waited = 0;
        $started = microtime(true);
        $appended = false;
        $answers = new AnswersBy(
            Answer::to(NewEntries::class, static function (NewEntries $new) use (&$printed): null {
                array_push($printed, ...$new->lines);

                return null;
            }),
            Answer::to(Waiting::class, function () use (&$waited, &$appended, &$printed, $started): ?Stop {
                ++$waited;
                // tail -F has started on every node by then
                if (!$appended && microtime(true) - $started > 1.5) {
                    $this->append('staging/1/home/var/log/system.log', <<<'LOG'
                        [2026-12-15T10:00:05+00:00] main.ERROR: appended on one [] []
                        [2026-12-15T10:00:05+00:00] main.INFO: not this one [] []

                        LOG);
                    $this->append('staging/2/home/var/log/system.log', <<<'LOG'
                        [2026-12-15T10:00:06+00:00] main.INFO: appended on two
                        with a second line []


                        LOG);
                    $appended = true;
                }

                return count($printed) >= 3 || microtime(true) - $started > 15 ? new Stop() : null;
            }),
        );

        $outcome = Run::command(
            ShowLogsCommand::class,
            new ShowLogsInput(['system'], 'abc', 'staging', grep: 'appended', follow: true),
            $this->home,
            [
                LogScript::class => new LogScript('$FAKE_ROOT', '0.2'),
                ShowOrFollow::class => new ShowOrFollow(
                    new MagentoCloud(Folders::fake('magento-cloud')),
                    new LogScript('$FAKE_ROOT', '0.2'),
                    0.05,
                ),
            ],
            $answers,
        );

        $one = array_search('1| [2026-12-15T10:00:05+00:00] main.ERROR: appended on one [] []', $printed, true);
        $two = array_search('2| [2026-12-15T10:00:06+00:00] main.INFO: appended on two', $printed, true);
        self::assertCount(3, $printed, implode("\n", $printed));
        self::assertIsInt($one);
        self::assertIsInt($two);
        self::assertSame('2| with a second line []', $printed[$two + 1] ?? null);
        self::assertEquals(
            new Outcome(0, [new Message(Tone::Note, [
                'No entry of system matched, on 3 nodes.',
                'Followed system on 3 nodes: 2 new entries.',
            ])]),
            $outcome,
        );
        self::assertGreaterThan(0, $waited);
        usleep(600_000);
        $left = new Process(['pgrep', '-f', $this->nodes]);
        $left->run();
        self::assertSame('', $left->getOutput(), 'the follow ended what it started on every node');
    }

    public function testFollowingSeveralLogsPrefixesEachLineWithItsLog(): void
    {
        $printed = [];
        $started = microtime(true);
        $appended = false;
        $answers = new AnswersBy(
            Answer::to(NewEntries::class, static function (NewEntries $new) use (&$printed): null {
                array_push($printed, ...$new->lines);

                return null;
            }),
            Answer::to(Waiting::class, function () use (&$appended, &$printed, $started): ?Stop {
                if (!$appended && microtime(true) - $started > 1.5) {
                    $this->append('integration/1/log/error.log', "2026/12/15 10:02:00 [error] appended error\n");
                    $this->append('integration/1/log/cron.log', "[2026-12-15 10:02:01.000000] appended cron\n");
                    $appended = true;
                }

                return count($printed) >= 2 || microtime(true) - $started > 15 ? new Stop() : null;
            }),
        );

        $outcome = Run::command(
            ShowLogsCommand::class,
            new ShowLogsInput(
                ['platform/error', 'platform/cron', 'nope'],
                'abc',
                'integration',
                grep: 'appended',
                follow: true,
            ),
            $this->home,
            [
                LogScript::class => new LogScript('$FAKE_ROOT', '0.2'),
                ShowOrFollow::class => new ShowOrFollow(
                    new MagentoCloud(Folders::fake('magento-cloud')),
                    new LogScript('$FAKE_ROOT', '0.2'),
                    0.05,
                ),
            ],
            $answers,
        );

        sort($printed);
        self::assertSame(
            [
                'platform/cron| [2026-12-15 10:02:01.000000] appended cron',
                'platform/error| 2026/12/15 10:02:00 [error] appended error',
            ],
            $printed,
        );
        self::assertEquals(
            new Outcome(0, [
                new Message(Tone::Note, [
                    'No entry of platform/error, platform/cron, nope matched, on one node.',
                    'Followed platform/error, platform/cron, nope on one node: 2 new entries.',
                ]),
                new Message(Tone::Warning, ['No node has nope.']),
            ]),
            $outcome,
        );
    }

    public function testTheLastEntriesArePrintedFirstAndStopEndsTheFollowRightAway(): void
    {
        $printed = [];
        $answers = new AnswersBy(
            Answer::to(NewEntries::class, static function (NewEntries $new) use (&$printed): Stop {
                array_push($printed, ...$new->lines);

                return new Stop();
            }),
        );

        $outcome = Run::command(
            ShowLogsCommand::class,
            new ShowLogsInput(['platform/error'], 'abc', 'integration', follow: true),
            $this->home,
            [LogScript::class => new LogScript('$FAKE_ROOT')],
            $answers,
        );

        self::assertSame(['2026/12/15 10:00:06 [error] 1#0: *1 made-up error'], $printed);
        self::assertEquals(
            new Outcome(0, [new Message(Tone::Note, [
                'platform/error from one node: the last 1 of 1 entries.',
                'Followed platform/error on one node: 0 new entries.',
            ])]),
            $outcome,
        );
    }

    public function testFollowingAFileThatIsNoLogIsRefusedBeforeAnythingIsAsked(): void
    {
        self::assertEquals(
            Outcome::invalid(['log' => CheckLogOptions::LOG_FORMS]),
            $this->logs(new ShowLogsInput(['app/etc/env.php'], 'missing', follow: true)),
        );
    }

    public function testAFollowNoNodeKeepsUpUntilAStopFailsAndSaysWhy(): void
    {
        $started = microtime(true);
        $answers = new AnswersBy(
            Answer::to(NewEntries::class, static fn (): null => null),
            Answer::to(Waiting::class, static fn (): ?Stop => microtime(true) - $started > 15 ? new Stop() : null),
        );

        $outcome = Run::command(
            ShowLogsCommand::class,
            new ShowLogsInput(['platform/error'], 'nofollow', 'integration', follow: true),
            $this->home,
            [LogScript::class => new LogScript('$FAKE_ROOT')],
            $answers,
        );

        self::assertEquals(
            Outcome::failure(
                'Following platform/error ended: no node is followed any more (0 new entries).',
                'node 1 ended (exit code 255: Connection to ssh.example.magento.cloud closed by remote host.)',
            )->exitingWith(ExitCode::CLOUD_FAILED),
            $outcome,
        );
    }

    public function testTheLogsEveryNodeHasAreListedTheLatestChangedFirst(): void
    {
        $this->file('pair/1/home/var/log/system.log', str_repeat('x', 2048), '2026-12-15 10:00:00');
        $this->file('pair/2/home/var/log/system.log', str_repeat('x', 1024), '2026-12-15 11:00:00');
        $this->file('pair/1/home/var/log/system.log.1', 'older', '2026-12-14 23:59:00');
        $this->file('pair/1/home/var/log/system.log.2.gz', 'oldest', '2026-12-13 23:59:00');
        $this->file('pair/2/home/var/log/system.log.1', 'older', '2026-12-14 23:58:00');
        $this->file('pair/1/home/var/log/payment/converge.log', str_repeat('x', 10), '2026-12-15 09:00:00');
        $this->file('pair/1/home/var/log/notes.txt', 'not a log', '2026-12-15 12:00:00');
        $this->file('pair/1/home/var/log/odd name.log', 'not readable by cloud:logs', '2026-12-15 12:00:00');
        $this->file('pair/2/home/var/log/exception.log.1', 'only a rotated one', '2026-12-15 12:00:00');
        $this->file('pair/1/log/platform/home/access.log', str_repeat('x', 1_572_864), '2026-12-15 08:00:00');
        $this->file('pair/2/log/platform/home/access.log.1.gz', 'older', '2026-12-14 23:00:00');

        self::assertEquals(
            Outcome::table(Table::of([
                [
                    'log' => 'system',
                    'nodes' => '1 2',
                    'size' => '3.0 KB',
                    'changed' => '2026-12-15 11:00',
                    'rotated' => 2,
                    'oldest' => '2026-12-13 23:59',
                ],
                [
                    'log' => 'var/log/payment/converge.log',
                    'nodes' => '1',
                    'size' => '10 B',
                    'changed' => '2026-12-15 09:00',
                    'rotated' => 0,
                    'oldest' => null,
                ],
                [
                    'log' => 'platform/access',
                    'nodes' => '1',
                    'size' => '1.5 MB',
                    'changed' => '2026-12-15 08:00',
                    'rotated' => 1,
                    'oldest' => '2026-12-14 23:00',
                ],
            ]))->with(
                Tone::Note,
                '3 logs on 2 nodes, the latest changed first; cloud:logs <log> reads one.',
                self::LIST_NOTE,
            ),
            $this->list(new ListLogsInput('abc', 'pair')),
        );
    }

    public function testListingOneNodeOrAnEnvironmentWithoutLogs(): void
    {
        $outcome = $this->list(new ListLogsInput('abc', 'integration'));
        self::assertInstanceOf(Outcome::class, $outcome);
        self::assertNotNull($outcome->table);
        $listed = array_column($outcome->table->keyed(), 'log');
        sort($listed);
        self::assertSame(['platform/cron', 'platform/error'], $listed);
        self::assertEquals(
            new Message(
                Tone::Note,
                ['2 logs on one node, the latest changed first; cloud:logs <log> reads one.', self::LIST_NOTE],
            ),
            $outcome->messages[0],
        );

        self::assertEquals(
            Outcome::table(Table::of([], ShowLogFiles::COLUMNS))
                ->with(Tone::Note, 'No log on one node.', self::LIST_NOTE),
            $this->list(new ListLogsInput('abc', 'nologs', '1')),
        );
        $failed = $this->list(new ListLogsInput('missing', 'staging'));
        self::assertInstanceOf(Outcome::class, $failed);
        self::assertSame(ExitCode::CLOUD_FAILED, $failed->code);
    }

    private const string LIST_NOTE = 'size and changed: every node together; rotated: the older files a node keeps; '
        . 'oldest: the oldest one\'s last change, about as far back as --since reaches.';

    public function testAReportIsFoundOnTheNodeThatHasItAndItsJsonShown(): void
    {
        self::assertEquals(
            Outcome::text(
                'Made-up failure',
                'url: /made-up/page',
                '',
                '#0 /app/vendor/Made/Up.php(1): call()',
                '#1 {main}',
            )->with(Tone::Note, "Report abc123, from node 2 ($this->nodes/staging/2/home/var/report/ab/abc123)."),
            Run::command(ShowReportCommand::class, new ShowReportInput('abc123', 'abc', 'staging'), $this->home),
        );
        self::assertEquals(
            Outcome::text('An older one', 'url: /older')
                ->with(Tone::Note, "Report cd4567, from node 3 ($this->nodes/staging/3/home/var/report/cd4567)."),
            Run::command(ShowReportCommand::class, new ShowReportInput('cd4567', 'abc', 'staging'), $this->home),
        );
    }

    public function testAReportNoNodeHasIsNotFoundAndAnIdThatIsNoneRefused(): void
    {
        self::assertEquals(
            Outcome::failure(
                'No report fff999 on any of the 3 nodes.',
                'Is it the environment the error page was on? Reports are removed after a while '
                . '(var/report is cleaned).',
            )->exitingWith(ExitCode::NOT_FOUND),
            Run::command(ShowReportCommand::class, new ShowReportInput('fff999', 'abc', 'staging'), $this->home),
        );
        self::assertSame(
            'No report fff999 on the node.',
            $this->firstLine(new ShowReportInput('fff999', 'abc', 'integration')),
        );
        self::assertEquals(
            Outcome::invalid(['id' => 'the report\'s id: letters and digits, as the error page gives it']),
            Run::command(ShowReportCommand::class, new ShowReportInput('../x'), $this->home),
        );
    }

    public function testMagentoCloudFailingIsSaid(): void
    {
        $outcome = $this->logs(new ShowLogsInput(['system'], project: 'missing', instance: '1'));

        self::assertInstanceOf(Outcome::class, $outcome);
        self::assertSame(ExitCode::CLOUD_FAILED, $outcome->code);
    }

    private function use(string $awk): void
    {
        if ($awk === '') {
            return;
        }
        if (!is_executable($awk)) {
            self::markTestSkipped("$awk is not installed");
        }
        mkdir("$this->home/awk");
        symlink($awk, "$this->home/awk/awk");
        $_ENV['FAKE_AWK_DIR'] = "$this->home/awk";
    }

    private function logs(ShowLogsInput $input): mixed
    {
        $input = new ShowLogsInput(
            $input->logs,
            $input->project ?? 'abc',
            $input->environment ?? 'staging',
            $input->instance,
            $input->grep,
            $input->since,
            $input->until,
            $input->level,
            $input->lines,
            $input->count,
            $input->per,
            $input->follow,
        );

        return Run::command(ShowLogsCommand::class, $input, $this->home, [
            LogScript::class => new LogScript('$FAKE_ROOT'),
        ]);
    }

    private function list(ListLogsInput $input): mixed
    {
        return Run::command(ListLogsCommand::class, $input, $this->home, [
            LogScript::class => new LogScript('$FAKE_ROOT'),
        ]);
    }

    private function firstLogLine(ShowLogsInput $input): string
    {
        $outcome = $this->logs($input);
        self::assertInstanceOf(Outcome::class, $outcome);

        return $outcome->messages[0]->lines[0];
    }

    private function firstLine(ShowReportInput $input): string
    {
        $outcome = Run::command(ShowReportCommand::class, $input, $this->home);
        self::assertInstanceOf(Outcome::class, $outcome);

        return $outcome->messages[0]->lines[0];
    }

    /** @return list<string> */
    private function lines(ShowLogsInput $input): array
    {
        $outcome = $this->logs($input);
        self::assertInstanceOf(Outcome::class, $outcome);
        self::assertSame(0, $outcome->code, print_r($outcome->messages, true));

        return $outcome->messages[0]->lines;
    }

    private function staging(): void
    {
        $this->file('staging/1/home/var/log/system.log', <<<'LOG'
            [2026-12-15T10:00:01.100000+00:00] main.INFO: first on one [] []
            [2026-12-15T10:00:03.000000+00:00] main.ERROR: payment failed [] []

            LOG);
        $this->file('staging/2/home/var/log/system.log', <<<'LOG'
            [2026-12-15T10:00:02.000000+00:00] main.INFO: second on two [] []
            [2026-12-15T10:00:03.500000+00:00] main.CRITICAL: Exception: Boom {"exception":"(Boom)"}
            #0 /app/vendor/Made/Up.php(12): Made\Up->call()
            #1 {main} []

            LOG);
        $this->file('staging/3/home/var/log/system.log', <<<'LOG'
            [2026-12-15T10:00:01.000000+00:00] main.DEBUG: debug on three, won't stop [] []

            LOG);
        $this->file('staging/1/home/var/log/exception.log', "[2026-12-15T10:00:00+00:00] main.CRITICAL: one [] []\n");
        $this->file(
            'staging/1/home/var/log/cron.log',
            "[2026-12-15T09:00:00+00:00] main.INFO: cron today [] []\n",
            '2026-12-15 09:00:00',
        );
        $this->file(
            'staging/1/home/var/log/cron.log.1',
            "[2026-12-14T09:00:00+00:00] main.INFO: cron yesterday [] []\n",
            '2026-12-14 23:59:00',
        );
        $this->file(
            'staging/1/home/var/log/cron.log.2.gz',
            gzencode("[2026-12-13T09:00:00+00:00] main.INFO: cron two days ago, gzipped [] []\n"),
            '2026-12-13 23:59:00',
        );
        $this->file(
            'staging/1/log/platform/home/access.log',
            '203.0.113.9 - - [15/Dec/2026:10:00:04 +0000] "GET /earlier HTTP/1.1" 200 12 "-" "curl"' . "\n"
            . '203.0.113.9 - - [15/Dec/2026:10:00:05 +0000] "GET /made-up HTTP/1.1" 200 12 "-" "curl"' . "\n",
        );
        mkdir("$this->nodes/staging/2/log/platform/home", 0o755, true);
        mkdir("$this->nodes/staging/3/log/platform/home", 0o755, true);
        $this->file('staging/2/home/var/report/ab/abc123', "<?php exit; ?>\n" . json_encode([
            '0' => 'Made-up failure',
            '1' => "#0 /app/vendor/Made/Up.php(1): call()\n#1 {main}",
            'url' => '/made-up/page',
        ]));
        $this->file('staging/3/home/var/report/cd4567', json_encode(['0' => 'An older one', 'url' => '/older']));
        mkdir("$this->nodes/staging/1/home/var/report", 0o755, true);
    }

    private function integration(): void
    {
        $this->file('pair/1/home/var/log/system.log', "[2026-12-15T10:00:01+00:00] main.INFO: one of a pair [] []\n");
        $this->file('pair/2/home/var/log/system.log', "[2026-12-15T10:00:02+00:00] main.INFO: two of a pair [] []\n");
        mkdir("$this->nodes/integration/1/home/var/report", 0o755, true);
        $this->file('integration/1/log/error.log', "2026/12/15 10:00:06 [error] 1#0: *1 made-up error\n");
        $this->file(
            'integration/1/log/cron.log',
            "[2026-12-15 10:00:01.000000] Launching command 'one'.\n\n"
            . "[2026-12-15 10:01:01.000000] Launching command 'two'.\n\n",
        );
    }

    /**
     * Beside staging's logs: one in a folder of var/log; a debug log with node 1's system entries
     * (Magento writes one to both), one of them twice, and one with the same entry on node 3; and
     * what no Magento log is: a link out of var/log, a name with a space, a file that is no .log.
     */
    private function everyLog(): void
    {
        $this->file(
            'staging/1/home/var/log/payment/converge.log',
            "[2026-12-15T10:00:02.500000+00:00] main.INFO: paid [] []\n",
        );
        $this->file('staging/1/home/var/log/debug.log', <<<'LOG'
            [2026-12-15T10:00:01.100000+00:00] main.INFO: first on one [] []
            [2026-12-15T10:00:03.000000+00:00] main.ERROR: payment failed [] []
            [2026-12-15T10:00:03.000000+00:00] main.ERROR: payment failed [] []

            LOG);
        $this->file(
            'staging/3/home/var/log/debug.log',
            "[2026-12-15T10:00:01.100000+00:00] main.INFO: first on one [] []\n",
        );
        $this->file('staging/3/home/app/etc/env.php', "[2026-12-15T10:00:04+00:00] main.INFO: env.php was read\n");
        symlink('../../app/etc/env.php', "$this->nodes/staging/3/home/var/log/env.log");
        $this->file('staging/2/home/var/log/odd name.log', "[2026-12-15T10:00:04+00:00] main.INFO: odd was read\n");
        $this->file('staging/2/home/var/log/notes.txt', "[2026-12-15T10:00:04+00:00] main.INFO: txt was read\n");
    }

    private function append(string $path, string $content): void
    {
        file_put_contents("$this->nodes/$path", $content, FILE_APPEND);
    }

    private function file(string $path, string $content, ?string $modified = null): void
    {
        $file = "$this->nodes/$path";
        if (!is_dir(dirname($file))) {
            mkdir(dirname($file), 0o755, true);
        }
        file_put_contents($file, $content);
        if ($modified !== null) {
            touch($file, new DateTimeImmutable($modified, new DateTimeZone('UTC'))->getTimestamp());
        }
    }
}
