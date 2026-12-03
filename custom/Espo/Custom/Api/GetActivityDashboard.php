<?php

namespace Espo\Custom\Api;

use Espo\Core\Api\Action;
use Espo\Core\Api\Request;
use Espo\Core\Api\Response;
use Espo\Core\Api\ResponseComposer;
use Espo\Core\Exceptions\BadRequest;
use Espo\Custom\Tools\ActivityDashboard\ReportService;

/**
 * Returns Account activity counts grouped by activity type for the dashboard bar chart.
 */
class GetActivityDashboard implements Action
{
    public function __construct(
        private ReportService $reportService,
    ) {}

    public function process(Request $request): Response
    {
        $daysParam = $request->getQueryParam('days');
        $days = ReportService::DEFAULT_DAYS;

        if ($daysParam !== null && $daysParam !== '') {
            if (!ctype_digit($daysParam)) {
                throw new BadRequest('Parameter `days` must be a positive integer.');
            }

            $days = intval($daysParam);
        }

        $result = $this->reportService->run($days);

        return ResponseComposer::json($result);
    }
}
