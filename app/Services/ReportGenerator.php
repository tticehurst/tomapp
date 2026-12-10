<?php

namespace App\Services;

use App\Reports\GeneratedReport;
use App\Reports\ReportDocument;
use App\Reports\ReportRenderer;
use Illuminate\Contracts\Container\Container;
use Illuminate\Http\Response;
use Illuminate\Support\Str;
use InvalidArgumentException;

use function strlen;

/**
 * General report generator. Reports describe their content as a ReportDocument;
 * this service picks the renderer for the requested format and produces the
 * file (or an HTTP response).
 *
 *   $reports->response($document, 'pdf');
 *   $reports->response($document, 'csv', ['table' => 'Permissions']);
 *   $reports->generate($document, 'csv')->contents;   // e.g. to email or store
 */
class ReportGenerator
{
    /** @var array<string, class-string<ReportRenderer>|ReportRenderer> */
    private array $renderers = [
        'pdf' => PdfReportRenderer::class,
        'csv' => CsvReportRenderer::class,
    ];

    public function __construct(private readonly Container $container) {}

    /**
     * Register (or replace) a renderer for a format.
     *
     * @param  class-string<ReportRenderer>|ReportRenderer  $renderer
     */
    public function extend(string $format, string|ReportRenderer $renderer): static
    {
        $this->renderers[strtolower($format)] = $renderer;

        return $this;
    }

    /**
     * @return list<string>
     */
    public function formats(): array
    {
        return array_keys($this->renderers);
    }

    /**
     * @param  array<string, mixed>  $options  Passed straight to the renderer
     */
    public function generate(ReportDocument $document, string $format, array $options = []): GeneratedReport
    {
        $renderer = $this->renderer($format);
        $filename = Str::slug($document->title).'-'.now()->format('Y-m-d-His').'.'.$renderer->extension();

        return new GeneratedReport(
            filename: $filename,
            contents: $renderer->render($document, $filename, $options),
            contentType: $renderer->contentType(),
            disposition: $renderer->disposition(),
        );
    }

    /**
     * @param  array<string, mixed>  $options  Passed straight to the renderer
     * @param  'inline'|'attachment'|null  $disposition  Overrides the renderer's default
     */
    public function response(
        ReportDocument $document,
        string $format,
        array $options = [],
        ?string $disposition = null,
    ): Response {
        $report = $this->generate($document, $format, $options);

        return response($report->contents, 200, [
            'Content-Type' => $report->contentType,
            'Content-Disposition' => ($disposition ?? $report->disposition).'; filename="'.$report->filename.'"',
            'Content-Length' => strlen($report->contents),
        ]);
    }

    private function renderer(string $format): ReportRenderer
    {
        $format = strtolower($format);

        $renderer = $this->renderers[$format]
            ?? throw new InvalidArgumentException(
                "Unsupported report format [$format]. Supported: ".implode(', ', $this->formats()).'.'
            );

        if (is_string($renderer)) {
            $renderer = $this->renderers[$format] = $this->container->make($renderer);
        }

        return $renderer;
    }
}
