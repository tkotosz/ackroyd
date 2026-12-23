<?php

declare(strict_types=1);

namespace Ackroyd\Tests\Ports\Cli;

use Ackroyd\Cloud\Deploys\ListDeploysCommand;
use Ackroyd\Cloud\Deploys\ListDeploysInput;
use Ackroyd\Cloud\Deploys\ShowDeployLogCommand;
use Ackroyd\Cloud\Deploys\ShowDeployLogInput;
use Ackroyd\Cloud\Deploys\ShowDeploys;
use Ackroyd\Core\ExitCode;
use Ackroyd\Tests\Folders;
use PHPUnit\Framework\TestCase;
use Turnout\Console\Outcome;
use Turnout\Console\Table;
use Turnout\Console\Tone;

/** cloud:deploys and cloud:deploys:log on the fake magento-cloud's made-up deploys. */
final class DeploysCommandsTest extends TestCase
{
    private const string LISTED = 'the latest first, times in UTC; cloud:deploys:log <id> shows one\'s log.';

    private string $home;

    protected function setUp(): void
    {
        $this->home = Folders::make('home');
    }

    protected function tearDown(): void
    {
        Folders::remove($this->home);
    }

    public function testTheLatestDeploysAreListedWithHowEachEndedAndHowLongItTook(): void
    {
        self::assertEquals(
            Outcome::table(Table::of([
                self::row('running1', '2026-12-15 10:30', '', 'push', 'in_progress', '12s', null),
                self::row('failed01', '2026-12-15 10:00', '2026-12-15 10:00', 'push', 'failure', '24s', null),
                self::row(
                    'variable1',
                    '2026-12-14 08:00',
                    '2026-12-14 08:01',
                    'variable.update',
                    'success',
                    '1s',
                    '34s',
                    'Made Up updated variable env:MADE_UP, "quoted" of environment Staging',
                ),
                self::row('pushed01', '2026-12-13 08:00', '2026-12-13 08:10', 'push', 'success', '8m 09s', '1m 50s'),
            ], ShowDeploys::COLUMNS))->with(Tone::Note, '4 deploys, ' . self::LISTED),
            $this->deploys(new ListDeploysInput()),
        );
    }

    public function testFailedOnesAndTheLimitAreAskedFor(): void
    {
        self::assertEquals(
            Outcome::table(Table::of([
                self::row('failed01', '2026-12-15 10:00', '2026-12-15 10:00', 'push', 'failure', '24s', null),
            ], ShowDeploys::COLUMNS))->with(Tone::Note, '1 failed deploy, ' . self::LISTED),
            $this->deploys(new ListDeploysInput(failed: true)),
        );
        self::assertEquals(
            Outcome::table(Table::of([
                self::row('running1', '2026-12-15 10:30', '', 'push', 'in_progress', '12s', null),
                self::row('failed01', '2026-12-15 10:00', '2026-12-15 10:00', 'push', 'failure', '24s', null),
            ], ShowDeploys::COLUMNS))->with(
                Tone::Note,
                '2 deploys, ' . self::LISTED,
                'Only the latest 2: --limit (at most 100) shows more.',
            ),
            $this->deploys(new ListDeploysInput(limit: 2)),
        );
        self::assertEquals(
            Outcome::table(Table::of([
                self::row('failed01', '2026-12-15 10:00', '2026-12-15 10:00', 'push', 'failure', '24s', null),
            ], ShowDeploys::COLUMNS))->with(
                Tone::Note,
                '1 failed deploy, ' . self::LISTED,
                'Only the latest 1: --limit (at most 100) shows more.',
            ),
            $this->deploys(new ListDeploysInput(limit: 1, failed: true)),
        );
    }

    public function testTenAreListedUnlessAskedOtherwise(): void
    {
        $many = $this->deploys(new ListDeploysInput(environment: 'many'));
        self::assertInstanceOf(Outcome::class, $many);
        $table = $many->table;
        self::assertInstanceOf(Table::class, $table);
        self::assertCount(10, $table->rows);
        self::assertSame(['1m 00s', '60m 00s'], [$table->rows[0][5], $table->rows[0][6]]);
        self::assertSame(
            ['10 deploys, ' . self::LISTED, 'Only the latest 10: --limit (at most 100) shows more.'],
            $many->messages[0]->lines,
        );
    }

    public function testTheMostThatCanBeListedDoesNotSayTheLimitShowsMore(): void
    {
        $most = $this->deploys(new ListDeploysInput(environment: 'many', limit: 100));
        self::assertInstanceOf(Outcome::class, $most);
        self::assertSame(['100 deploys, ' . self::LISTED, 'Only the latest 100.'], $most->messages[0]->lines);
    }

    public function testAnEnvironmentWithoutDeploysSaysSo(): void
    {
        self::assertEquals(
            Outcome::table(Table::of([], ShowDeploys::COLUMNS))->with(Tone::Note, 'No deploy found.'),
            $this->deploys(new ListDeploysInput(environment: 'nodeploys')),
        );
        self::assertEquals(
            Outcome::table(Table::of([], ShowDeploys::COLUMNS))->with(Tone::Note, 'No failed deploy found.'),
            $this->deploys(new ListDeploysInput(environment: 'nodeploys', failed: true)),
        );
    }

    public function testALimitOutsideItsRangeIsRefused(): void
    {
        self::assertEquals(
            Outcome::invalid(['limit' => 'from 1 to 100']),
            $this->deploys(new ListDeploysInput(limit: 0)),
        );
        self::assertEquals(
            Outcome::invalid(['limit' => 'from 1 to 100']),
            $this->deploys(new ListDeploysInput(limit: 101)),
        );
        $most = $this->deploys(new ListDeploysInput(limit: 100));
        self::assertInstanceOf(Outcome::class, $most);
        self::assertSame(0, $most->code);
    }

    public function testAFailedDeploysLogIsShownWithWhyAndItsCommits(): void
    {
        self::assertEquals(
            Outcome::text(
                "Building application 'mymagento'",
                '  Running composer audit',
                '  Found 1 security advisory',
                'E: Error building project: Step failed with status code 1.',
                '',
                'E: Error: Unable to build application, aborting.',
            )->with(
                Tone::Note,
                'Deploy failed01: push, failure (error), 2026-12-15 10:00 to 2026-12-15 10:00 UTC.',
                'Made Up pushed to Staging',
                'Commits 1111111 to 2222222.',
                'Its log, 6 lines.',
            ),
            $this->log(new ShowDeployLogInput('failed01')),
        );
        self::assertEquals(
            Outcome::text('', 'E: Error: Unable to build application, aborting.')->with(
                Tone::Note,
                'Deploy failed01: push, failure (error), 2026-12-15 10:00 to 2026-12-15 10:00 UTC.',
                'Made Up pushed to Staging',
                'Commits 1111111 to 2222222.',
                'The last 2 of its 6 log lines; --lines shows more.',
            ),
            $this->log(new ShowDeployLogInput('failed01', lines: 2)),
        );
    }

    public function testWithoutAnIdTheLatestDeployIsShownAsFarAsItHasCome(): void
    {
        self::assertEquals(
            Outcome::text("Building application 'mymagento'")->with(
                Tone::Note,
                'Deploy running1: push, in_progress, started 2026-12-15 10:30 UTC.',
                'Made Up pushed to Staging',
                'Commit 2222222.',
                'Its log, 1 line.',
            ),
            $this->log(new ShowDeployLogInput()),
        );
    }

    public function testTheLogsLastLinesAreShownAHundredUnlessAskedOtherwise(): void
    {
        $long = $this->log(new ShowDeployLogInput('long0001'));
        self::assertInstanceOf(Outcome::class, $long);
        self::assertSame(array_map(static fn (int $n): string => "line $n", range(51, 150)), $long->messages[0]->lines);
        self::assertSame('The last 100 of its 150 log lines; --lines shows more.', $long->messages[1]->lines[3]);
        self::assertEquals(
            Outcome::text('E: Error: Unable to build application, aborting.')->with(
                Tone::Note,
                'Deploy failed01: push, failure (error), 2026-12-15 10:00 to 2026-12-15 10:00 UTC.',
                'Made Up pushed to Staging',
                'Commits 1111111 to 2222222.',
                'The last 1 of its 6 log lines; --lines shows more.',
            ),
            $this->log(new ShowDeployLogInput('failed01', lines: 1)),
        );
        self::assertEquals(
            Outcome::text()->with(
                Tone::Note,
                'Deploy empty001: push, success, 2026-12-13 08:00 to 2026-12-13 08:10 UTC.',
                'Made Up pushed to Staging',
                'Commit 3333333.',
                'Its log is empty.',
            ),
            $this->log(new ShowDeployLogInput('empty001')),
        );
    }

    public function testADeployWithOneCommitOrNoneSaysWhatItHas(): void
    {
        self::assertEquals(
            Outcome::text("Building application 'mymagento'", 'Deploying applications')->with(
                Tone::Note,
                'Deploy pushed01: push, success, 2026-12-13 08:00 to 2026-12-13 08:10 UTC.',
                'Made Up pushed to Staging',
                'Commit 3333333.',
                'Its log, 2 lines.',
            ),
            $this->log(new ShowDeployLogInput('pushed01')),
        );
        self::assertEquals(
            Outcome::text('Redeploying environment staging')->with(
                Tone::Note,
                'Deploy variable1: variable.update, success, 2026-12-14 08:00 to 2026-12-14 08:01 UTC.',
                'Made Up updated variable env:MADE_UP of environment Staging',
                'Its log, 1 line.',
            ),
            $this->log(new ShowDeployLogInput('variable1')),
        );
    }

    public function testADeployThatIsNotThereIsNotFound(): void
    {
        self::assertEquals(
            Outcome::failure(
                'No activity nothere1 on the project.',
                'cloud:deploys lists the environment\'s latest deploys and their ids.',
            )->exitingWith(ExitCode::NOT_FOUND),
            $this->log(new ShowDeployLogInput('nothere1')),
        );
        self::assertEquals(
            Outcome::failure(
                'No deploy on the environment yet.',
                'cloud:deploys lists the environment\'s latest deploys and their ids.',
            )->exitingWith(ExitCode::NOT_FOUND),
            $this->log(new ShowDeployLogInput(environment: 'nodeploys')),
        );
    }

    public function testAnIdThatIsNoneAndNoLinesAreRefused(): void
    {
        self::assertEquals(
            Outcome::invalid([
                'id' => 'a deploy\'s id, as cloud:deploys lists it: letters and digits',
                'lines' => 'at least 1',
            ]),
            $this->log(new ShowDeployLogInput('../x', lines: 0)),
        );
    }

    public function testMagentoCloudFailingIsSaid(): void
    {
        foreach (
            [
                Run::command(ListDeploysCommand::class, new ListDeploysInput('missing'), $this->home),
                Run::command(ShowDeployLogCommand::class, new ShowDeployLogInput(project: 'broken'), $this->home),
                Run::command(ShowDeployLogCommand::class, new ShowDeployLogInput('failed01', 'broken'), $this->home),
                $this->log(new ShowDeployLogInput('nolog01')),
                $this->log(new ShowDeployLogInput('noget01')),
            ] as $outcome
        ) {
            self::assertInstanceOf(Outcome::class, $outcome);
            self::assertSame(ExitCode::CLOUD_FAILED, $outcome->code);
        }
    }

    /** @return array<string, string|null> */
    private static function row(
        string $id,
        string $started,
        string $finished,
        string $type,
        string $result,
        ?string $build,
        ?string $deploy,
        string $description = 'Made Up pushed to Staging',
    ): array {
        return [
            'id' => $id,
            'started' => $started,
            'finished' => $finished,
            'type' => $type,
            'result' => $result,
            'build' => $build,
            'deploy' => $deploy,
            'description' => $description,
        ];
    }

    private function deploys(ListDeploysInput $input): mixed
    {
        return Run::command(
            ListDeploysCommand::class,
            new ListDeploysInput(
                $input->project ?? 'abc',
                $input->environment ?? 'staging',
                $input->limit,
                $input->failed,
            ),
            $this->home,
        );
    }

    private function log(ShowDeployLogInput $input): mixed
    {
        return Run::command(
            ShowDeployLogCommand::class,
            new ShowDeployLogInput(
                $input->id,
                $input->project ?? 'abc',
                $input->environment ?? 'staging',
                $input->lines,
            ),
            $this->home,
        );
    }
}
