<?php

namespace Tests\Unit;

use App\Reports\ReportDocument;
use PHPUnit\Framework\TestCase;

class ReportDocumentTest extends TestCase
{
    // ---- text() (line 70) ----

    public function test_text_adds_a_text_section(): void
    {
        $doc = ReportDocument::make('Report')->text('Summary', 'Hello world');

        $this->assertSame(
            [['type' => 'text', 'heading' => 'Summary', 'body' => 'Hello world']],
            $doc->sections(),
        );
    }

    public function test_text_is_fluent(): void
    {
        $doc = ReportDocument::make('Report');

        $this->assertSame($doc, $doc->text('A', 'b'));
    }

    public function test_text_keeps_body_verbatim(): void
    {
        // Escaping is the PDF layout's job, not the document's.
        $body = "Line one\nLine two <b>raw</b> & \"quoted\"";

        $section = ReportDocument::make('Report')->text('Notes', $body)->sections()[0];

        $this->assertSame($body, $section['body']);
    }

    public function test_text_allows_an_empty_body(): void
    {
        $section = ReportDocument::make('Report')->text('Empty', '')->sections()[0];

        $this->assertSame('', $section['body']);
    }

    // ---- construction ----

    public function test_make_sets_title_and_optional_subtitle(): void
    {
        $doc = ReportDocument::make('Title', 'Sub');

        $this->assertSame('Title', $doc->title);
        $this->assertSame('Sub', $doc->subtitle);
        $this->assertNull(ReportDocument::make('Only title')->subtitle);
    }

    public function test_new_documents_start_empty_and_are_independent(): void
    {
        $a = ReportDocument::make('A')->text('x', 'y');
        $b = ReportDocument::make('B');

        $this->assertCount(1, $a->sections());
        $this->assertSame([], $b->sections());
    }

    // ---- keyValue() ----

    public function test_key_value_preserves_pairs(): void
    {
        $section = ReportDocument::make('R')
            ->keyValue('User', ['Name' => 'Tom', 'Dept' => null])
            ->sections()[0];

        $this->assertSame('key_value', $section['type']);
        $this->assertSame('User', $section['heading']);
        $this->assertSame(['Name' => 'Tom', 'Dept' => null], $section['pairs']);
    }

    // ---- list() ----

    public function test_list_accepts_arrays_and_generators(): void
    {
        $gen = (function () {
            yield 'admin';
            yield 'staff';
        })();

        $fromArray = ReportDocument::make('R')->list('Roles', ['admin', 'staff'])->sections()[0];
        $fromGen = ReportDocument::make('R')->list('Roles', $gen)->sections()[0];

        $this->assertSame('list', $fromArray['type']);
        $this->assertSame(['admin', 'staff'], $fromArray['items']);
        $this->assertSame(['admin', 'staff'], $fromGen['items']);
    }

    // ---- table() ----

    public function test_table_stores_columns_rows_and_default_empty_message(): void
    {
        $section = ReportDocument::make('R')
            ->table('Perms', [['Permission', 65], ['Granted', 35]], [['read', 'yes'], ['write', 'no']])
            ->sections()[0];

        $this->assertSame('table', $section['type']);
        $this->assertSame([['Permission', 65], ['Granted', 35]], $section['columns']);
        $this->assertSame([['read', 'yes'], ['write', 'no']], $section['rows']);
        $this->assertSame('No data.', $section['empty']);
    }

    public function test_table_reindexes_associative_rows(): void
    {
        $section = ReportDocument::make('R')
            ->table('T', [['A', 50], ['B', 50]], [['x' => 1, 'y' => 2]])
            ->sections()[0];

        $this->assertSame([[1, 2]], $section['rows']);
    }

    public function test_table_accepts_generator_rows_and_custom_empty_message(): void
    {
        $rows = (function () {
            yield ['a', 'b'];
        })();

        $section = ReportDocument::make('R')
            ->table('T', [['A', 50], ['B', 50]], $rows, 'Nothing here.')
            ->sections()[0];

        $this->assertSame([['a', 'b']], $section['rows']);
        $this->assertSame('Nothing here.', $section['empty']);
    }

    public function test_table_with_no_rows_keeps_empty_message(): void
    {
        $section = ReportDocument::make('R')->table('T', [['A', 100]], [], 'None.')->sections()[0];

        $this->assertSame([], $section['rows']);
        $this->assertSame('None.', $section['empty']);
    }

    // ---- ordering ----

    public function test_sections_keep_insertion_order(): void
    {
        $doc = ReportDocument::make('R')
            ->text('One', 'a')
            ->list('Two', ['b'])
            ->keyValue('Three', ['c' => 'd']);

        $this->assertSame(
            ['One', 'Two', 'Three'],
            array_column($doc->sections(), 'heading'),
        );
        $this->assertSame(
            ['text', 'list', 'key_value'],
            array_column($doc->sections(), 'type'),
        );
    }
}
