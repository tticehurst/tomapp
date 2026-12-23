<?php

namespace Tests\Unit;

use App\Reports\ReportDocument;
use App\Services\CsvReportRenderer;
use DateTimeImmutable;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Stringable;

class CsvReportRendererTest extends TestCase
{
    public function test_renderer_exposes_csv_metadata(): void
    {
        $renderer = new CsvReportRenderer;

        $this->assertSame('csv', $renderer->extension());
        $this->assertSame('text/csv; charset=UTF-8', $renderer->contentType());
        $this->assertSame('attachment', $renderer->disposition());
    }

    public function test_render_exports_header_and_normalised_rows(): void
    {
        $document = ReportDocument::make('Mixed Values')
            ->table(
                'Values',
                [['Text', 25], ['Null', 25], ['True', 25], ['False', 25]],
                [['hello', null, true, false]],
            );

        $csv = (new CsvReportRenderer)->render($document, 'mixed.csv');

        $this->assertSame("Text,Null,True,False\nhello,,true,false\n", $csv);
    }

    public function test_render_normalises_dates_stringables_scalars_and_objects(): void
    {
        $stringable = new class implements Stringable
        {
            public function __toString(): string
            {
                return 'stringable value';
            }
        };

        $document = ReportDocument::make('Normalised')
            ->table(
                'Types',
                [['Date', 25], ['Stringable', 25], ['Number', 25], ['Object', 25]],
                [[new DateTimeImmutable('2026-12-10 12:34:56+00:00'), $stringable, 42.5, ['key' => 'value']]],
            );

        $csv = (new CsvReportRenderer)->render($document, 'types.csv');

        $this->assertSame(
            "Date,Stringable,Number,Object\n2026-12-10T12:34:56+00:00,\"stringable value\",42.5,\"{\"\"key\"\":\"\"value\"\"}\"\n",
            $csv,
        );
    }

    public function test_render_prepends_utf8_bom(): void
    {
        $document = ReportDocument::make('BOM')
            ->table('Data', [['Name', 100]], [['café']]);

        $csv = (new CsvReportRenderer(true))->render($document, 'bom.csv');

        $this->assertStringStartsWith("\xEF\xBB\xBF", $csv);
    }

    public function test_render_selects_requested_table_case_insensitively(): void
    {
        $document = ReportDocument::make('Tables')
            ->table('First', [['A', 100]], [['one']])
            ->table('Permissions', [['Permission', 100]], [['read']]);

        $csv = (new CsvReportRenderer)->render($document, 'tables.csv', ['table' => 'permissions']);

        $this->assertSame("Permission\nread\n", $csv);
    }

    public function test_render_uses_first_table_when_table_option_is_missing(): void
    {
        $document = ReportDocument::make('Tables')
            ->table('First', [['A', 100]], [['one']])
            ->table('Second', [['B', 100]], [['two']]);

        $csv = (new CsvReportRenderer)->render($document, 'tables.csv');

        $this->assertSame("A\none\n", $csv);
    }

    public function test_render_rejects_report_without_tables(): void
    {
        $document = ReportDocument::make('No Tables')->text('Summary', 'Nothing tabular');

        try {
            (new CsvReportRenderer)->render($document, 'none.csv');
            $this->fail('Expected an InvalidArgumentException.');
        } catch (InvalidArgumentException $exception) {
            $this->assertSame(
                'Report [No Tables] has no table to export as CSV.',
                $exception->getMessage(),
            );
        }
    }

    public function test_render_rejects_unknown_table_and_lists_available_tables(): void
    {
        $document = ReportDocument::make('Tables')
            ->table('One', [['A', 100]], [])
            ->table('Two', [['B', 100]], []);

        try {
            (new CsvReportRenderer)->render($document, 'tables.csv', ['table' => 'Missing']);
            $this->fail('Expected an InvalidArgumentException.');
        } catch (InvalidArgumentException $exception) {
            $this->assertSame(
                'No table [Missing] in report [Tables]. Available: One, Two.',
                $exception->getMessage(),
            );
        }
    }

    public function test_runtime_exception_raised_if_temp_stream_can_not_be_created(): void
    {
        $renderer = new CsvReportRenderer(
            streamFactory: fn () => false,
        );

        $document = ReportDocument::make('abcd');
        $document->table('Data', [['A', 100]], [['one']]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessageIs(
            'Could not open a temporary stream for CSV export.'
        );

        $renderer->render($document, '');
    }

    public function test_runtime_exception_raised_if_temp_stream_can_not_be_read(): void
    {
        $renderer = new CsvReportRenderer(
            streamReader: fn () => false,
        );

        $document = ReportDocument::make('abcd');
        $document->table('Data', [['A', 100]], [['one']]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessageIs(
            'Could not read the temporary CSV stream.'
        );

        $renderer->render($document, '');
    }
}
