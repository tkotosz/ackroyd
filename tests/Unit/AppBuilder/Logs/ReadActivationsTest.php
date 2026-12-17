<?php

declare(strict_types=1);

namespace Ackroyd\Tests\Unit\AppBuilder\Logs;

use Ackroyd\AppBuilder\Logs\ActivationsAsked;
use Ackroyd\AppBuilder\Logs\ActivationsFound;
use Ackroyd\AppBuilder\Logs\ActivationsRead;
use Ackroyd\AppBuilder\Logs\ActivationsTarget;
use Ackroyd\AppBuilder\Logs\ReadActivations;
use Ackroyd\AppBuilder\Logs\ShowActivationsInput;
use Ackroyd\Core\AdobeIo\Activation;
use Ackroyd\Core\AdobeIo\AdobeApi;
use Ackroyd\Core\AdobeIo\AdobeWorkspace;
use Ackroyd\Core\AdobeIo\ConsoleItem;
use Ackroyd\Core\AdobeIo\RuntimeApi;
use Ackroyd\Core\AdobeIo\RuntimeNamespace;
use Ackroyd\Tests\FakeServer;
use PHPUnit\Framework\TestCase;
use Turnout\Pipeline\Progress;

/**
 * What the list leaves out, read one activation at a time from the fake Runtime API, the progress
 * drawn as it goes: the failed ones' errors for the table, every one's log lines when printed.
 */
final class ReadActivationsTest extends TestCase
{
    private FakeServer $adobe;

    protected function setUp(): void
    {
        $this->adobe = FakeServer::php('adobe/router.php');
    }

    protected function tearDown(): void
    {
        $this->adobe->stop();
    }

    public function testTheTableNeedsOnlyTheFailedOnesErrors(): void
    {
        [$progress, $read] = $this->read(false, [
            new Activation('ok-0', 'menu/get-menus', 1797400000000, 100, 0),
            new Activation('app-error', 'menu/menu-data', 1797399969999, 40, 1),
            new Activation('internal-error', 'cron/cleanup', 1797310000000, 0, 3),
        ]);

        self::assertEquals([
            new Progress(0, 2, ReadActivations::PROGRESS),
            new Progress(1, 2, ReadActivations::PROGRESS),
            new Progress(2, 2, ReadActivations::PROGRESS),
        ], $progress);
        self::assertSame(['app-error' => 'Menu not found'], $read->errors);
        self::assertSame([], $read->logs);
    }

    public function testNothingToReadDrawsNoProgress(): void
    {
        [$progress, $read] = $this->read(false, [new Activation('ok-0', 'menu/get-menus', 1797400000000, 100, 0)]);

        self::assertSame([], $progress);
        self::assertSame([], $read->errors);
    }

    public function testTheLogLinesOfEveryOne(): void
    {
        [$progress, $read] = $this->read(true, [
            new Activation('ok-0', 'menu/get-menus', 1797400000000, 100, 0),
            new Activation('developer-error', 'menu/menu-copy', 1797397000000, 60000, 2),
        ]);

        self::assertCount(3, $progress);
        self::assertSame(['ok-0', 'developer-error'], array_keys($read->logs));
        self::assertSame([], $read->logs['developer-error']);
        self::assertSame(
            ['developer-error' => '{"message":"menu/menu-copy exceeded its time limit of 60000 ms."}'],
            $read->errors,
        );
    }

    /**
     * @param list<Activation> $activations
     * @return array{list<Progress>, ActivationsRead}
     */
    private function read(bool $logs, array $activations): array
    {
        $item = static fn (string $id): ConsoleItem => new ConsoleItem($id, $id, $id, $id);
        $namespace = new RuntimeNamespace(
            new AdobeWorkspace($item('111111'), $item('1002'), $item('3001')),
            'made-up-dev',
            'made-up-user:made-up-key',
        );
        $asked = new ActivationsAsked(new ShowActivationsInput(logs: $logs), null, null, null);
        $api = new RuntimeApi(new AdobeApi(), "http://127.0.0.1:{$this->adobe->port}/runtime/api/v1");
        $steps = new ReadActivations($api)(
            new ActivationsFound(new ActivationsTarget($asked, $namespace), $activations, false, 3, false),
        );
        $progress = [];
        foreach ($steps as $step) {
            $progress[] = $step;
        }
        $read = $steps->getReturn();
        self::assertInstanceOf(ActivationsRead::class, $read);

        return [$progress, $read];
    }
}
