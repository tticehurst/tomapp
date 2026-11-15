<?php

namespace Tests\Support;

use function widest;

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

    /** @param FileCoverage[] $files */
    public static function for(array $files, int $terminalWidth): self
    {
        $nameWidth = widest(array_map(fn (FileCoverage $f) => $f->name, $files), strlen('File'));
        $coveredWidth = widest(array_map(fn (FileCoverage $f) => (string) $f->covered, $files), 1);
        $totalWidth = widest(array_map(fn (FileCoverage $f) => (string) $f->total, $files), 1);
        $linesWidth = max(strlen('Lines'), $coveredWidth + strlen(' / ') + $totalWidth);

        $leftColumnsWidth = \PERCENT_COLUMN_WIDTH + strlen(\GAP)
            + $nameWidth + strlen(\GAP)
            + $linesWidth + strlen(\GAP);

        $missingWidth = max(\MIN_MISSING_COLUMN_WIDTH, $terminalWidth - $leftColumnsWidth);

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
