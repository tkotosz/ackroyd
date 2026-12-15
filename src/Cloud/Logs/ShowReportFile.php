<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Logs;

use Safe\Exceptions\JsonException;
use Turnout\Console\Outcome;
use Turnout\Console\Tone;

use function Safe\json_decode;
use function Safe\json_encode;

/**
 * The report, printed: Magento keeps it as JSON (`0` the message, `1` the trace, then `url` and
 * the like; newer versions after a `<?php exit; ?>` line), shown as the message, the other fields,
 * and the trace a line a frame; anything else as it is. Where it was found goes to the error output.
 */
final readonly class ShowReportFile
{
    public function __invoke(FoundReport $report): Outcome
    {
        // newer versions put a line before the JSON so the file can't be run as PHP
        $content = str_starts_with($report->content, '<?php')
            ? explode("\n", $report->content, 2)[1] ?? ''
            : $report->content;
        try {
            $fields = json_decode($content, true);
        } catch (JsonException) {
            $fields = null;
        }
        if (!is_array($fields)) {
            $lines = explode("\n", rtrim($report->content, "\n"));
        } else {
            $lines = [];
            $trace = [];
            foreach ($fields as $key => $value) {
                try {
                    $text = is_scalar($value) ? (string) $value : json_encode($value);
                } catch (JsonException) {
                    $text = '';
                }
                match ((string) $key) {
                    '0' => array_unshift($lines, ...explode("\n", $text)),
                    '1' => $trace = explode("\n", $text),
                    default => $lines[] = "$key: $text",
                };
            }
            if ($trace !== []) {
                $lines = [...$lines, '', ...$trace];
            }
        }

        return Outcome::text(...$lines)
            ->with(Tone::Note, "Report $report->id, from node $report->node ($report->path).");
    }
}
