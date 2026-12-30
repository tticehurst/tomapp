<?php

declare(strict_types=1);

require_once \dirname(__DIR__) . "/vendor/autoload.php";

use Tests\Support\FileCoverage;
use Tests\Support\Layout;

/**
 * Prints a readable coverage summary from a Clover XML report.
 *
 * Usage:   php tests/coverage-report.php <coverage.xml> [min%] [options]
 * Example: php tests/coverage-report.php storage/coverage.xml 80 --junit=storage/junit.xml --strict
 *
 * Options:
 *   --junit=<junit.xml>        Also list tests that ran without a single assertion.
 *   --setup-assertions=<n>     Assertions every non-unit test gets from setUp() (default: SETUP_ASSERTIONS).
 *   --strict                   Exit 1 if any test ran without assertions (needs --junit).
 *   --history=<file>           Where the previous total is kept for the trend (default: storage/coverage-last.txt).
 *   --no-trend                 Don't show or save the trend.
 *
 * Generate both files in one run:
 *   vendor/bin/phpunit --coverage-clover storage/coverage.xml --log-junit storage/junit.xml
 *
 * Coverage only records which lines *ran*, not whether a test checked anything.
 * With --junit, tests that ran without making a single assertion are listed too.
 * If setUp() itself asserts (e.g. ->assertSuccessful() on an artisan call), every test
 * starts with that many assertions: they are subtracted automatically (see SETUP_ASSERTIONS).
 * Tests in the Tests\Unit namespace are exempt from that subtraction (see UNIT_TEST_NAMESPACE).
 *
 * Colour is switched off when NO_COLOR is set or output is not a terminal.
 * Set FORCE_COLOR to keep colour when piping (e.g. into `less -R`).
 *
 * Exit code is 0 when total coverage meets the minimum (and, with --strict, no
 * test lacks assertions), 1 otherwise.
 */
const DEFAULT_MINIMUM_PERCENT = 80.0;
const DEFAULT_HISTORY_FILE = "storage/coverage-last.txt";

// tomapp's tests/TestCase.php setUp() runs two ->assertSuccessful() artisan calls,
// so every test extending it starts with 2 assertions. Update this if setUp() changes.
// This does NOT apply to tests under Tests\Unit, which extend PHPUnit's own TestCase
// and get no free assertions (see UNIT_TEST_NAMESPACE). If a unit test ever extends
// Tests\TestCase, it will need to be moved out of tests/Unit or this exemption removed.
const SETUP_ASSERTIONS = 2;

// Tests in this namespace don't inherit the app TestCase's setUp(), so nothing is subtracted.
// Matched anywhere in the class name, with a leading backslash, so Pest's "P\Tests\Unit\..." works too.
const UNIT_TEST_NAMESPACE = "\\Tests\\Unit\\";

// Column sizes live in Layout, which needs them to work out the table width.
const PERCENT_COLUMN_WIDTH = Layout::PERCENT_COLUMN_WIDTH;
const ICON_WIDTH = Layout::ICON_WIDTH;
const BAR_WIDTH = Layout::BAR_WIDTH;
const GAP = Layout::GAP;

const FALLBACK_TERMINAL_WIDTH = 120;

// Text PHPUnit puts on a test that made no assertions.
const NO_ASSERTIONS_MESSAGE = "did not perform any assertions";

// 100% is green; at or above the minimum is yellow; below the minimum is red.
const GREEN_AT = 100.0;

// Changes smaller than this (in percentage points) are shown as "no change".
const TREND_EPSILON = 0.005;

/* -------------------------------------------------------------------------
 | Terminal helpers
 * ---------------------------------------------------------------------- */

function useColour(): bool
{
    static $enabled = null;

    return $enabled ??=
        (\getenv("NO_COLOR") ?: "") === "" && (\getenv("FORCE_COLOR") !== false || \stream_isatty(\STDOUT));
}

/** Wrap text in an ANSI style, e.g. paint('1', 'bold') or paint('1;31', 'bold red'). */
function paint(string $ansiCode, string $text): string
{
    return useColour() ? "\e[{$ansiCode}m{$text}\e[0m" : $text;
}

function bold(string $text): string
{
    return paint("1", $text);
}

function dim(string $text): string
{
    return paint("2", $text);
}

function colourFor(float $percent, float $minimum): string
{
    return match (true) {
        $percent >= GREEN_AT => "32", // green
        $percent >= $minimum => "33", // yellow: passes, but not complete
        default => "31" // red: below the minimum
    };
}

function statusIcon(float $percent, float $minimum): string
{
    return match (true) {
        $percent >= GREEN_AT => paint("32", "√"),
        $percent >= $minimum => paint("33", "!"),
        default => paint("31", "🗴")
    };
}

/** A small fixed-width bar. Only a truly complete value fills it completely. */
function bar(float $percent, float $minimum, int $width = BAR_WIDTH): string
{
    $filled = $percent >= GREEN_AT ? $width : \max(0, \min($width, (int) \floor(($percent / 100) * $width)));

    return paint(colourFor($percent, $minimum), \str_repeat("█", $filled)) . dim(\str_repeat("░", $width - $filled));
}

function terminalWidth(): int
{
    $width = (int) (\getenv("COLUMNS") ?: @\exec("tput cols 2>/dev/null"));

    return $width > 0 ? $width : FALLBACK_TERMINAL_WIDTH;
}

function padLeft(string $text, int $width): string
{
    return \str_pad($text, $width, " ", \STR_PAD_LEFT);
}

/* -------------------------------------------------------------------------
 | Reading the report
 * ---------------------------------------------------------------------- */

/**
 * @return FileCoverage[] Files that contain at least one statement.
 */
function readCoverage(string $xmlPath, string $projectRoot): array
{
    $xml = @\simplexml_load_file($xmlPath);

    if ($xml === false) {
        \fwrite(\STDERR, "Could not read coverage file: {$xmlPath}\n");
        exit(1);
    }

    $files = [];

    foreach ($xml->xpath("//file") as $fileNode) {
        $covered = 0;
        $total = 0;
        $missingLines = [];

        foreach ($fileNode->line as $line) {
            // Clover also lists methods and conditionals; only statements count here.
            if ((string) $line["type"] !== "stmt") {
                continue;
            }

            $total++;

            if ((int) $line["count"] > 0) {
                $covered++;
            } else {
                $missingLines[] = (int) $line["num"];
            }
        }

        if ($total === 0) {
            continue;
        }

        $path = (string) $fileNode["name"];

        $files[] = new FileCoverage(
            name: \str_starts_with($path, $projectRoot) ? \substr($path, \strlen($projectRoot)) : $path,
            covered: $covered,
            total: $total,
            missingLines: $missingLines
        );
    }

    return $files;
}

/**
 * True for tests that extend PHPUnit's own TestCase rather than the app's, so setUp() adds no assertions.
 */
function isUnitTest(string $class): bool
{
    return \str_contains("\\" . $class, UNIT_TEST_NAMESPACE);
}

/**
 * Tests that made zero assertions, from a PHPUnit/Pest JUnit log.
 *
 * PHPUnit marks these as "risky", and the JUnit log records a risky test as a
 * failure/error/warning child, so those children can't simply be treated as "did not pass".
 * Skipped tests, and tests that failed for any other reason, are ignored.
 *
 * @param  int  $setupAssertions  Assertions every feature test gets for free from setUp().
 *                                Not subtracted for tests in the Tests\Unit namespace.
 * @return string[] "Class::test name" labels, sorted.
 */
function readTestsWithoutAssertions(string $junitPath, int $setupAssertions = 0): array
{
    $xml = @\simplexml_load_file($junitPath);

    if ($xml === false) {
        \fwrite(\STDERR, "Could not read JUnit file: {$junitPath}\n");
        exit(1);
    }

    $labels = [];

    foreach ($xml->xpath("//testcase") as $test) {
        $class = (string) ($test["class"] ?? ($test["classname"] ?? ""));

        // Assertions made in setUp()/tearDown() don't count as the test checking anything,
        // but unit tests don't run the app's setUp(), so they get no such allowance.
        $freeAssertions = isUnitTest($class) ? 0 : $setupAssertions;

        if ((int) $test["assertions"] > $freeAssertions) {
            continue;
        }

        $ranForOtherReasons = false;

        foreach ($test->children() as $child) {
            $kind = $child->getName();

            if ($kind === "skipped") {
                $ranForOtherReasons = true;
            } elseif (
                \in_array($kind, ["failure", "error", "warning"], true) &&
                !\str_contains((string) $child, NO_ASSERTIONS_MESSAGE)
            ) {
                // A real failure, not just the "risky: no assertions" flag.
                $ranForOtherReasons = true;
            }
        }

        if (!$ranForOtherReasons) {
            $labels[] = $class . "::" . ((string) $test["name"]);
        }
    }

    \sort($labels);

    return \array_values(\array_unique($labels));
}

/**
 * Best coverage first, worst last; ties broken alphabetically.
 *
 * @param  FileCoverage[]  $files
 * @return FileCoverage[]
 */
function sortBestToWorst(array $files): array
{
    \usort($files, fn(FileCoverage $a, FileCoverage $b) => [$b->percent(), $a->name] <=> [$a->percent(), $b->name]);

    return $files;
}

/* -------------------------------------------------------------------------
 | Trend (compares the total with the previous run)
 * ---------------------------------------------------------------------- */

function readPreviousPercent(string $path): ?float
{
    if (!\is_file($path)) {
        return null;
    }

    $raw = \trim((string) @\file_get_contents($path));

    return \is_numeric($raw) ? (float) $raw : null;
}

function savePercent(string $path, float $percent): void
{
    $directory = \dirname($path);

    if (!\is_dir($directory)) {
        @\mkdir($directory, 0775, true);
    }

    // %F is locale-independent, so the file always uses a "." decimal point.
    @\file_put_contents($path, \sprintf("%.4F", $percent) . "\n");
}

function formatTrend(?float $previous, float $current): string
{
    if ($previous === null) {
        return dim("(first run: nothing to compare with)");
    }

    $delta = $current - $previous;

    if (\abs($delta) < TREND_EPSILON) {
        return dim(\sprintf("= no change (%.2f%%)", $previous));
    }

    $change = $delta > 0 ? paint("32", \sprintf("▲ %+.2f%%", $delta)) : paint("31", \sprintf("▼ %+.2f%%", $delta));

    return $change . dim(\sprintf(" since last run (%.2f%%)", $previous));
}

/* -------------------------------------------------------------------------
 | Formatting missing lines
 * ---------------------------------------------------------------------- */

/**
 * [3, 4, 5, 9] => ['3-5', '9']
 *
 * @param  list<int>  $lineNumbers
 * @return list<string>
 */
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
    $current = "";

    foreach ($ranges as $range) {
        $candidate = $current === "" ? $range : "{$current}, {$range}";

        if ($current !== "" && \strlen($candidate) > $maxWidth) {
            $lines[] = $current . ",";
            $current = $range;
        } else {
            $current = $candidate;
        }
    }

    if ($current !== "") {
        $lines[] = $current;
    }

    return $lines;
}

/* -------------------------------------------------------------------------
 | Rendering
 * ---------------------------------------------------------------------- */

function renderRule(Layout $layout): void
{
    echo dim(\str_repeat("─", $layout->ruleWidth)) . "\n";
}

function renderHeader(Layout $layout): void
{
    echo \str_repeat(" ", ICON_WIDTH) .
        GAP .
        bold(padLeft("Cover", PERCENT_COLUMN_WIDTH)) .
        GAP .
        \str_repeat(" ", BAR_WIDTH) .
        GAP .
        bold(\str_pad("File", $layout->nameWidth)) .
        GAP .
        bold(padLeft("Lines", $layout->linesWidth)) .
        GAP .
        bold("Missing lines") .
        "\n";
}

function renderFileRow(FileCoverage $file, float $minimum, Layout $layout): void
{
    $percent = $file->percent();
    $colour = colourFor($percent, $minimum);

    $percentText = paint($colour, padLeft(\sprintf("%.2f%%", $percent), PERCENT_COLUMN_WIDTH));
    $lines = padLeft(
        padLeft((string) $file->covered, $layout->coveredWidth) .
            " / " .
            padLeft((string) $file->total, $layout->totalWidth),
        $layout->linesWidth
    );

    // Long lists of missing lines wrap underneath their own column.
    $missing = wrapRanges(collapseToRanges($file->missingLines), $layout->missingWidth);
    $firstMissing = \array_shift($missing);

    echo statusIcon($percent, $minimum) .
        GAP .
        $percentText .
        GAP .
        bar($percent, $minimum) .
        GAP .
        \str_pad($file->name, $layout->nameWidth) .
        GAP .
        dim($lines) .
        GAP .
        ($firstMissing !== null ? paint($colour, $firstMissing) : "") .
        "\n";

    foreach ($missing as $continuation) {
        echo \str_repeat(" ", $layout->leftColumnsWidth) . paint($colour, $continuation) . "\n";
    }
}

function renderTotalRow(float $percent, int $covered, int $total, float $minimum, string $trend, Layout $layout): bool
{
    $passed = $percent >= $minimum;

    $verdict = $passed ? paint("32", "PASS (minimum {$minimum}%)") : paint("1;31", "FAIL (minimum {$minimum}%)");

    $icon = $passed ? paint("32", "✓") : paint("31", "✗");

    echo $icon .
        GAP .
        paint("1;" . colourFor($percent, $minimum), padLeft(\sprintf("%.2f%%", $percent), PERCENT_COLUMN_WIDTH)) .
        GAP .
        bar($percent, $minimum) .
        GAP .
        bold(\str_pad("TOTAL", $layout->nameWidth)) .
        GAP .
        dim(padLeft("{$covered} / {$total}", $layout->linesWidth)) .
        GAP .
        $verdict .
        ($trend !== "" ? GAP . $trend : "") .
        "\n\n";

    return $passed;
}

/** @param  string[]  $labels */
function renderTestsWithoutAssertions(array $labels, int $terminalWidth, bool $strict): void
{
    if ($labels === []) {
        echo paint("32", "✓ Every passing test makes at least one assertion.") . "\n\n";

        return;
    }

    $count = \count($labels);
    $colour = $strict ? "31" : "33";

    echo paint($colour, \sprintf("✗ %d test%s ran without any assertions:", $count, $count === 1 ? "" : "s")) . "\n";
    echo dim("Their lines still count as covered above, but nothing checks the result.") . "\n\n";

    // "  ✗ " takes 4 columns, so truncate the plain label before adding any colour.
    $maxLabelWidth = $terminalWidth - 4;

    foreach ($labels as $label) {
        if (\strlen($label) > $maxLabelWidth) {
            $label = \substr($label, 0, $maxLabelWidth - 3) . "...";
        }

        $separator = \strpos($label, "::");
        $styled =
            $separator === false ? $label : dim(\substr($label, 0, $separator + 2)) . \substr($label, $separator + 2);

        echo "  " . paint($colour, "✗") . " " . $styled . "\n";
    }

    echo "\n";
}

/** Two final lines that can be read at a glance in CI logs. */
function renderSummary(bool $coveragePassed, float $percent, float $minimum, ?int $riskyCount, bool $strict): void
{
    echo ($coveragePassed ? paint("32", "✓") : paint("31", "✗")) .
        \sprintf(" Coverage %.2f%% (minimum %s%%)", $percent, $minimum) .
        "\n";

    if ($riskyCount === null) {
        return;
    }

    $icon = match (true) {
        $riskyCount === 0 => paint("32", "✓"),
        $strict => paint("31", "✗"),
        default => paint("33", "!")
    };

    echo $icon .
        \sprintf(" %d test%s without assertions", $riskyCount, $riskyCount === 1 ? "" : "s") .
        ($riskyCount > 0 && !$strict ? dim(" (not enforced, use --strict)") : "") .
        "\n";
}

/* -------------------------------------------------------------------------
 | Main
 * ---------------------------------------------------------------------- */

/**
 * @param  list<string>  $args
 * @return array{xml: string, minimum: float, junit: ?string, setupAssertions: int, strict: bool, trend: bool, history: string}
 */
function parseArguments(array $args): array
{
    $positional = [];
    $options = [
        "junit" => null,
        "setupAssertions" => SETUP_ASSERTIONS,
        "strict" => false,
        "trend" => true,
        "history" => (\getcwd() ?: ".") . "/" . DEFAULT_HISTORY_FILE
    ];

    foreach ($args as $arg) {
        if (\str_starts_with($arg, "--junit=")) {
            $options["junit"] = \substr($arg, \strlen("--junit="));
        } elseif (\str_starts_with($arg, "--setup-assertions=")) {
            $options["setupAssertions"] = \max(0, (int) \substr($arg, \strlen("--setup-assertions=")));
        } elseif (\str_starts_with($arg, "--history=")) {
            $options["history"] = \substr($arg, \strlen("--history="));
        } elseif ($arg === "--strict") {
            $options["strict"] = true;
        } elseif ($arg === "--no-trend") {
            $options["trend"] = false;
        } else {
            $positional[] = $arg;
        }
    }

    if ($positional === []) {
        \fwrite(
            \STDERR,
            "Usage: php tests/coverage-report.php <coverage.xml> [min%] [--junit=<junit.xml>] [--setup-assertions=<n>] [--strict] [--history=<file>] [--no-trend]\n"
        );
        exit(1);
    }

    if ($options["strict"] && $options["junit"] === null) {
        \fwrite(\STDERR, "--strict needs --junit=<junit.xml> to know which tests lack assertions.\n");
        exit(1);
    }

    return [
        "xml" => $positional[0],
        "minimum" => (float) ($positional[1] ?? DEFAULT_MINIMUM_PERCENT),
        "junit" => $options["junit"],
        "setupAssertions" => $options["setupAssertions"],
        "strict" => $options["strict"],
        "trend" => $options["trend"],
        "history" => $options["history"]
    ];
}

$options = parseArguments(\array_slice($_SERVER["argv"] ?? [], 1));
$minimumPercent = $options["minimum"];
$terminalWidth = terminalWidth();

$files = sortBestToWorst(readCoverage($options["xml"], (\getcwd() ?: "") . "/"));

// Fully covered files are hidden; only files that still need work are listed.
$fullyCovered = \array_filter($files, fn(FileCoverage $f) => $f->isFullyCovered());
$needWork = \array_values(\array_filter($files, fn(FileCoverage $f) => !$f->isFullyCovered()));

$totalStatements = \array_sum(\array_map(fn(FileCoverage $f) => $f->total, $files));
$coveredStatements = \array_sum(\array_map(fn(FileCoverage $f) => $f->covered, $files));
$totalPercent = $totalStatements > 0 ? ($coveredStatements / $totalStatements) * 100 : 0.0;

$layout = Layout::for($needWork, $terminalWidth);

echo "\n" . bold("Code coverage") . "\n\n";

renderHeader($layout);
renderRule($layout);

foreach ($needWork as $file) {
    renderFileRow($file, $minimumPercent, $layout);
}

if (\count($fullyCovered) > 0) {
    $count = \count($fullyCovered);
    echo paint("32", \sprintf("\n✓ %d file%s at 100%% (hidden)", $count, $count === 1 ? "" : "s")) . "\n";
}

if ($needWork === []) {
    echo paint("32", "\nEvery file is at 100%.") . "\n";
}

renderRule($layout);

$trend = "";

if ($options["trend"]) {
    $trend = formatTrend(readPreviousPercent($options["history"]), $totalPercent);
    savePercent($options["history"], $totalPercent);
}

$passed = renderTotalRow($totalPercent, $coveredStatements, $totalStatements, $minimumPercent, $trend, $layout);

$riskyCount = null;

if ($options["junit"] !== null) {
    $risky = readTestsWithoutAssertions($options["junit"], $options["setupAssertions"]);
    $riskyCount = \count($risky);

    renderTestsWithoutAssertions($risky, $terminalWidth, $options["strict"]);
}

renderSummary($passed, $totalPercent, $minimumPercent, $riskyCount, $options["strict"]);

echo "\n";

exit($passed && (!$options["strict"] || $riskyCount === 0) ? 0 : 1);
