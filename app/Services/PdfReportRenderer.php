<?php

namespace App\Services;

use App\Reports\ReportDocument;
use App\Reports\ReportRenderer;
use Com\Tecnick\Pdf\Tcpdf;

/**
 * Pretty, human-friendly output: styled via the shared reports.pdf.layout view.
 */
class PdfReportRenderer implements ReportRenderer
{
    public function render(ReportDocument $document, string $filename, array $options = []): string
    {
        $pdf = new Tcpdf();

        $pdf->setCreator(config("app.name"));
        $pdf->setAuthor(config("app.name"));
        $pdf->setTitle($document->title);
        $pdf->setPDFFilename($filename);
        $pdf->enableDefaultPageContent(false);

        $html = view("reports.pdf.layout", [
            "document" => $document,
            "generatedAt" => now()
        ])->render();

        // Register the document font on this page before passing the shared HTML layout to Tcpdf.
        $font = $pdf->font->insert($pdf->pon, "helvetica", "", 10);
        $pdf->addPage();
        $pdf->page->addContent($font["out"]);
        $pdf->addHTMLCell($html, 15, 15, 180);

        return $pdf->getOutPDFString();
    }

    public function extension(): string
    {
        return "pdf";
    }

    public function contentType(): string
    {
        return "application/pdf";
    }

    public function disposition(): string
    {
        return "inline";
    }
}
