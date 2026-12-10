<?php

namespace Tests\Unit;

use App\Reports\ReportDocument;
use App\Services\PdfReportRenderer;
use Tests\TestCase;

class PdfReportRendererTest extends TestCase
{
    public function test_renderer_exposes_pdf_metadata(): void
    {
        $renderer = new PdfReportRenderer;

        $this->assertSame('pdf', $renderer->extension());
        $this->assertSame('application/pdf', $renderer->contentType());
        $this->assertSame('inline', $renderer->disposition());
    }

    public function test_render_returns_a_pdf_document_for_all_section_types(): void
    {
        $document = ReportDocument::make('Complete Report', 'Test subtitle')
            ->text('Summary', 'Rendered as a paragraph.')
            ->keyValue('User', ['Name' => 'Tom', 'Department' => null])
            ->list('Roles', ['admin', 'lecturer'])
            ->table(
                'Permissions',
                [['Permission', 65], ['Granted', 35]],
                [['read', 'Yes'], ['write', 'No']],
            );

        $pdf = (new PdfReportRenderer)->render($document, 'complete-report.pdf');

        $this->assertStringStartsWith('%PDF-', $pdf);
        $this->assertStringContainsString('%%EOF', $pdf);
        $this->assertGreaterThan(1000, \strlen($pdf));
    }

    public function test_render_accepts_an_empty_document(): void
    {
        $document = ReportDocument::make('Empty Report');

        $pdf = (new PdfReportRenderer)->render($document, 'empty-report.pdf');

        $this->assertStringStartsWith('%PDF-', $pdf);
        $this->assertStringContainsString('%%EOF', $pdf);
        $this->assertGreaterThan(1000, \strlen($pdf));
    }
}
