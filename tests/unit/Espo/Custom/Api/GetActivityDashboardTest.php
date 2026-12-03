<?php

namespace tests\unit\Espo\Custom\Api;

use Espo\Core\Api\Request;
use Espo\Core\Exceptions\BadRequest;
use Espo\Custom\Api\GetActivityDashboard;
use Espo\Custom\Tools\ActivityDashboard\ReportService;
use PHPUnit\Framework\TestCase;

class GetActivityDashboardTest extends TestCase
{
    public function testProcessDefaultsToThirtyDays(): void
    {
        $reportService = $this->createMock(ReportService::class);
        $reportService
            ->expects($this->once())
            ->method('run')
            ->with(30)
            ->willReturn((object) [
                'keyList' => ['Call', 'Meeting', 'Email'],
                'dataMap' => ['Call' => 3, 'Meeting' => 2, 'Email' => 4],
                'total' => 9,
                'days' => 30,
            ]);

        $request = $this->createMock(Request::class);
        $request->method('getQueryParam')->with('days')->willReturn(null);

        $action = new GetActivityDashboard($reportService);
        $response = $action->process($request);

        $this->assertSame(200, $response->getStatusCode());
        $body = json_decode((string) $response->getBody(), true);
        $this->assertSame(['Call' => 3, 'Meeting' => 2, 'Email' => 4], $body['dataMap']);
    }

    public function testProcessRejectsNonIntegerDays(): void
    {
        $reportService = $this->createMock(ReportService::class);
        $request = $this->createMock(Request::class);
        $request->method('getQueryParam')->with('days')->willReturn('abc');

        $action = new GetActivityDashboard($reportService);

        $this->expectException(BadRequest::class);
        $action->process($request);
    }
}
