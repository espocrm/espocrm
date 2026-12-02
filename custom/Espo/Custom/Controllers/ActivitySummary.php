<?php

namespace Espo\Custom\Controllers;

use Espo\Core\Api\Request;
use Espo\Custom\Tools\ActivitySummary\Report;

class ActivitySummary
{
    public function __construct(
        private Report $report
    ) {}

    public function getActionReport(Request $request): \stdClass
    {
        return $this->report->run();
    }
}