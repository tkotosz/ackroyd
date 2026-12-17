<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Fastly\AclList;

use Ackroyd\Core\Fastly\AclEntry;
use Tkotosz\NoThrow\NoThrow;
use Turnout\Console\Outcome;
use Turnout\Console\Table;
use Turnout\Console\Tone;

/**
 * As a table: the named ACL's entries; without one, every ACL with how many entries it has and
 * when the latest changed; with `--ip`, the entries holding the address and whether their ACL
 * matches it (`client.ip ~ <acl>`: an entry holds it, and no negated one, as negations win).
 */
final readonly class ShowAclEntries
{
    public const array ENTRY_COLUMNS = ['ip', 'negated', 'comment', 'created', 'updated'];
    public const array ACL_COLUMNS = ['acl', 'entries', 'updated'];
    public const array HOLDING_COLUMNS = ['acl', 'matches', 'ip', 'negated', 'comment', 'created', 'updated'];

    public function __invoke(AclEntries $read): Outcome
    {
        $input = $read->found->service->request->input;
        $on = "version {$read->found->version} (active)";
        if ($input->ip !== null) {
            return self::holding($read, $input->ip, $on);
        }
        if ($input->acl !== null) {
            $rows = array_map(self::row(...), $read->entries[$input->acl] ?? []);

            return Outcome::table(Table::of($rows, self::ENTRY_COLUMNS))
                ->with(Tone::Note, "ACL $input->acl on $on: " . self::entries(count($rows)) . '.');
        }
        $rows = [];
        foreach ($read->entries as $name => $entries) {
            $updated = array_filter(
                array_map(static fn (AclEntry $entry): ?string => $entry->updated, $entries),
                static fn (?string $at): bool => $at !== null,
            );
            $rows[] = [
                'acl' => $name,
                'entries' => count($entries),
                'updated' => $updated === [] ? null : max($updated),
            ];
        }

        return Outcome::table(Table::of($rows, self::ACL_COLUMNS))->with(
            Tone::Note,
            ucfirst($on) . ': ' . self::acls(count($rows)) . ', '
            . self::entries(array_sum(array_column($rows, 'entries'))) . '.',
        );
    }

    private static function holding(AclEntries $read, string $address, string $on): Outcome
    {
        $rows = [];
        $matching = [];
        $excluded = [];
        foreach ($read->entries as $name => $entries) {
            $holding = array_values(
                array_filter($entries, static fn (AclEntry $entry): bool => $entry->holds($address)),
            );
            if ($holding === []) {
                continue;
            }
            $negated = array_filter($holding, static fn (AclEntry $entry): bool => $entry->negated);
            $matches = $negated === [];
            if ($matches) {
                $matching[] = $name;
            } else {
                $excluded[] = $name;
            }
            foreach ($holding as $entry) {
                $rows[] = ['acl' => $name, 'matches' => $matches, ...self::row($entry)];
            }
        }
        $said = [];
        if ($matching !== []) {
            $said[] = 'matched by ' . implode(', ', $matching);
        }
        if ($excluded !== []) {
            $said[] = 'left out of ' . implode(', ', $excluded) . ' by a negated entry (negations win)';
        }
        if ($said === []) {
            $acl = $read->found->service->request->input->acl;
            $said[] = 'in no entry of ' . ($acl === null ? 'the ' . self::acls(count($read->entries)) : "ACL $acl");
        }

        return Outcome::table(Table::of($rows, self::HOLDING_COLUMNS))
            ->with(Tone::Note, "$address on $on: " . implode('; ', $said) . '.');
    }

    /** @return array{ip: string, negated: bool, comment: string, created: ?string, updated: ?string} */
    #[NoThrow]
    private static function row(AclEntry $entry): array
    {
        return [
            'ip' => $entry->range(),
            'negated' => $entry->negated,
            'comment' => $entry->comment,
            'created' => $entry->created,
            'updated' => $entry->updated,
        ];
    }

    #[NoThrow]
    private static function entries(int $count): string
    {
        return $count === 1 ? '1 entry' : "$count entries";
    }

    #[NoThrow]
    private static function acls(int $count): string
    {
        return $count === 1 ? '1 ACL' : "$count ACLs";
    }
}
