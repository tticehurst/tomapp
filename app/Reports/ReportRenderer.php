<?php

namespace App\Reports;

/**
 * Turns a ReportDocument into the bytes of a specific file format.
 *
 * Register implementations with ReportGenerator::extend() (or add them to its
 * default map) and the rest of the app can request them by format name.
 */
interface ReportRenderer
{
    /**
     * @param  array<string, mixed>  $options  Renderer-specific options
     */
    public function render(ReportDocument $document, string $filename, array $options = []): string;

    /** File extension without the dot, e.g. "pdf". */
    public function extension(): string;

    public function contentType(): string;

    /** Default Content-Disposition type: "inline" or "attachment". */
    public function disposition(): string;
}
