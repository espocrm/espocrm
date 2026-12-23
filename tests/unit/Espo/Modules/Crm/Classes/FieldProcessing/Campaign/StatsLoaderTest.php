<?php
/************************************************************************
 * This file is part of EspoCRM.
 *
 * EspoCRM – Open Source CRM application.
 * Copyright (C) 2014-2026 EspoCRM, Inc.
 * Website: https://www.espocrm.com
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Affero General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
 * GNU Affero General Public License for more details.
 *
 * You should have received a copy of the GNU Affero General Public License
 * along with this program. If not, see <https://www.gnu.org/licenses/>.
 *
 * The interactive user interfaces in modified source and object code versions
 * of this program must display Appropriate Legal Notices, as required under
 * Section 5 of the GNU Affero General Public License version 3.
 *
 * In accordance with Section 7(b) of the GNU Affero General Public License version 3,
 * these Appropriate Legal Notices must retain the display of the "EspoCRM" word.
 ************************************************************************/

namespace tests\unit\Espo\Modules\Crm\Classes\FieldProcessing\Campaign;

use Espo\Core\Acl;
use Espo\Core\Currency\ConfigDataProvider;
use Espo\Core\FieldProcessing\Loader\Params;
use Espo\Core\ORM\EntityManager;
use Espo\Core\Utils\Metadata;
use Espo\Modules\Crm\Classes\FieldProcessing\Campaign\StatsLoader;
use Espo\Modules\Crm\Classes\Select\Opportunity\Utils\StageListProvider;
use Espo\Modules\Crm\Entities\Campaign;
use Espo\Modules\Crm\Entities\Opportunity;
use Espo\ORM\Executor\QueryExecutor;
use Espo\ORM\Query\Select;
use Espo\ORM\QueryBuilder;
use Espo\ORM\Repository\RDBRepository;
use Espo\ORM\Repository\RDBSelectBuilder;
use PDOStatement;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class StatsLoaderTest extends TestCase
{
    /**
     * @param array<string, int> $probabilityMap
     * @param string[] $expectedStages
     */
    #[DataProvider('wonStagesProvider')]
    public function testRevenueCountsAllWonStages(array $probabilityMap, array $expectedStages): void
    {
        $campaign = $this->createMock(Campaign::class);
        $campaign->method('getId')->willReturn('campaign-id');

        $query = $this->processAndCaptureRevenueQuery($campaign, $probabilityMap);

        $this->assertSame(Opportunity::ENTITY_TYPE, $query->getFrom());

        $this->assertSame([
            'stage' => $expectedStages,
            'campaignId' => 'campaign-id',
        ], $query->getRaw()['whereClause']);
    }

    /**
     * @return array<string, array{array<string, int>, string[]}>
     */
    public static function wonStagesProvider(): array
    {
        return [
            'custom won stage' => [
                ['Negotiation' => 80, 'Closed Won' => 100, 'Renewed' => 100, 'Closed Lost' => 0],
                ['Closed Won', 'Renewed'],
            ],
            'renamed won stage' => [
                ['Negotiation' => 80, 'Signed' => 100, 'Closed Lost' => 0],
                ['Signed'],
            ],
            'no won stage' => [
                ['Negotiation' => 80, 'Closed Lost' => 0],
                [],
            ],
        ];
    }

    /**
     * @param array<string, int> $probabilityMap
     */
    private function processAndCaptureRevenueQuery(Campaign $campaign, array $probabilityMap): Select
    {
        $metadata = $this->createMock(Metadata::class);
        $metadata
            ->method('get')
            ->willReturnMap([
                ['entityDefs.Opportunity.fields.stage.options', null, array_keys($probabilityMap)],
                ['entityDefs.Opportunity.fields.stage.probabilityMap', null, $probabilityMap],
            ]);

        $selectBuilder = $this->createMock(RDBSelectBuilder::class);
        $selectBuilder->method('where')->willReturnSelf();
        $selectBuilder->method('count')->willReturn(0);

        $repository = $this->createMock(RDBRepository::class);
        $repository->method('where')->willReturn($selectBuilder);
        $repository->method('clone')->willReturn($selectBuilder);

        $captured = null;

        $queryExecutor = $this->createMock(QueryExecutor::class);
        $queryExecutor
            ->expects($this->once())
            ->method('execute')
            ->willReturnCallback(function (Select $query) use (&$captured) {
                $captured = $query;

                return $this->createMock(PDOStatement::class);
            });

        $entityManager = $this->createMock(EntityManager::class);
        $entityManager->method('getRDBRepository')->willReturn($repository);
        $entityManager->method('getQueryBuilder')->willReturn(new QueryBuilder());
        $entityManager->method('getQueryExecutor')->willReturn($queryExecutor);

        $acl = $this->createMock(Acl::class);
        $acl->method('check')->willReturn(true);

        $loader = new StatsLoader(
            $entityManager,
            $acl,
            $this->createMock(ConfigDataProvider::class),
            new StageListProvider($metadata),
        );

        $loader->process($campaign, new Params());

        $this->assertInstanceOf(Select::class, $captured);

        return $captured;
    }
}
