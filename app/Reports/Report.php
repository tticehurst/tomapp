<?php

namespace App\Reports;

use App\Models\User;

interface Report
{
    /**
     * Gather the data for this report and describe it as a document.
     */
    public function build(User $user): ReportDocument;
}
