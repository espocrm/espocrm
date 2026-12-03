<?php

namespace tests\unit\Espo\Custom\Tools\ActivityDashboard;

use Espo\Core\Acl;
use Espo\Core\Acl\Table;
use Espo\Core\Exceptions\BadRequest;
use Espo\Core\Exceptions\Forbidden;
use Espo\Core\Select\SelectBuilder as CoreSelectBuilder;
use Espo\Core\Select\SelectBuilderFactory;
use Espo\Custom\Tools\ActivityDashboard\ReportService;
use Espo\ORM\EntityManager;
use Espo\ORM\Executor\QueryExecutor;
use Espo\ORM\Query\Select;
use Espo\ORM\Query\SelectBuilder;
use Espo\ORM\QueryBuilder;
use PDOStatement;
use PHPUnit\Framework\TestCase;

class ReportServiceTest extends TestCase
{
    private Acl $acl;
    private EntityManager $entityManager;
    private SelectBuilderFactory $selectBuilderFactory;
    private ReportService $service;

    protected function setUp(): void
    {
        $this->acl = $this->createMock(Acl::class);
        $this->entityManager = $this->createMock(EntityManager::class);
        $this->selectBuilderFactory = $this->createMock(SelectBuilderFactory::class);

        $this->service = new ReportService(
            $this->acl,
            $this->entityManager,
            $this->selectBuilderFactory,
        );
    }

    public function testRunThrowsBadRequestForOutOfRangeDays(): void
    {
        $this->expectException(BadRequest::class);

        $this->service->run(0);
    }

    public function testRunThrowsBadRequestAboveMaxDays(): void
    {
        $this->expectException(BadRequest::class);

        $this->service->run(ReportService::MAX_DAYS + 1);
    }

    public function testRunThrowsForbiddenWhenAccountReadDenied(): void
    {
        $this->acl
            ->expects($this->once())
            ->method('checkScope')
            ->with('Account', Table::ACTION_READ)
            ->willReturn(false);

        $this->expectException(Forbidden::class);

        $this->service->run(30);
    }

    public function testRunReturnsKeyListAndDataMapRespectingActivityAcl(): void
    {
        $this->acl
            ->method('checkScope')
            ->willReturnMap([
                ['Account', Table::ACTION_READ, true],
                ['Call', Table::ACTION_READ, true],
                ['Meeting', Table::ACTION_READ, false],
                ['Email', Table::ACTION_READ, true],
            ]);

        $coreSelectBuilder = $this->createMock(CoreSelectBuilder::class);
        $coreSelectBuilder->method('from')->willReturnSelf();
        $coreSelectBuilder->method('withStrictAccessControl')->willReturnSelf();

        $subQueryBuilder = $this->createMock(SelectBuilder::class);
        $subQueryBuilder->method('select')->willReturnSelf();
        $subQueryBuilder->method('distinct')->willReturnSelf();
        $subQueryBuilder->method('join')->willReturnSelf();
        $subQueryBuilder->method('where')->willReturnSelf();
        $subQueryBuilder->method('build')->willReturn($this->createMock(Select::class));

        $coreSelectBuilder->method('buildQueryBuilder')->willReturn($subQueryBuilder);

        $this->selectBuilderFactory
            ->method('create')
            ->willReturn($coreSelectBuilder);

        $countSelectBuilder = $this->createMock(SelectBuilder::class);
        $countSelectBuilder->method('fromQuery')->willReturnSelf();
        $countSelectBuilder->method('select')->willReturnSelf();
        $countSelectBuilder->method('build')->willReturn($this->createMock(Select::class));

        $ormQueryBuilder = $this->createMock(QueryBuilder::class);
        $ormQueryBuilder->method('select')->willReturn($countSelectBuilder);

        $this->entityManager
            ->method('getQueryBuilder')
            ->willReturn($ormQueryBuilder);

        $callStmt = $this->createMock(PDOStatement::class);
        $callStmt->method('fetch')->willReturn(['activityCount' => '3']);

        $emailStmt = $this->createMock(PDOStatement::class);
        $emailStmt->method('fetch')->willReturn(['activityCount' => '4']);

        $queryExecutor = $this->createMock(QueryExecutor::class);
        $queryExecutor
            ->expects($this->exactly(2))
            ->method('execute')
            ->willReturnOnConsecutiveCalls($callStmt, $emailStmt);

        $this->entityManager
            ->method('getQueryExecutor')
            ->willReturn($queryExecutor);

        $result = $this->service->run(30);

        $this->assertSame(['Call', 'Meeting', 'Email'], $result->keyList);
        $this->assertSame(['Call' => 3, 'Meeting' => 0, 'Email' => 4], $result->dataMap);
        $this->assertSame(7, $result->total);
        $this->assertSame(30, $result->days);
    }
}
