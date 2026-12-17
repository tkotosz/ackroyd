<?php

declare(strict_types=1);

namespace Ackroyd\AppBuilder\Logs;

use Ackroyd\Core\AdobeIo\RuntimeApi;
use Ackroyd\Core\Error\AdobeCallFailed;
use Tkotosz\NoThrow\NoThrow;

/**
 * `--action` as the Runtime API filters by it: an action's full path (`package/action`). Found
 * among the namespace's actions by its path or name (the case ignored), else by a part of one
 * that only one action holds.
 */
final readonly class FindAction
{
    #[NoThrow]
    public function __construct(private RuntimeApi $api)
    {
    }

    public function __invoke(ActivationsTarget $target): ActivationsTarget|NoSuchAction|AdobeCallFailed
    {
        $asked = $target->asked->input->action;
        if ($asked === null || trim($asked) === '') {
            return $target;
        }
        $asked = trim($asked);
        $actions = $this->api->actions($target->namespace);
        if ($actions instanceof AdobeCallFailed) {
            return $actions;
        }
        $exact = [];
        $holding = [];
        foreach ($actions as $path) {
            $name = substr($path, (int) strrpos("/$path", '/'));
            if (strcasecmp($path, $asked) === 0 || strcasecmp($name, $asked) === 0) {
                $exact[] = $path;
            } elseif (str_contains(strtolower($path), strtolower($asked))) {
                $holding[] = $path;
            }
        }
        $matched = $exact !== [] ? $exact : $holding;
        if (count($matched) === 1) {
            return new ActivationsTarget($target->asked, $target->namespace, $matched[0]);
        }

        return $matched === []
            ? new NoSuchAction($asked, $target->namespace->label(), $actions)
            : new NoSuchAction($asked, $target->namespace->label(), $matched, true);
    }
}
