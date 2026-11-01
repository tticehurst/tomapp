<?php

namespace App\Services;

use App\Reports\ReportDocument;
use Com\Tecnick\Pdf\Tcpdf;
use Illuminate\Http\Response;
use Illuminate\Support\Str;

use function strlen;

class PdfReportRenderer
{
    public function response(ReportDocument $document): Response
    {
        $filename = Str::slug($document->title).'-'.now()->format('Y-m-d-His').'.pdf';
        $raw = $this->render($document, $filename);

        return response($raw, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "inline; filename=\"$filename\"",
            'Content-Length' => strlen($raw),
        ]);
    }

    public function render(ReportDocument $document, string $filename): string
    {
        $pdf = new Tcpdf;

        $pdf->setCreator(config('app.name'));
        $pdf->setAuthor(config('app.name'));
        $pdf->setTitle($document->title);
        $pdf->setPDFFilename($filename);
        $pdf->enableDefaultPageContent(false);

        $html = view('reports.pdf.layout', [
            'document' => $document,
            'generatedAt' => now(),
        ])->render();

        $font = $pdf->font->insert($pdf->pon, 'helvetica', '', 10);
        $pdf->addPage();
        $pdf->page->addContent($font['out']);
        $pdf->addHTMLCell($html, 15, 15, 180);

        return $pdf->getOutPDFString();
    }
}
