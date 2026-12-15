<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Fastly\Vcl;

use Ackroyd\Core\Target;
use Tkotosz\NoThrow\NoThrow;

/**
 * The options checked before anything is asked: `--diff` is `<from>..<to>` and goes alone (it
 * names its versions, and is no VCL); `--sub` picks from the VCL, so not with `--snippets`.
 */
final readonly class CheckOptions
{
    #[NoThrow]
    public function __invoke(ShowVclInput $input): VclRequest|BadVclOptions
    {
        $target = new Target($input->project, $input->environment);
        if ($input->diff !== null) {
            $versions = explode('..', $input->diff);
            $from = filter_var($versions[0], FILTER_VALIDATE_INT);
            $to = filter_var($versions[1] ?? '', FILTER_VALIDATE_INT);
            if (count($versions) !== 2 || $from === false || $to === false) {
                return new BadVclOptions(['diff' => 'two versions: <from>..<to>, e.g. 225..230 or --diff=-2..-1']);
            }
            $others = array_filter([
                'fastly-version' => $input->fastlyVersion !== null,
                'sub' => $input->sub !== null,
                'snippets' => $input->snippets !== null,
            ]);
            if ($others !== []) {
                return new BadVclOptions(array_map(static fn (): string => 'not with --diff', $others));
            }

            return new VclRequest($input, $target, $from, $to);
        }
        if ($input->sub !== null && $input->snippets !== null) {
            return new BadVclOptions(['sub' => 'not with --snippets: a subroutine is part of the generated VCL']);
        }

        return new VclRequest($input, $target);
    }
}
