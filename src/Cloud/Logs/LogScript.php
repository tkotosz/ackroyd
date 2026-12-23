<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Logs;

use Tkotosz\NoThrow\NoThrow;

/**
 * The scripts each node runs for `cloud:logs` (a POSIX shell and awk: Pro nodes have gawk,
 * integration ones mawk, so no extension of either). Both find a log's file and group its lines
 * into entries (a line without a time of its own belongs to the entry above it, unless it begins
 * with a level, `NOTICE: …`, as PHP-FPM writes some: that is an entry of its own, at the time of
 * the one above), keeping the entries that match; only those travel.
 *
 * - `read`: for each log, the file (and, with a time to start from, the rotated files modified
 *   since) read oldest first, and the last entries that match printed; with `--count`, how many
 *   matched a day (an hour, a minute) instead.
 * - `follow`: the new lines of one log's file (`tail -F`, through rotations), each entry printed
 *   once the next begins or a tick comes. A tick (`\037`, every few seconds) is printed too, so the
 *   script notices a closed connection and ends, its `tail` with it.
 *
 * What they print, one record a line: `\032` when the node's awk can't compile `--grep` (and
 * nothing else); `\031<log>` before each log's records (`read`); `\034<path>` when the file is not
 * there; `\035<n>` the number of entries that matched (`read`); each entry, its first line
 * `\036<time>\t<line>` (the time as `YYYY-MM-DDTHH:MM:SS`, with the fraction of a second when the
 * log has one, empty when it has no time), its other lines as they are; `\030<period>\t<n>` how
 * many matched in that period (`--count`: `YYYY-MM-DD`, `YYYY-MM-DDTHH` or `YYYY-MM-DDTHH:MM`,
 * empty for entries without a time); `\037` a tick (`follow`).
 *
 * It reads only a log: `<name>` (var/log/<name>.log), `platform/<name>`, a file under `var/log/`
 * or `/var/log/` (CheckLogOptions lets nothing else through; anything else ends it here too).
 * Without a log, `read` reads every Magento log the node has: each `.log` file under `var/log`
 * (not a link, a name CheckLogOptions would take), named as `cloud:logs` takes it.
 * Every value the command line gives is a single-quoted shell assignment; the awk program reads
 * them from its environment, so none is parsed as awk.
 */
final readonly class LogScript
{
    public const string PERIOD = "\030";
    public const string LOG = "\031";
    public const string BAD_GREP = "\032";
    public const string MISSING = "\034";
    public const string MATCHED = "\035";
    public const string ENTRY = "\036";
    public const string TICK = "\037";

    /**
     * @param string $root the platform's log folder, `/var/log` (the tests name their own)
     * @param string $tick seconds between a follow's ticks
     */
    #[NoThrow]
    public function __construct(private string $root = '/var/log', private string $tick = '2')
    {
    }

    #[NoThrow]
    public function read(LogRequest $request): string
    {
        $logs = $request->logs === []
            ? self::EVERY
            : implode(' ', array_map(self::quoted(...), $request->logs));

        return $this->values($request) . "set -- $logs\n" . self::GREP_CHECK
            . "for LOG in \"\$@\"; do\nprintf '\\031%s\\n' \"\$LOG\"\n(\n"
            . self::FILE . self::READ . self::FUNCTIONS . ($request->count ? self::COUNT_AWK : self::READ_AWK)
            . "'\n) || exit \$?\ndone\n";
    }

    #[NoThrow]
    public function follow(LogRequest $request, string $log): string
    {
        return $this->values($request) . 'LOG=' . self::quoted($log) . "\nTICK=" . self::quoted($this->tick) . "\n"
            . self::GREP_CHECK . self::FILE . self::FOLLOW . self::FUNCTIONS . self::FOLLOW_AWK . "'\n";
    }

    /**
     * The node's logs, for `cloud:logs:list`: every `.log` file (and its rotated ones) under
     * Magento's `var/log`, and in the platform's log folder, one a line:
     * `<m|p>\t<bytes>\t<modified, epoch seconds>\t<path in that folder>`.
     */
    #[NoThrow]
    public function list(): string
    {
        return "ROOT=\"$this->root\"\n" . self::LIST;
    }

    private const string LIST = <<<'SH'
        dir="$ROOT/platform/$(basename "$HOME")"
        [ -d "$dir" ] || dir="$ROOT"
        find "$HOME/var/log" -type f -name '*.log*' -printf 'm\t%s\t%T@\t%P\n' 2>/dev/null
        find "$dir" -maxdepth 1 -type f -name '*.log*' -printf 'p\t%s\t%T@\t%P\n' 2>/dev/null
        exit 0

        SH;

    /**
     * Every Magento log the node has, as `set --` takes them: the names hold no space and no
     * pattern character (the `grep` sees to it), so they are split into words as they are.
     */
    private const string EVERY = <<<'SH'
        $(find "$HOME/var/log" -type f -name '*.log' -printf '%P\n' 2>/dev/null \
            | grep -E '^([A-Za-z0-9_-][A-Za-z0-9._-]*/)*[A-Za-z0-9_-][A-Za-z0-9._-]*[.]log$' \
            | grep -v -F '..' | LC_ALL=C sort \
            | sed -e 's#[.]log$##' -e '/\//s#^\(.*\)$#var/log/\1.log#')
        SH;

    #[NoThrow]
    private function values(LogRequest $request): string
    {
        $values = [
            'SINCE' => $request->since ?? '',
            'UNTIL' => $request->until ?? '',
            'LEVEL' => $request->level ?? '',
            'GREP' => $request->grep ?? '',
            'KEEP' => (string) $request->lines,
            'PER' => match ($request->per) {
                'hour' => '13',
                'minute' => '16',
                default => '10',
            },
        ];
        $assignments = '';
        foreach ($values as $name => $value) {
            $assignments .= "$name=" . self::quoted($value) . "\n";
        }

        return $assignments . "ROOT=\"$this->root\"\n";
    }

    /** A value as one word for a POSIX shell: single-quoted, a quote in it closed and escaped. */
    #[NoThrow]
    private static function quoted(string $value): string
    {
        return "'" . str_replace("'", "'\\''", $value) . "'";
    }

    private const string GREP_CHECK = <<<'SH'
        if [ -n "$GREP" ] && ! printf 'x\n' | ACK_GREP="$GREP" awk \
            'BEGIN { g = tolower(ENVIRON["ACK_GREP"]) } $0 ~ g { n++ }' >/dev/null 2>&1; then
            printf '\032\n'; exit 0
        fi

        SH;

    private const string FILE = <<<'SH'
        case "$LOG" in
            platform/*)
                dir="$ROOT/platform/$(basename "$HOME")"
                [ -d "$dir" ] || dir="$ROOT"
                name="${LOG#platform/}"
                file="$dir/${name%.log}.log" ;;
            /var/log/*) file="$ROOT/${LOG#/var/log/}" ;;
            var/log/*) file="$HOME/$LOG" ;;
            */*) exit 2 ;;
            *) file="$HOME/var/log/${LOG%.log}.log" ;;
        esac
        if [ ! -e "$file" ]; then printf '\034%s\n' "$file"; exit 0; fi

        SH;

    private const string READ = <<<'SH'
        {
            if [ -n "$SINCE" ]; then
                find "$(dirname "$file")" -maxdepth 1 -name "$(basename "$file").[0-9]*" \
                    -newermt "$SINCE" -printf '%T@ %p\n' | sort -n | cut -d' ' -f2-
            fi
            printf '%s\n' "$file"
        } | while IFS= read -r f; do
            case "$f" in *.gz) zcat -- "$f" ;; *) cat -- "$f" ;; esac
        done | ACK_SINCE="$SINCE" ACK_UNTIL="$UNTIL" ACK_LEVEL="$LEVEL" ACK_GREP="$GREP" ACK_KEEP="$KEEP" \
            ACK_PER="$PER" awk '

        SH;

    // mawk reads a pipe a buffer at a time unless asked not to; gawk knows no -W interactive
    private const string FOLLOW = <<<'SH'
        case "$(awk -W version 2>&1)" in *mawk*) set -- -W interactive ;; *) set -- ;; esac
        {
            trap '' PIPE
            tail -n 0 -F -- "$file" 2>/dev/null &
            following=$!
            while printf '\037\n'; do sleep "$TICK"; done
            kill "$following" 2>/dev/null
        } | ACK_LEVEL="$LEVEL" ACK_GREP="$GREP" awk "$@" '

        SH;

    private const string FUNCTIONS = <<<'AWK'
        function fraction(line, at,   rest) {
            rest = substr(line, at)
            if (rest !~ /^\.[0-9]/) return ""
            match(rest, /^\.[0-9]+/)
            return substr(rest, 1, RLENGTH)
        }
        function stamp(line,   m, month) {
            if (line ~ /^\[[0-9][0-9][0-9][0-9]-[0-9][0-9]-[0-9][0-9][T ][0-9][0-9]:[0-9][0-9]:[0-9][0-9]/)
                return substr(line, 2, 10) "T" substr(line, 13, 8) fraction(line, 21)
            if (line ~ /^[0-9][0-9][0-9][0-9]-[0-9][0-9]-[0-9][0-9][T ][0-9][0-9]:[0-9][0-9]:[0-9][0-9]/)
                return substr(line, 1, 10) "T" substr(line, 12, 8) fraction(line, 20)
            if (line ~ /^[0-9][0-9][0-9][0-9]\/[0-9][0-9]\/[0-9][0-9] [0-9][0-9]:[0-9][0-9]:[0-9][0-9]/)
                return substr(line, 1, 4) "-" substr(line, 6, 2) "-" substr(line, 9, 2) "T" substr(line, 12, 8)
            if (match(line, /\[[0-9][0-9]\/[A-Z][a-z][a-z]\/[0-9][0-9][0-9][0-9]:[0-9][0-9]:[0-9][0-9]:[0-9][0-9]/)) {
                m = substr(line, RSTART + 1, 20)
                month = (index("JanFebMarAprMayJunJulAugSepOctNovDec", substr(m, 4, 3)) + 2) / 3
                return substr(m, 8, 4) "-" sprintf("%02d", month) "-" substr(m, 1, 2) "T" substr(m, 13, 8)
            }
            if (line ~ /^\[[0-9][0-9]-[A-Z][a-z][a-z]-[0-9][0-9][0-9][0-9] [0-9][0-9]:[0-9][0-9]:[0-9][0-9]\]/) {
                month = (index("JanFebMarAprMayJunJulAugSepOctNovDec", substr(line, 5, 3)) + 2) / 3
                return substr(line, 9, 4) "-" sprintf("%02d", month) "-" substr(line, 2, 2) "T" substr(line, 14, 8)
            }
            return ""
        }
        function level(line,   s, parts, n) {
            if (line ~ /^[A-Z]+: /) return substr(line, 1, index(line, ":") - 1)
            if (!match(line, /\] [A-Za-z0-9_.-]*[A-Z]+:/)) return ""
            s = substr(line, RSTART + 2, RLENGTH - 3)
            n = split(s, parts, ".")
            return parts[n]
        }
        function matches(   l) {
            if (SINCE != "" && (time == "" || time < SINCE)) return 0
            if (UNTIL != "" && (time == "" || substr(time, 1, 19) > UNTIL)) return 0
            if (LEVEL != "") { l = level(first); if (!(l in RANK) || RANK[l] < RANK[LEVEL]) return 0 }
            if (GREP != "" && tolower(text) !~ GREP) return 0
            return 1
        }
        function take(line,   t, own) {
            t = stamp(line)
            own = t != "" || lines == 0
            if (t == "" && line ~ /^[A-Z]+: / && (level(line) in RANK)) { t = time; own = 1 }
            if (own) { done(); time = t; first = line; text = line; lines = 1 }
            else { text = text "\n" line; lines++ }
        }
        BEGIN {
            SINCE = ENVIRON["ACK_SINCE"]; UNTIL = ENVIRON["ACK_UNTIL"]; LEVEL = toupper(ENVIRON["ACK_LEVEL"])
            GREP = tolower(ENVIRON["ACK_GREP"]); LAST = ENVIRON["ACK_KEEP"] + 0; PER = ENVIRON["ACK_PER"] + 0
            n = split("DEBUG INFO NOTICE WARNING ERROR CRITICAL ALERT EMERGENCY", names, " ")
            for (i = 1; i <= n; i++) RANK[names[i]] = i
            matched = 0; lines = 0
        }

        AWK;

    private const string READ_AWK = <<<'AWK'
        function done() {
            if (lines > 0 && matches()) { matched++; kept[matched % LAST] = "\036" time "\t" text }
            lines = 0
        }
        { take($0) }
        END {
            done()
            printf "\035%d\n", matched
            for (i = (matched > LAST ? matched - LAST + 1 : 1); i <= matched; i++) print kept[i % LAST]
        }
        AWK;

    private const string FOLLOW_AWK = <<<'AWK'
        function done() {
            if (lines > 0 && matches()) { print "\036" time "\t" text; fflush() }
            lines = 0
        }
        $0 == "\037" { done(); print "\037"; fflush(); next }
        { take($0) }
        AWK;

    private const string COUNT_AWK = <<<'AWK'
        function done() {
            if (lines > 0 && matches()) { matched++; per[substr(time, 1, PER)]++ }
            lines = 0
        }
        { take($0) }
        END {
            done()
            printf "\035%d\n", matched
            for (period in per) printf "\030%s\t%d\n", period, per[period]
        }
        AWK;
}
