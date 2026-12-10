<?php

namespace App\Reports;

/**
 * A rendered report: the file contents plus what is needed to serve or store it.
 */
final readonly class GeneratedReport
{
    public function __construct(
        public string $filename,
        public string $contents,
        public string $contentType,
        public string $disposition,
    ) {}
}
