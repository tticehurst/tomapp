<?php

namespace Tests\Feature;

use App\Services\ReportGenerator;
use Tests\TestCase;

class ReportGeneratorServiceTest extends TestCase
{
    /**
     * A basic feature test example.
     */
    public function test_report_generator_returns_expected_formats_from_formats_function(): void
    {
        $generator = new ReportGenerator(app());

        $this->assertSame(['pdf', 'csv'], $generator->formats());
    }
}
