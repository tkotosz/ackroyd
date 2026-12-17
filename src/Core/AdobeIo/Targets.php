<?php

declare(strict_types=1);

namespace Ackroyd\Core\AdobeIo;

use Ackroyd\Core\Error\AdobeCallFailed;
use Ackroyd\Core\Error\AdobeNotFound;
use Ackroyd\Core\Error\AdobeNotNamed;
use Ackroyd\Core\Error\AioFailed;
use Ackroyd\Core\Error\ToolMissing;
use Tkotosz\NoThrow\NoThrow;

/**
 * The organization, project and workspace a command works on, found through the Console API by
 * what was asked: an id, a name or a title (the case ignored), else a part of one name or title
 * that only one of them holds (`menu`). What is not asked is `aio`'s selection, read only: the
 * organization from `ACKROYD_ADOBE_ORG` first, the project only within the selected organization,
 * the workspace only within the selected project.
 */
final readonly class Targets
{
    public const string ORG_SETTING = 'ACKROYD_ADOBE_ORG';

    #[NoThrow]
    public function __construct(private Aio $aio, private ConsoleApi $console, private ?string $org = null)
    {
    }

    /**
     * @param string|null $org asked with an option (else the setting, else `aio`'s selection)
     * @param string|null $project asked with an option or a command's setting (else `aio`'s selection)
     * @param string|null $workspace asked with an option (else `aio`'s selection)
     * @param string|null $projectSetting the variable naming the project, said when none is named
     */
    public function workspace(
        AdobeLogin $login,
        ?string $org,
        ?string $project,
        ?string $workspace,
        ?string $projectSetting = null,
    ): AdobeWorkspace|AdobeNotFound|AdobeNotNamed|AdobeCallFailed|AioFailed|ToolMissing {
        $org = self::given($org) ?? self::given($this->org);
        $project = self::given($project);
        $workspace = self::given($workspace);
        $selection = new Selection();
        if ($org === null || $project === null || $workspace === null) {
            $selection = $this->aio->selection();
            if (!$selection instanceof Selection) {
                return $selection;
            }
        }

        $orgs = $this->console->organizations($login);
        if ($orgs instanceof AdobeCallFailed) {
            return $orgs;
        }
        $asked = $org ?? $selection->org;
        if ($asked === null) {
            return new AdobeNotNamed('organization', '--org', self::ORG_SETTING, self::labels($orgs));
        }
        $foundOrg = self::choose('organization', $asked, $orgs);
        if (!$foundOrg instanceof ConsoleItem) {
            return $foundOrg;
        }

        $projects = $this->console->projects($login, $foundOrg);
        if ($projects instanceof AdobeCallFailed) {
            return $projects;
        }
        $asked = $project ?? ($selection->org === $foundOrg->id ? $selection->project : null);
        if ($asked === null) {
            return new AdobeNotNamed('project', '--project', $projectSetting, self::labels($projects));
        }
        $foundProject = self::choose('project', $asked, $projects, "organization {$foundOrg->label()}");
        if (!$foundProject instanceof ConsoleItem) {
            return $foundProject;
        }

        $workspaces = $this->console->workspaces($login, $foundOrg, $foundProject);
        if ($workspaces instanceof AdobeCallFailed) {
            return $workspaces;
        }
        $asked = $workspace ?? ($selection->project === $foundProject->id ? $selection->workspace : null);
        if ($asked === null) {
            return new AdobeNotNamed('workspace', '--workspace (-w)', null, self::labels($workspaces));
        }
        $foundWorkspace = self::choose('workspace', $asked, $workspaces, "project {$foundProject->label()}");

        return $foundWorkspace instanceof ConsoleItem
            ? new AdobeWorkspace($foundOrg, $foundProject, $foundWorkspace)
            : $foundWorkspace;
    }

    /** @param list<ConsoleItem> $items */
    #[NoThrow]
    private static function choose(
        string $kind,
        string $asked,
        array $items,
        string $where = '',
    ): ConsoleItem|AdobeNotFound {
        $exact = [];
        $holding = [];
        foreach ($items as $item) {
            if ($item->is($asked)) {
                $exact[] = $item;
            } elseif ($item->holds($asked)) {
                $holding[] = $item;
            }
        }
        $matched = $exact !== [] ? $exact : $holding;
        if (count($matched) === 1) {
            return $matched[0];
        }

        return $matched === []
            ? new AdobeNotFound($kind, $asked, self::labels($items), false, $where)
            : new AdobeNotFound($kind, $asked, self::labels($matched), true, $where);
    }

    /**
     * @param list<ConsoleItem> $items
     * @return list<string>
     */
    #[NoThrow]
    private static function labels(array $items): array
    {
        $labels = [];
        foreach ($items as $item) {
            $labels[] = $item->label();
        }
        natcasesort($labels);

        return array_values($labels);
    }

    #[NoThrow]
    private static function given(?string $value): ?string
    {
        return $value === null || trim($value) === '' ? null : trim($value);
    }
}
