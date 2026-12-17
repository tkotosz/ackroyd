<?php

declare(strict_types=1);

namespace Ackroyd\Core;

use Ackroyd\Core\Error\CloudProblem;
use Tkotosz\NoThrow\NoThrow;

/**
 * What `magento-cloud` wrote on its error output when it failed, read for what to tell: why (a
 * `CloudProblem`), and its message without what suits only its own command line: its usage, its
 * "for more information" line, the exception's class, and the commands it advises (`magento-cloud
 * set-remote`, which would link the folder's Git repository to the project, and the like). Error
 * output that is no message of its own (an SSH failure, a remote command's) keeps its last lines.
 */
final readonly class CloudErrorOutput
{
    private const int LAST_LINES = 5;
    private const int MESSAGE_LINES = 12;

    /** @var array<string, CloudProblem> what it says, and what it means */
    private const array PROBLEMS = [
        '[LoginRequiredException]' => CloudProblem::NotLoggedIn,
        'Authentication is required' => CloudProblem::NotLoggedIn,
        'SSO session has expired' => CloudProblem::NotLoggedIn,
        '[RootNotFoundException]' => CloudProblem::NoProject,
        'Could not determine the current project' => CloudProblem::NoProject,
        'Specified project not found' => CloudProblem::ProjectNotFound,
        'No environment specified' => CloudProblem::NoEnvironment,
        'Could not determine the current environment' => CloudProblem::NoEnvironment,
        'Specified environment not found' => CloudProblem::EnvironmentNotFound,
    ];

    #[NoThrow]
    public static function problem(string $output): CloudProblem
    {
        foreach (self::PROBLEMS as $said => $problem) {
            if (str_contains($output, $said)) {
                return $problem;
            }
        }

        return CloudProblem::Other;
    }

    #[NoThrow]
    public static function message(string $output): string
    {
        $lines = array_values(array_filter(
            array_map(trim(...), explode("\n", str_replace("\r", '', $output))),
            static fn (string $line): bool => $line !== '',
        ));
        $exception = null;
        foreach ($lines as $at => $line) {
            if (self::exceptionClass($line)) {
                $exception = $at;
                break;
            }
        }
        if ($exception === null) {
            return implode("\n", array_slice($lines, -self::LAST_LINES));
        }
        $message = [];
        foreach (array_slice($lines, $exception + 1) as $line) {
            if (str_starts_with($line, 'Usage: ')) {
                break;
            }
            if (!self::advice($line)) {
                $message[] = $line;
            }
        }

        return implode("\n", array_slice($message, 0, self::MESSAGE_LINES));
    }

    /** `[RootNotFoundException]`, `[Symfony\Component\Console\Exception\RuntimeException]` */
    #[NoThrow]
    private static function exceptionClass(string $line): bool
    {
        return strlen($line) > 2 && $line[0] === '[' && str_ends_with($line, ']') && !str_contains($line, ' ');
    }

    /** A command it advises, or the line leading to one (`To set the project …, run:`). */
    #[NoThrow]
    private static function advice(string $line): bool
    {
        $lower = strtolower($line);

        return str_starts_with($line, 'magento-cloud ')
            || str_starts_with($line, 'For more information')
            || str_ends_with($lower, ' run:')
            || str_ends_with($lower, ' running:');
    }
}
