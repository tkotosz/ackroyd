<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Fastly\AclAdd;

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
 * The entry added to the active version's ACL, live at once (an ACL's entries need no new
 * version); nothing added when the ACL already holds exactly that address or range. A warning
 * when the VCL doesn't check the ACL: the entry then changes nothing.
 */
final readonly class AddEntry
{
    public const array COLUMNS = ['ip', 'negated', 'comment', 'created'];

    #[NoThrow]
    public function __construct(private FastlyAcls $acls)
    {
    }

    public function __invoke(EntryService $service): Outcome|FastlyFailed|NoSuchAcl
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
        $range = $asked->range->range();
        foreach ($entries as $entry) {
            if ($asked->range->is($entry)) {
                return Outcome::table(self::table($entry))->with(
                    Tone::Note,
                    "ACL $acl->name on version $active->version (active) already holds $range"
                    . ($entry->negated ? ', negated (left out)' : '') . ': nothing was added.',
                );
            }
        }
        $added = $this->acls->add($credentials, $acl, $asked->range, trim($asked->input->comment));
        if ($added instanceof FastlyFailed) {
            return $added;
        }
        $outcome = Outcome::table(self::table($added))->with(
            Tone::Note,
            "Added $range to ACL $acl->name on version $active->version (active): live at once, no new version.",
            "Remove it with: cloud:fastly:acl:remove $acl->name $range",
        );
        $checked = $this->acls->checked($credentials, $active->version, $acl);

        return $checked === false
            ? $outcome->with(
                Tone::Warning,
                "The VCL of version $active->version never checks ACL $acl->name (… ~ $acl->name): the entry changes "
                . 'nothing until it does.',
            )
            : $outcome;
    }

    private static function table(AclEntry $entry): Table
    {
        return Table::of([[
            'ip' => $entry->range(),
            'negated' => $entry->negated,
            'comment' => $entry->comment,
            'created' => $entry->created,
        ]], self::COLUMNS);
    }
}
