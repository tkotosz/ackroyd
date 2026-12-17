<?php

declare(strict_types=1);

namespace Ackroyd\Tests\Unit\Core\AdobeIo;

use Ackroyd\Core\AdobeIo\Activation;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** An activation as the Runtime API lists it: its action's path from its `path` annotation. */
final class ActivationTest extends TestCase
{
    /** @return iterable<string, array{mixed, Activation|null}> */
    public static function listed(): iterable
    {
        yield 'none' => ['an activation', null];
        yield 'no id' => [['name' => 'get-menus'], null];
        yield 'only an id' => [['activationId' => 'a1'], new Activation('a1', '', 0, null, 0)];
        yield 'its path from its annotation' => [
            [
                'activationId' => 'a1', 'name' => 'get-menus', 'start' => 1797400000000, 'duration' => 120,
                'statusCode' => 2, 'annotations' => [
                    'kind',
                    ['key' => 'path-like', 'value' => 'made-up-ns/other/get-menus'],
                    ['key' => 'path', 'value' => 'made-up-ns/menu/get-menus'],
                ],
            ],
            new Activation('a1', 'menu/get-menus', 1797400000000, 120, 2),
        ];
        yield 'its name, without a path' => [
            ['activationId' => 'a1', 'name' => 'hello', 'annotations' => [['key' => 'path', 'value' => 'hello']]],
            new Activation('a1', 'hello', 0, null, 0),
        ];
    }

    #[DataProvider('listed')]
    public function testAListedActivationIsRead(mixed $listed, ?Activation $activation): void
    {
        self::assertEquals($activation, Activation::from($listed));
    }

    public function testItsStatus(): void
    {
        $activation = static fn (int $status): Activation => new Activation('a1', 'x', 1797400000999, 5, $status);

        self::assertSame(['ok', 'application error', 'developer error', 'internal error', 'status 7'], array_map(
            static fn (int $status): string => $activation($status)->status(),
            [0, 1, 2, 3, 7],
        ));
        self::assertFalse($activation(0)->failed());
        self::assertTrue($activation(3)->failed());
        self::assertSame('2026-12-16 05:46:40', $activation(0)->time());
    }
}
