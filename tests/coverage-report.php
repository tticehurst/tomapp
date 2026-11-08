<?php

declare(strict_types=1);

/**
 * Prints a readable coverage summary from a Clover XML report.
 *
 * Usage:   php tests/coverage-report.php <coverage.xml> [min%]
 * Example: php tests/coverage-report.php storage/coverage.xml 80
 *
 * Exit code is 0 when total coverage meets the minimum, 1 otherwise.
 */
const DEFAULT_MINIMUM_PERCENT = 80.0;
const FALLBACK_TERMINAL_WIDTH = 120;
const MIN_MISSING_COLUMN_WIDTH = 30;
const PERCENT_COLUMN_WIDTH = 7;
const GAP = '  ';

// Colour thresholds: green only at 100%, red below 75%, yellow in between.
const GREEN_AT = 100.0;
const RED_BELOW = 75.0;

/* -------------------------------------------------------------------------
 | Data
 * ---------------------------------------------------------------------- */

final class FileCoverage
{
    /**
     * @param  int[]  $missingLines  Line numbers of statements that never ran.
     */
    public function __construct(
        public readonly string $name,
        public readonly int $covered,
        public readonly int $total,
        public readonly array $missingLines,
    ) {}

    public function percent(): float
    {
        return $this->covered / $this->total * 100;
    }

    public function isFullyCovered(): bool
    {
        return $this->covered === $this->total;
    }
}

/* -------------------------------------------------------------------------
 | Terminal helpers
 * ---------------------------------------------------------------------- */

/** Wrap text in an ANSI style, e.g. paint('1', 'bold') or paint('1;31', 'bold red'). */
function paint(string $ansiCode, string $text): string
{
    return "\e[{$ansiCode}m{$text}\e[0m";
}

function bold(string $text): string
{
    return paint('1', $text);
}

function dim(string $text): string
{
    return paint('2', $text);
}

function colourFor(float $percent): string
{
    return match (true) {
        $percent >= GREEN_AT => '32',  // green
        $percent < RED_BELOW => '31',  // red
        default => '33',               // yellow
    };
}

function terminalWidth(): int
{
    $width = (int) (getenv('COLUMNS') ?: @exec('tput cols 2>/dev/null'));

    return $width > 0 ? $width : FALLBACK_TERMINAL_WIDTH;
}

function padLeft(string $text, int $width): string
{
    return str_pad($text, $width, ' ', STR_PAD_LEFT);
}

/** Width of the longest string, but never narrower than $minimum. */
function widest(array $strings, int $minimum = 0): int
{
    return max($minimum, ...array_map('strlen', $strings));
}

/* -------------------------------------------------------------------------
 | Reading the report
 * ---------------------------------------------------------------------- */

/**
 * @return FileCoverage[] Files that contain at least one statement.
 */
function readCoverage(string $xmlPath, string $projectRoot): array
{
    $xml = @simplexml_load_file($xmlPath);

    if ($xml === false) {
        fwrite(STDERR, "Could not read coverage file: {$xmlPath}\n");
        exit(1);
    }

    $files = [];

    foreach ($xml->xpath('//file') as $fileNode) {
        $covered = 0;
        $total = 0;
        $missingLines = [];

        foreach ($fileNode->line as $line) {
            // Clover also lists methods and conditionals; only statements count here.
            if ((string) $line['type'] !== 'stmt') {
                continue;
            }

            $total++;

            if ((int) $line['count'] > 0) {
                $covered++;
            } else {
                $missingLines[] = (int) $line['num'];
            }
        }

        if ($total === 0) {
            continue;
        }

        $files[] = new FileCoverage(
            name: str_replace($projectRoot, '', (string) $fileNode['name']),
            covered: $covered,
            total: $total,
            missingLines: $missingLines,
        );
    }

    return $files;
}

/** Best coverage first, worst last; ties broken alphabetically. */
function sortBestToWorst(array $files): array
{
    usort($files, fn (FileCoverage $a, FileCoverage $b) => [$b->percent(), $a->name] <=> [$a->percent(), $b->name]);

    return $files;
}

/* -------------------------------------------------------------------------
 | Formatting missing lines
 * ---------------------------------------------------------------------- */

/** [3, 4, 5, 9] => ['3-5', '9'] */
function collapseToRanges(array $lineNumbers): array
{
    $ranges = [];
    $start = null;
    $previous = null;

    foreach ($lineNumbers as $number) {
        if ($start === null) {
            $start = $previous = $number;
        } elseif ($number === $previous + 1) {
            $previous = $number;
        } else {
            $ranges[] = formatRange($start, $previous);
            $start = $previous = $number;
        }
    }

    if ($start !== null) {
        $ranges[] = formatRange($start, $previous);
    }

    return $ranges;
}

function formatRange(int $start, int $end): string
{
    return $start === $end ? (string) $start : "{$start}-{$end}";
}

/**
 * Pack ranges into comma-separated lines no wider than $maxWidth.
 *
 * @param  string[]  $ranges
 * @return string[]
 */
function wrapRanges(array $ranges, int $maxWidth): array
{
    $lines = [];
    $current = '';

    foreach ($ranges as $range) {
        $candidate = $current === '' ? $range : "{$current}, {$range}";

        if ($current !== '' && strlen($candidate) > $maxWidth) {
            $lines[] = $current.',';
            $current = $range;
        } else {
            $current = $candidate;
        }
    }

    if ($current !== '') {
        $lines[] = $current;
    }

    return $lines;
}

/* -------------------------------------------------------------------------
 | Rendering
 * ---------------------------------------------------------------------- */

/** Column widths, worked out once so the table and the TOTAL row line up. */
final class Layout
{
    public function __construct(
        public readonly int $nameWidth,
        public readonly int $coveredWidth,
        public readonly int $totalWidth,
        public readonly int $linesWidth,
        public readonly int $leftColumnsWidth,
        public readonly int $missingWidth,
        public readonly int $ruleWidth,
    ) {}

    /** @param  FileCoverage[]  $files  The files that will be listed. */
    public static function for(array $files, int $terminalWidth): self
    {
        $nameWidth = widest(array_map(fn (FileCoverage $f) => $f->name, $files), strlen('File'));
        $coveredWidth = widest(array_map(fn (FileCoverage $f) => (string) $f->covered, $files), 1);
        $totalWidth = widest(array_map(fn (FileCoverage $f) => (string) $f->total, $files), 1);
        $linesWidth = max(strlen('Lines'), $coveredWidth + strlen(' / ') + $totalWidth);

        // Everything to the left of the "Missing lines" column.
        $leftColumnsWidth = PERCENT_COLUMN_WIDTH + strlen(GAP)
            + $nameWidth + strlen(GAP)
            + $linesWidth + strlen(GAP);

        $missingWidth = max(MIN_MISSING_COLUMN_WIDTH, $terminalWidth - $leftColumnsWidth);

        return new self(
            nameWidth: $nameWidth,
            coveredWidth: $coveredWidth,
            totalWidth: $totalWidth,
            linesWidth: $linesWidth,
            leftColumnsWidth: $leftColumnsWidth,
            missingWidth: $missingWidth,
            ruleWidth: min($terminalWidth, $leftColumnsWidth + $missingWidth),
        );
    }
}

function renderRule(Layout $layout): void
{
    echo dim(str_repeat('─', $layout->ruleWidth))."\n";
}

function renderHeader(Layout $layout): void
{
    echo bold(padLeft('Cover', PERCENT_COLUMN_WIDTH)).GAP
        .bold(str_pad('File', $layout->nameWidth)).GAP
        .bold(padLeft('Lines', $layout->linesWidth)).GAP
        .bold('Missing lines')."\n";
}

function renderFileRow(FileCoverage $file, Layout $layout): void
{
    $colour = colourFor($file->percent());

    $percent = paint($colour, padLeft(sprintf('%.2f%%', $file->percent()), PERCENT_COLUMN_WIDTH));
    $lines = padLeft(
        padLeft((string) $file->covered, $layout->coveredWidth).' / '.padLeft((string) $file->total, $layout->totalWidth),
        $layout->linesWidth,
    );

    // Long lists of missing lines wrap underneath their own column.
    $missing = wrapRanges(collapseToRanges($file->missingLines), $layout->missingWidth);
    $firstMissing = array_shift($missing);

    echo $percent.GAP
        .str_pad($file->name, $layout->nameWidth).GAP
        .dim($lines).GAP
        .($firstMissing !== null ? paint($colour, $firstMissing) : '')."\n";

    foreach ($missing as $continuation) {
        echo str_repeat(' ', $layout->leftColumnsWidth).paint($colour, $continuation)."\n";
    }
}

function renderTotalRow(int $covered, int $total, float $minimum, Layout $layout): bool
{
    $percent = $total > 0 ? $covered / $total * 100 : 0.0;
    $passed = $percent >= $minimum;

    $verdict = $passed
        ? paint('32', "PASS (minimum {$minimum}%)")
        : paint('1;31', "FAIL (minimum {$minimum}%)");

    echo paint('1;'.colourFor($percent), padLeft(sprintf('%.2f%%', $percent), PERCENT_COLUMN_WIDTH)).GAP
        .bold(str_pad('TOTAL', $layout->nameWidth)).GAP
        .dim(padLeft("{$covered} / {$total}", $layout->linesWidth)).GAP
        .$verdict."\n\n";

    return $passed;
}

/* -------------------------------------------------------------------------
 | Main
 * ---------------------------------------------------------------------- */

if (! isset($argv[1])) {
    fwrite(STDERR, "Usage: php tests/coverage-report.php <coverage.xml> [min%]\n");
    exit(1);
}

$xmlPath = $argv[1];
$minimumPercent = (float) ($argv[2] ?? DEFAULT_MINIMUM_PERCENT);

$files = sortBestToWorst(readCoverage($xmlPath, getcwd().'/'));

// Fully covered files are hidden; only files that still need work are listed.
$fullyCovered = array_filter($files, fn (FileCoverage $f) => $f->isFullyCovered());
$needWork = array_values(array_filter($files, fn (FileCoverage $f) => ! $f->isFullyCovered()));

$totalStatements = array_sum(array_map(fn (FileCoverage $f) => $f->total, $files));
$coveredStatements = array_sum(array_map(fn (FileCoverage $f) => $f->covered, $files));

$layout = Layout::for($needWork, terminalWidth());

echo "\n".bold('Code coverage')."\n\n";

renderHeader($layout);
renderRule($layout);

foreach ($needWork as $file) {
    renderFileRow($file, $layout);
}

if (count($fullyCovered) > 0) {
    $count = count($fullyCovered);
    echo paint('32', sprintf("\n✓ %d file%s at 100%% (hidden)", $count, $count === 1 ? '' : 's'))."\n";
}

if ($needWork === []) {
    echo paint('32', "\nEvery file is at 100%.")."\n";
}

renderRule($layout);

$passed = renderTotalRow($coveredStatements, $totalStatements, $minimumPercent, $layout);

exit($passed ? 0 : 1);
