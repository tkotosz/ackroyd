<?php

declare(strict_types=1);

namespace Ackroyd\Tests\Architecture;

use PHPat\Selector\Selector;
use PHPat\Test\Builder\Rule;
use PHPat\Test\PHPat;

/**
 * The shared code knows no command: `src/Core/` is what the commands build on, so it never uses
 * a command's folder or the answers they share (checked by PHPStan with phpat).
 */
final class Layers
{
    public function testTheCoreKnowsNoCommand(): Rule
    {
        return PHPat::rule()
            ->classes(Selector::inNamespace('Ackroyd\Core'))
            ->shouldNot()
            ->dependOn()
            ->classes(
                Selector::inNamespace('Ackroyd\Cloud'),
                Selector::inNamespace('Ackroyd\Mesh'),
                Selector::inNamespace('Ackroyd\AppBuilder'),
                Selector::inNamespace('Ackroyd\SelfUpdate'),
                Selector::inNamespace('Ackroyd\Answer'),
            )
            ->because('commands are ported one by one on top of the core; the core changes for all of them');
    }
}
