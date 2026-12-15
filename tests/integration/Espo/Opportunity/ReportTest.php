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

namespace tests\integration\Espo\Opportunity;

use Espo\Core\Field\Date;
use Espo\Modules\Crm\Entities\Opportunity;
use Espo\Modules\Crm\Tools\Opportunity\Report\ByStage;
use Espo\Modules\Crm\Tools\Opportunity\Report\DateRange;
use Espo\Modules\Crm\Tools\Opportunity\Report\SalesByMonth;
use tests\integration\Core\BaseTestCase;

class ReportTest extends BaseTestCase
{
    /**
     * @noinspection PhpUnhandledExceptionInspection
     */
    public function testBetweenIncludesLastDay(): void
    {
        $this->createOpportunity(Opportunity::STAGE_CLOSED_WON, 1, '2025-12-31');
        $this->createOpportunity(Opportunity::STAGE_CLOSED_WON, 10, '2026-01-01');
        $this->createOpportunity(Opportunity::STAGE_CLOSED_WON, 100, '2026-03-30');
        $this->createOpportunity(Opportunity::STAGE_CLOSED_WON, 1000, '2026-03-31');
        $this->createOpportunity(Opportunity::STAGE_CLOSED_WON, 10000, '2026-04-01');

        $this->createOpportunity('Proposal', 2, '2025-12-31');
        $this->createOpportunity('Proposal', 20, '2026-01-01');
        $this->createOpportunity('Proposal', 2000, '2026-03-31');
        $this->createOpportunity('Proposal', 20000, '2026-04-01');

        $range = new DateRange(
            DateRange::TYPE_BETWEEN,
            Date::fromString('2026-01-01'),
            Date::fromString('2026-03-31')
        );

        $byMonth = $this->getInjectableFactory()
            ->create(SalesByMonth::class)
            ->run($range);

        $this->assertEquals([
            '2026-01' => 10,
            '2026-02' => 0,
            '2026-03' => 1100,
        ], $byMonth->dataMap);

        $byStage = $this->getInjectableFactory()
            ->create(ByStage::class)
            ->run($range);

        $this->assertEquals(2020, $byStage->Proposal);
    }

    private function createOpportunity(string $stage, float $amount, string $closeDate): void
    {
        $this->getEntityManager()->createEntity(Opportunity::ENTITY_TYPE, [
            'name' => 'Test',
            'stage' => $stage,
            'amount' => $amount,
            'amountCurrency' => 'USD',
            'closeDate' => $closeDate,
        ]);
    }
}
