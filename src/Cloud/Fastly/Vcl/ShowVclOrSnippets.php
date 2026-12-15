<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Fastly\Vcl;

use Ackroyd\Core\Error\FastlyFailed;
use Ackroyd\Core\Fastly\FastlyApi;
use Safe\Exceptions\SafeExceptionInterface;
use Tkotosz\NoThrow\NoThrow;
use Turnout\Console\Outcome;
use Turnout\Console\Table;
use Turnout\Console\Tone;

use function Safe\file_put_contents;
use function Safe\mkdir;
use function Safe\preg_match;
use function Safe\preg_replace;

/**
 * What was asked, from Fastly's API: the generated VCL (or one subroutine of it) printed; or each
 * snippet written to its own file in the folder asked for (a dynamic one's content read on its
 * own); or Fastly's diff between two versions printed. What it prints is the output; what it was
 * goes to the error output.
 */
final readonly class ShowVclOrSnippets
{
    #[NoThrow]
    public function __construct(private FastlyApi $api)
    {
    }

    public function __invoke(VclVersion $version): Outcome|FastlyFailed|NotInVcl|SnippetsNotWritten
    {
        $request = $version->service->request;
        if ($version->diffFrom !== null && $version->diffTo !== null) {
            return $this->diff($version->service, $version->diffFrom, $version->diffTo);
        }
        if ($request->input->snippets !== null) {
            return $this->snippets($version, $request->input->snippets);
        }

        return $this->vcl($version, $request->input->sub);
    }

    private function vcl(VclVersion $version, ?string $sub): Outcome|FastlyFailed|NotInVcl
    {
        $answer = $this->api->get($version->service->credentials, "/version/$version->number/generated_vcl");
        if ($answer instanceof FastlyFailed) {
            return $answer;
        }
        $vcl = is_string($answer['content'] ?? null) ? $answer['content'] : '';
        $which = "Version $version->number" . ($version->active ? ' (active)' : '');
        if ($sub === null) {
            return self::lines($vcl)->with(Tone::Note, "$which: its generated VCL.");
        }
        if (preg_match('/^sub ' . preg_quote($sub, '/') . '\s*\{.*?^\}/ms', $vcl, $found) !== 1) {
            return new NotInVcl("$which's generated VCL has no subroutine $sub.");
        }

        return self::lines($found[0] ?? '')->with(Tone::Note, "$which: $sub, from its generated VCL.");
    }

    private function diff(FastlyService $service, int $from, int $to): Outcome|FastlyFailed
    {
        $answer = $this->api->get($service->credentials, "/diff/from/$from/to/$to?format=text");
        if ($answer instanceof FastlyFailed) {
            return $answer;
        }
        $diff = is_string($answer['diff'] ?? null) ? $answer['diff'] : '';
        $shown = sprintf(
            'Fastly\'s diff from version %s to %s.',
            is_int($answer['from'] ?? null) ? $answer['from'] : $from,
            is_int($answer['to'] ?? null) ? $answer['to'] : $to,
        );

        return self::lines($diff)->with(
            Tone::Note,
            $shown,
            'When nothing changed, Fastly gives the whole configuration.',
        );
    }

    private function snippets(VclVersion $version, string $folder): Outcome|FastlyFailed|SnippetsNotWritten
    {
        $credentials = $version->service->credentials;
        $listed = $this->api->get($credentials, "/version/$version->number/snippet");
        if ($listed instanceof FastlyFailed) {
            return $listed;
        }
        try {
            if (!is_dir($folder)) {
                // @: PHP's warning would be printed too; the failure says it
                @mkdir($folder, 0o755, true);
            }
        } catch (SafeExceptionInterface $failed) {
            return new SnippetsNotWritten($folder, $failed->getMessage());
        }
        $rows = [];
        foreach ($listed as $snippet) {
            if (!is_array($snippet) || !is_string($snippet['name'] ?? null)) {
                continue;
            }
            $dynamic = in_array($snippet['dynamic'] ?? '0', ['1', 1, true], true);
            $content = $snippet['content'] ?? null;
            if ($dynamic && is_string($snippet['id'] ?? null)) {
                $read = $this->api->get($credentials, "/snippet/{$snippet['id']}");
                if ($read instanceof FastlyFailed) {
                    return $read;
                }
                $content = $read['content'] ?? null;
            }
            $file = self::fileFor($folder, $snippet['name'], array_column($rows, 'file'));
            try {
                // @: PHP's warning would be printed too; the failure says it
                @file_put_contents($file, is_string($content) ? $content : '');
            } catch (SafeExceptionInterface $failed) {
                return new SnippetsNotWritten($folder, $failed->getMessage());
            }
            $rows[] = [
                'name' => $snippet['name'],
                'type' => is_string($snippet['type'] ?? null) ? $snippet['type'] : null,
                'priority' => is_scalar($snippet['priority'] ?? null) ? (string) $snippet['priority'] : null,
                'dynamic' => $dynamic,
                'file' => $file,
            ];
        }

        return Outcome::table(Table::of($rows, ['name', 'type', 'priority', 'dynamic', 'file']))->with(
            Tone::Note,
            sprintf(
                'Version %d%s: %d snippets written to %s.',
                $version->number,
                $version->active ? ' (active)' : '',
                count($rows),
                $folder,
            ),
        );
    }

    /** @param list<mixed> $taken the files written so far */
    private static function fileFor(string $folder, string $name, array $taken): string
    {
        $base = rtrim($folder, '/') . '/' . preg_replace('/[^A-Za-z0-9._-]+/', '_', $name);
        $file = "$base.vcl";
        for ($n = 2; in_array($file, $taken, true); ++$n) {
            $file = "$base-$n.vcl";
        }

        return $file;
    }

    #[NoThrow]
    private static function lines(string $text): Outcome
    {
        // one line per line, as Fastly gave them: only the newline ending the last one is dropped
        return Outcome::text(...explode("\n", str_ends_with($text, "\n") ? substr($text, 0, -1) : $text));
    }
}
