<?php

declare(strict_types=1);

namespace Ackroyd\AppBuilder\Logs;

use Ackroyd\Core\AdobeIo\RuntimeApi;
use Ackroyd\Core\Error\AdobeCallFailed;
use Tkotosz\NoThrow\NoThrow;

/**
 * The latest activations (of the action, in the time asked), page by page as the Runtime API
 * gives them (50 at a time, newest first): `--limit` of them, and one more page's worth to tell
 * whether there are more. The API can't filter the failed ones: with `--errors` only the latest
 * SCAN_MOST activations are looked through for them.
 */
final readonly class FindActivations
{
    public const int SCAN_MOST = 1000;

    #[NoThrow]
    public function __construct(private RuntimeApi $api)
    {
    }

    public function __invoke(ActivationsTarget $target): ActivationsFound|AdobeCallFailed
    {
        $asked = $target->asked;
        $limit = $asked->input->limit;
        $matching = [];
        $scanned = 0;
        do {
            $page = $this->api->activations(
                $target->namespace,
                $target->action,
                $asked->sinceMs,
                $asked->untilMs,
                $scanned,
            );
            if ($page instanceof AdobeCallFailed) {
                return $page;
            }
            foreach ($page as $activation) {
                if (!$asked->input->errors || $activation->failed()) {
                    $matching[] = $activation;
                }
            }
            $scanned += count($page);
            $full = count($page) === RuntimeApi::PAGE;
            $enough = count($matching) > $limit;
        } while ($full && !$enough && $scanned < self::SCAN_MOST);

        return new ActivationsFound(
            $target,
            array_slice($matching, 0, $limit),
            $enough,
            $scanned,
            // neither the last page nor enough of them: stopped looking
            $full && !$enough,
        );
    }
}
