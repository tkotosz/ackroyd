<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Logs;

use Tkotosz\NoThrow\NoThrow;

/**
 * The script each node runs for `cloud:logs` (a POSIX shell and awk: Pro nodes have gawk,
 * integration ones mawk, so no extension of either). It finds the log's file (and, with a time to
 * start from, the rotated files modified since), reads them oldest first, groups the lines into
 * entries (a line without a time of its own belongs to the entry above it), keeps the entries
 * that match, and prints the last ones. Only those travel.
 *
 * What it prints, one record a line: `\032` when the node's awk can't compile `--grep`;
 * `\034<path>` when the file is not there; `\035<n>` the number of entries that matched; then
 * each entry, its first line `\036<time>\t<line>` (the time as `YYYY-MM-DDTHH:MM:SS`, with the
 * fraction of a second when the log has one, empty when it has no time), its other lines as they
 * are.
 *
 * It reads only a log: `<name>` (var/log/<name>.log), `platform/<name>`, a file under `var/log/`
 * or `/var/log/` (CheckLogOptions lets nothing else through; anything else ends it here too).
 * Every value the command line gives is a single-quoted shell assignment; the awk program reads
 * them from its environment, so none is parsed as awk.
 */
final readonly class LogScript
{
    public const string BAD_GREP = "\032";
    public const string MISSING = "\034";
    public const string MATCHED = "\035";
    public const string ENTRY = "\036";

    /** @param string $root the platform's log folder, `/var/log` (the tests name their own) */
    #[NoThrow]
    public function __construct(private string $root = '/var/log')
    {
    }

    #[NoThrow]
    public function for(LogRequest $request): string
    {
        $values = [
            'LOG' => $request->log,
            'SINCE' => $request->since ?? '',
            'LEVEL' => $request->level ?? '',
            'GREP' => $request->grep ?? '',
            'KEEP' => (string) $request->lines,
        ];
        $assignments = '';
        foreach ($values as $name => $value) {
            $assignments .= "$name=" . self::quoted($value) . "\n";
        }

        return $assignments . "ROOT=\"$this->root\"\n" . self::SCRIPT . self::AWK . "'\n";
    }

    /** A value as one word for a POSIX shell: single-quoted, a quote in it closed and escaped. */
    #[NoThrow]
    private static function quoted(string $value): string
    {
        return "'" . str_replace("'", "'\\''", $value) . "'";
    }

    private const string SCRIPT = <<<'SH'
        if [ -n "$GREP" ] && ! printf 'x\n' | ACK_GREP="$GREP" awk \
            'BEGIN { g = tolower(ENVIRON["ACK_GREP"]) } $0 ~ g { n++ }' >/dev/null 2>&1; then
            printf '\032\n'; exit 0
        fi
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
        {
            if [ -n "$SINCE" ]; then
                find "$(dirname "$file")" -maxdepth 1 -name "$(basename "$file").[0-9]*" \
                    -newermt "$SINCE" -printf '%T@ %p\n' | sort -n | cut -d' ' -f2-
            fi
            printf '%s\n' "$file"
        } | while IFS= read -r f; do
            case "$f" in *.gz) zcat -- "$f" ;; *) cat -- "$f" ;; esac
        done | ACK_SINCE="$SINCE" ACK_LEVEL="$LEVEL" ACK_GREP="$GREP" ACK_KEEP="$KEEP" awk '

        SH;

    private const string AWK = <<<'AWK'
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
            return ""
        }
        function level(line,   s, parts, n) {
            if (!match(line, /\] [A-Za-z0-9_.-]*[A-Z]+:/)) return ""
            s = substr(line, RSTART + 2, RLENGTH - 3)
            n = split(s, parts, ".")
            return parts[n]
        }
        function flush(   keep, l) {
            if (lines == 0) return
            keep = 1
            if (SINCE != "" && (time == "" || time < SINCE)) keep = 0
            if (keep && LEVEL != "") { l = level(first); keep = (l in RANK) && RANK[l] >= RANK[LEVEL] }
            if (keep && GREP != "") keep = (tolower(text) ~ GREP)
            if (keep) { matched++; kept[matched % LAST] = "\036" time "\t" text }
            lines = 0
        }
        BEGIN {
            SINCE = ENVIRON["ACK_SINCE"]; LEVEL = toupper(ENVIRON["ACK_LEVEL"])
            GREP = tolower(ENVIRON["ACK_GREP"]); LAST = ENVIRON["ACK_KEEP"] + 0
            n = split("DEBUG INFO NOTICE WARNING ERROR CRITICAL ALERT EMERGENCY", names, " ")
            for (i = 1; i <= n; i++) RANK[names[i]] = i
            matched = 0; lines = 0
        }
        {
            t = stamp($0)
            if (t != "" || lines == 0) { flush(); time = t; first = $0; text = $0; lines = 1 }
            else { text = text "\n" $0; lines++ }
        }
        END {
            flush()
            printf "\035%d\n", matched
            for (i = (matched > LAST ? matched - LAST + 1 : 1); i <= matched; i++) print kept[i % LAST]
        }
        AWK;
}
