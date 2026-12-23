<?php

declare(strict_types=1);

namespace Tests\Support;

final class Layout
{
    // Column sizes. coverage-report.php reads these too.
    public const PERCENT_COLUMN_WIDTH = 7;

    public const ICON_WIDTH = 1;

    public const BAR_WIDTH = 10;

    public const MIN_MISSING_COLUMN_WIDTH = 30;

    public const GAP = "  ";

    public function __construct(
        public readonly int $nameWidth,
        public readonly int $coveredWidth,
        public readonly int $totalWidth,
        public readonly int $linesWidth,
        public readonly int $leftColumnsWidth,
        public readonly int $missingWidth,
        public readonly int $ruleWidth
    ) {}

    /** @param FileCoverage[] $files */
    public static function for(array $files, int $terminalWidth): self
    {
        // 'TOTAL' is printed in the name column too, so it must always fit.
        $nameWidth = self::widest(
            \array_map(fn(FileCoverage $f) => $f->name, $files),
            \max(\strlen("File"), \strlen("TOTAL"))
        );
        $coveredWidth = self::widest(\array_map(fn(FileCoverage $f) => (string) $f->covered, $files), 1);
        $totalWidth = self::widest(\array_map(fn(FileCoverage $f) => (string) $f->total, $files), 1);
        $linesWidth = \max(\strlen("Lines"), $coveredWidth + \strlen(" / ") + $totalWidth);

        $gapWidth = \strlen(self::GAP);

        // icon | cover % | bar | file | lines | missing lines
        $leftColumnsWidth =
            self::ICON_WIDTH +
            $gapWidth +
            self::PERCENT_COLUMN_WIDTH +
            $gapWidth +
            self::BAR_WIDTH +
            $gapWidth +
            $nameWidth +
            $gapWidth +
            $linesWidth +
            $gapWidth;

        $missingWidth = \max(self::MIN_MISSING_COLUMN_WIDTH, $terminalWidth - $leftColumnsWidth);

        return new self(
            nameWidth: $nameWidth,
            coveredWidth: $coveredWidth,
            totalWidth: $totalWidth,
            linesWidth: $linesWidth,
            leftColumnsWidth: $leftColumnsWidth,
            missingWidth: $missingWidth,
            ruleWidth: \min($terminalWidth, $leftColumnsWidth + $missingWidth)
        );
    }

    /**
     * Width of the longest string, but never narrower than $minimum.
     * Safe on an empty list (e.g. when every file is at 100%).
     *
     * @param  string[]  $strings
     */
    private static function widest(array $strings, int $minimum = 0): int
    {
        return \max([$minimum, ...\array_map("strlen", $strings)]);
    }
}
