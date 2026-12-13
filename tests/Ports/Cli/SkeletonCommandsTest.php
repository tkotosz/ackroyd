<?php

declare(strict_types=1);

namespace Ackroyd\Tests\Ports\Cli;

use Ackroyd\AppBuilder\Logs\ShowActivationsCommand;
use Ackroyd\AppBuilder\Logs\ShowActivationsInput;
use Ackroyd\Cloud\Db\Query\FindReadOnlyUser;
use Ackroyd\Cloud\Db\Query\LimitedQuery;
use Ackroyd\Cloud\Db\Query\Query;
use Ackroyd\Cloud\Db\Query\QueryInput;
use Ackroyd\Cloud\Db\Query\RunReadOnly;
use Ackroyd\Cloud\Fastly\AclAdd\AddAclEntryCommand;
use Ackroyd\Cloud\Fastly\AclAdd\AddAclEntryInput;
use Ackroyd\Cloud\Fastly\AclList\ListAclCommand;
use Ackroyd\Cloud\Fastly\AclList\ListAclInput;
use Ackroyd\Cloud\Fastly\AclRemove\RemoveAclEntryCommand;
use Ackroyd\Cloud\Fastly\AclRemove\RemoveAclEntryInput;
use Ackroyd\Cloud\Fastly\Purge\PurgeFastlyCommand;
use Ackroyd\Cloud\Fastly\Purge\PurgeFastlyInput;
use Ackroyd\Cloud\Fastly\Vcl\ShowVclCommand;
use Ackroyd\Cloud\Fastly\Vcl\ShowVclInput;
use Ackroyd\Cloud\Logs\ShowLogsCommand;
use Ackroyd\Cloud\Logs\ShowLogsInput;
use Ackroyd\Cloud\Logs\ShowReportCommand;
use Ackroyd\Cloud\Logs\ShowReportInput;
use Ackroyd\Cloud\RabbitMq\OpenRabbitMqCommand;
use Ackroyd\Cloud\RabbitMq\OpenRabbitMqInput;
use Ackroyd\Core\NotPortedYet;
use Ackroyd\Core\Sql\Statement;
use Ackroyd\Core\Sql\Statements;
use Ackroyd\Mesh\Logs\ShowMeshLogsCommand;
use Ackroyd\Mesh\Logs\ShowMeshLogsInput;
use Ackroyd\Tests\Folders;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use ReflectionNamedType;
use ReflectionUnionType;

use function Safe\glob;

/**
 * The skeleton's commands run, and stop at their first step with "not ported yet"; and every step
 * not ported says so with its own name, whatever command it is in.
 */
final class SkeletonCommandsTest extends TestCase
{
    /** @return iterable<string, array{class-string, object, string}> */
    public static function skeletons(): iterable
    {
        yield 'cloud:rabbitmq:open' => [
            OpenRabbitMqCommand::class,
            new OpenRabbitMqInput('abc', 'main', true),
            'FindRabbitMq',
        ];
        yield 'cloud:fastly:vcl' => [ShowVclCommand::class, new ShowVclInput(diff: '12..14'), 'ReadFastlyCredentials'];
        yield 'cloud:fastly:purge' => [
            PurgeFastlyCommand::class,
            new PurgeFastlyInput(all: true, production: true),
            'ReadFastlyCredentials',
        ];
        yield 'cloud:fastly:acl:list' => [
            ListAclCommand::class,
            new ListAclInput('allowlist'),
            'ReadFastlyCredentials',
        ];
        yield 'cloud:fastly:acl:add' => [
            AddAclEntryCommand::class,
            new AddAclEntryInput('allowlist', '192.0.2.1'),
            'ReadFastlyCredentials',
        ];
        yield 'cloud:fastly:acl:remove' => [
            RemoveAclEntryCommand::class,
            new RemoveAclEntryInput('allowlist', '192.0.2.1'),
            'ReadFastlyCredentials',
        ];
        yield 'cloud:logs' => [ShowLogsCommand::class, new ShowLogsInput('exception', follow: true), 'FindLogFiles'];
        yield 'cloud:logs:report' => [ShowReportCommand::class, new ShowReportInput('1234567890'), 'FindReportNode'];
        yield 'mesh:logs' => [ShowMeshLogsCommand::class, new ShowMeshLogsInput(ray: 'abc'), 'UseAioLogin'];
        yield 'appbuilder:logs' => [
            ShowActivationsCommand::class,
            new ShowActivationsInput(errors: true),
            'UseAioLogin',
        ];
    }

    /** @param class-string $command */
    #[DataProvider('skeletons')]
    public function testASkeletonCommandStopsAtItsFirstStep(string $command, object $input, string $step): void
    {
        $home = Folders::make('home');

        self::assertEquals(NotPortedOutcome::of($step), Run::command($command, $input, $home));
        Folders::remove($home);
    }

    /** @param class-string $command */
    #[DataProvider('skeletons')]
    public function testEveryStepNotPortedSaysItsName(string $command, object $input, string $step): void
    {
        $folder = dirname((string) new ReflectionClass($command)->getFileName());
        $namespace = new ReflectionClass($command)->getNamespaceName();
        $steps = 0;
        foreach (glob("$folder/*.php") as $file) {
            $class = $namespace . '\\' . basename($file, '.php');
            if (!class_exists($class) || !self::givesNotPortedYet($class)) {
                continue;
            }
            $instance = new $class();
            self::assertIsCallable($instance);
            $parameter = new ReflectionClass($class)->getMethod('__invoke')->getParameters()[0]->getType();
            if ($parameter instanceof ReflectionNamedType && !is_a($input, $parameter->getName())) {
                continue; // a step of another command in the same folder
            }
            self::assertEquals(new NotPortedYet($class), $instance($input));
            ++$steps;
        }
        self::assertGreaterThanOrEqual(2, $steps);
    }

    public function testTheDatabaseStepsAreNotPortedYet(): void
    {
        $statement = new Statements()->one('SELECT 1');
        self::assertInstanceOf(Statement::class, $statement);
        $query = new LimitedQuery(new Query(new QueryInput('SELECT 1'), $statement, 1, 1), 'SELECT 1');

        self::assertEquals(new NotPortedYet(FindReadOnlyUser::class), new FindReadOnlyUser()($query));
        self::assertEquals(new NotPortedYet(RunReadOnly::class), new RunReadOnly()($query));
        self::assertSame('RunReadOnly', new NotPortedYet(RunReadOnly::class)->stepName());
    }

    /** @param class-string $class */
    private static function givesNotPortedYet(string $class): bool
    {
        $reflection = new ReflectionClass($class);
        if (!$reflection->hasMethod('__invoke')) {
            return false;
        }
        $type = $reflection->getMethod('__invoke')->getReturnType();
        $types = $type instanceof ReflectionUnionType ? $type->getTypes() : [$type];

        return in_array(
            NotPortedYet::class,
            array_map(static fn ($t): string => $t instanceof ReflectionNamedType ? $t->getName() : '', $types),
            true,
        );
    }
}
