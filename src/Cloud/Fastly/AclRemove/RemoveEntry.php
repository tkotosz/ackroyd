<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Fastly\AclRemove;

use Ackroyd\Core\Error\FastlyFailed;
use Ackroyd\Core\Error\NoSuchAcl;
use Ackroyd\Core\Fastly\AclEntry;
use Ackroyd\Core\Fastly\ActiveAcls;
use Ackroyd\Core\Fastly\FastlyAcls;
use Tkotosz\NoThrow\NoThrow;
use Turnout\Console\Outcome;
use Turnout\Console\Table;
use Turnout\Console\Tone;

/**
 * The entries of exactly that address or range removed from the active version's ACL (usually
 * one), live at once; an entry of a range around the address, or inside the range, stays.
 */
final readonly class RemoveEntry
{
    public const array COLUMNS = ['ip', 'negated', 'comment', 'created'];

    #[NoThrow]
    public function __construct(private FastlyAcls $acls)
    {
    }

    public function __invoke(EntryService $service): Outcome|FastlyFailed|NoSuchAcl|NoSuchEntry
    {
        $asked = $service->asked;
        $credentials = $service->credentials;
        $active = $this->acls->active($credentials, $asked->input->acl);
        if (!$active instanceof ActiveAcls) {
            return $active;
        }
        $acl = $active->acls[0];
        $entries = $this->acls->entries($credentials, $acl);
        if ($entries instanceof FastlyFailed) {
            return $entries;
        }
        $matching = [];
        foreach ($entries as $entry) {
            if ($asked->range->is($entry)) {
                $matching[] = $entry;
            }
        }
        if ($matching === []) {
            return new NoSuchEntry($asked->range->range(), $acl->name, $active->version);
        }
        foreach ($matching as $entry) {
            $removed = $this->acls->remove($credentials, $acl, $entry);
            if ($removed instanceof FastlyFailed) {
                return $removed;
            }
        }

        return Outcome::table(Table::of(array_map(self::row(...), $matching), self::COLUMNS))->with(
            Tone::Note,
            "Removed {$asked->range->range()} from ACL $acl->name on version $active->version (active): live at "
            . 'once, no new version.',
        );
    }

    /** @return array{ip: string, negated: bool, comment: string, created: ?string} */
    #[NoThrow]
    private static function row(AclEntry $entry): array
    {
        return [
            'ip' => $entry->range(),
            'negated' => $entry->negated,
            'comment' => $entry->comment,
            'created' => $entry->created,
        ];
    }
}
