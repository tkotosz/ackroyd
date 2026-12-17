<?php

declare(strict_types=1);

namespace Ackroyd\AppBuilder\Logs;

use Ackroyd\Core\AdobeIo\Activation;
use Ackroyd\Core\AdobeIo\RuntimeApi;
use Ackroyd\Core\Error\AdobeCallFailed;
use Generator;
use Tkotosz\NoThrow\NoThrow;
use Turnout\Pipeline\Effects;
use Turnout\Pipeline\Progress;

/**
 * What the Runtime API lists of an activation leaves out, asked one activation at a time: the
 * error a failed one gave, and (when log lines are printed) every one's log lines.
 */
final readonly class ReadActivations
{
    public const string PROGRESS = 'Reading the activations';

    #[NoThrow]
    public function __construct(private RuntimeApi $api)
    {
    }

    /** @return Generator<int, Progress, mixed, ActivationsRead|AdobeCallFailed> */
    #[Effects]
    public function __invoke(ActivationsFound $found): Generator
    {
        $namespace = $found->target->namespace;
        $logs = $found->target->asked->logs();
        $reading = $logs ? $found->activations : array_values(array_filter(
            $found->activations,
            static fn (Activation $activation): bool => $activation->failed(),
        ));
        $errors = [];
        $lines = [];
        foreach ($reading as $done => $activation) {
            yield new Progress($done, count($reading), self::PROGRESS);
            if ($activation->failed()) {
                $error = $this->api->error($namespace, $activation);
                if ($error instanceof AdobeCallFailed) {
                    return $error;
                }
                if ($error !== '') {
                    $errors[$activation->id] = $error;
                }
            }
            if ($logs) {
                $read = $this->api->logs($namespace, $activation);
                if ($read instanceof AdobeCallFailed) {
                    return $read;
                }
                $lines[$activation->id] = $read;
            }
        }
        if ($reading !== []) {
            yield new Progress(count($reading), count($reading), self::PROGRESS);
        }

        return new ActivationsRead($found, $errors, $lines);
    }
}
