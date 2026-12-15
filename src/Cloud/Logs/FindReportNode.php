<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Logs;

use Ackroyd\Core\Error\CloudCallFailed;
use Ackroyd\Core\Error\ToolMissing;
use Ackroyd\Core\MagentoCloud;
use Ackroyd\Core\Target;
use Tkotosz\NoThrow\NoThrow;

/**
 * The node holding Magento's `var/report/<first two characters>/<id>` (or `var/report/<id>`, as
 * older versions keep it), asked one node after another until one has it: on Pro every node
 * holds the same reports, so the first usually does.
 */
final readonly class FindReportNode
{
    public const string FOUND = "\034";

    #[NoThrow]
    public function __construct(private MagentoCloud $magentoCloud)
    {
    }

    public function __invoke(ShowReportInput $input): FoundReport|NoSuchReport|BadLogOptions|CloudCallFailed|ToolMissing
    {
        if ($input->id === '' || !ctype_alnum($input->id)) {
            return new BadLogOptions(['id' => 'the report\'s id: letters and digits, as the error page gives it']);
        }
        $nodes = $this->magentoCloud->instances(new Target($input->project, $input->environment));
        if (!is_array($nodes)) {
            return $nodes;
        }
        $script = sprintf(
            'ID=%s; for f in "$HOME/var/report/$(printf %%s "$ID" | cut -c1-2)/$ID" "$HOME/var/report/$ID"; do'
            . ' if [ -f "$f" ]; then printf \'\034%%s\n\' "$f"; cat -- "$f"; exit 0; fi; done',
            $input->id,
        );
        foreach ($nodes as $node) {
            $printed = $this->magentoCloud->runOn($node, $script);
            if (!is_string($printed)) {
                return $printed;
            }
            if (str_starts_with($printed, self::FOUND)) {
                $found = explode("\n", substr($printed, 1), 2);

                return new FoundReport($input->id, $node->instance ?? '1', $found[0], $found[1] ?? '');
            }
        }

        return new NoSuchReport($input->id, count($nodes));
    }
}
