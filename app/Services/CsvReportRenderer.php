<?php

namespace App\Services;

use App\Reports\ReportDocument;
use App\Reports\ReportRenderer;
use Closure;
use DateTimeInterface;
use InvalidArgumentException;
use RuntimeException;
use Stringable;

/**
 * Raw, analysis-friendly output: one header row followed by the table's data
 * rows. No titles, headings, column widths or other presentation content.
 *
 * A CSV can only hold one table, so a single table section is exported:
 * the first by default, or the one whose heading matches $options['table'].
 *
 * Value handling: null => empty cell, bool => "true"/"false",
 * dates => ISO 8601, everything else exactly as stored.
 */
class CsvReportRenderer implements ReportRenderer
{
    private readonly Closure $streamFactory;

    private readonly Closure $streamReader;

    /**
     * @param  bool  $bom  Prepend a UTF-8 BOM so Excel detects the encoding.
     *                     Leave off for pandas/R/scripts.
     */
    public function __construct(
        private readonly bool $bom = false,
        ?Closure $streamFactory = null,
        ?Closure $streamReader = null,
    ) {
        $this->streamFactory = $streamFactory
            ?? fn () => fopen('php://temp', 'r+');

        $this->streamReader = $streamReader
            ?? fn ($stream) => stream_get_contents($stream);
    }

    public function render(ReportDocument $document, string $filename, array $options = []): string
    {
        $table = $this->table($document, $options['table'] ?? null);

        $stream = ($this->streamFactory)();

        if ($stream === false) {
            throw new RuntimeException('Could not open a temporary stream for CSV export.');
        }

        if ($this->bom) {
            fwrite($stream, "\xEF\xBB\xBF");
        }

        $this->writeRow(
            $stream,
            array_map(fn (array $column) => $column[0], $table['columns'])
        );

        foreach ($table['rows'] as $row) {
            $this->writeRow(
                $stream,
                array_map($this->normalise(...), $row)
            );
        }

        rewind($stream);

        $csv = ($this->streamReader)($stream);

        fclose($stream);

        if ($csv === false) {
            throw new RuntimeException('Could not read the temporary CSV stream.');
        }

        return $csv;
    }

    public function extension(): string
    {
        return 'csv';
    }

    public function contentType(): string
    {
        return 'text/csv; charset=UTF-8';
    }

    public function disposition(): string
    {
        return 'attachment';
    }

    /**
     * @return array<string, mixed>
     */
    private function table(ReportDocument $document, ?string $heading): array
    {
        $tables = array_values(array_filter(
            $document->sections(),
            fn (array $section) => $section['type'] === 'table',
        ));

        if ($tables === []) {
            throw new InvalidArgumentException(
                "Report [{$document->title}] has no table to export as CSV."
            );
        }

        if ($heading === null) {
            return $tables[0];
        }

        foreach ($tables as $table) {
            if (strcasecmp($table['heading'], $heading) === 0) {
                return $table;
            }
        }

        $available = implode(', ', array_column($tables, 'heading'));

        throw new InvalidArgumentException(
            "No table [$heading] in report [{$document->title}]. Available: $available."
        );
    }

    /**
     * @param  resource  $stream
     * @param  array<int, scalar|null>  $fields
     */
    private function writeRow($stream, array $fields): void
    {
        // Empty escape char: the legacy "\" escape is deprecated and corrupts values ending in a backslash.
        fputcsv($stream, $fields, ',', '"', '', "\n");
    }

    private function normalise(mixed $value): string|int|float
    {
        return match (true) {
            $value === null => '',
            \is_bool($value) => $value ? 'true' : 'false',
            $value instanceof DateTimeInterface => $value->format(DATE_ATOM),
            $value instanceof Stringable => (string) $value,
            \is_scalar($value) => $value,
            default => json_encode($value),
        };
    }
}
