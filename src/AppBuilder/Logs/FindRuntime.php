<?php

declare(strict_types=1);

namespace Ackroyd\AppBuilder\Logs;

use Ackroyd\Core\AdobeIo\RuntimeAccess;
use Ackroyd\Core\AdobeIo\RuntimeNamespace;
use Ackroyd\Core\Error\AdobeCallFailed;
use Ackroyd\Core\Error\AdobeNotFound;
use Ackroyd\Core\Error\AdobeNotNamed;
use Ackroyd\Core\Error\AioFailed;
use Ackroyd\Core\Error\NoRuntime;
use Ackroyd\Core\Error\NotLoggedIn;
use Ackroyd\Core\Error\ToolMissing;
use Tkotosz\NoThrow\NoThrow;

/** `aio`'s login, the workspace asked for, and its Runtime namespace and login (in memory only). */
final readonly class FindRuntime
{
    #[NoThrow]
    public function __construct(private RuntimeAccess $access)
    {
    }

    public function __invoke(
        ActivationsAsked $asked,
    ): ActivationsTarget|NotLoggedIn|AioFailed|ToolMissing|AdobeNotFound|AdobeNotNamed|AdobeCallFailed|NoRuntime {
        $input = $asked->input;
        $namespace = $this->access->namespace($input->org, $input->project, $input->workspace);

        return $namespace instanceof RuntimeNamespace ? new ActivationsTarget($asked, $namespace) : $namespace;
    }
}
