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

namespace tests\unit\Espo\Modules\Crm\Classes\RecordHooks\Opportunity;

use Espo\Core\Name\Field;
use Espo\Core\Utils\Metadata;
use Espo\Modules\Crm\Classes\RecordHooks\Opportunity\BeforeUpdate;
use Espo\Modules\Crm\Entities\Opportunity;
use PHPUnit\Framework\TestCase;

class BeforeUpdateTest extends TestCase
{
    private BeforeUpdate $hook;

    protected function setUp(): void
    {
        $probabilityMap = [
            'Prospecting' => 10,
            'Qualification' => 20,
        ];

        $metadata = $this->createMock(Metadata::class);

        $metadata
            ->method('get')
            ->willReturnCallback(function (string $key) use ($probabilityMap) {
                $prefix = 'entityDefs.Opportunity.fields.stage.probabilityMap.';

                if (!str_starts_with($key, $prefix)) {
                    return null;
                }

                return $probabilityMap[substr($key, strlen($prefix))] ?? null;
            });

        $this->hook = new BeforeUpdate($metadata);
    }

    /**
     * An existing opportunity as loaded from the database.
     */
    private function createFetchedOpportunity(string $stage, ?int $probability): Opportunity
    {
        $entity = new Opportunity(Opportunity::ENTITY_TYPE, [
            'attributes' => [
                'id' => ['type' => 'id'],
                'name' => ['type' => 'varchar'],
                'stage' => ['type' => 'varchar'],
                'probability' => ['type' => 'int'],
            ],
        ]);

        $entity->setMultiple([
            'id' => 'test-id',
            'name' => 'Test',
            'stage' => $stage,
            'probability' => $probability,
        ]);

        $entity->setAsFetched();

        return $entity;
    }

    /**
     * @noinspection PhpUnhandledExceptionInspection
     */
    public function testUnrelatedFieldUpdateKeepsCustomProbability(): void
    {
        $entity = $this->createFetchedOpportunity('Prospecting', 35);

        $entity->setMultiple([Field::NAME => 'Renamed']);

        $this->hook->process($entity);

        $this->assertSame(35, $entity->getProbability());
        $this->assertFalse($entity->isAttributeChanged('probability'));
    }

    /**
     * @noinspection PhpUnhandledExceptionInspection
     */
    public function testStageChangeWithoutProbabilitySetsFromMap(): void
    {
        $entity = $this->createFetchedOpportunity('Prospecting', 35);

        $entity->setMultiple([Opportunity::FIELD_STAGE => 'Qualification']);

        $this->hook->process($entity);

        $this->assertSame(20, $entity->getProbability());
    }

    /**
     * @noinspection PhpUnhandledExceptionInspection
     */
    public function testStageChangeWithProbabilityKeepsProbability(): void
    {
        $entity = $this->createFetchedOpportunity('Prospecting', 35);

        $entity->setMultiple([Opportunity::FIELD_STAGE => 'Qualification', 'probability' => 45]);

        $this->hook->process($entity);

        $this->assertSame(45, $entity->getProbability());
    }

    /**
     * @noinspection PhpUnhandledExceptionInspection
     */
    public function testEmptiedProbabilitySetsFromMap(): void
    {
        $entity = $this->createFetchedOpportunity('Prospecting', 35);

        $entity->setMultiple(['probability' => null]);

        $this->hook->process($entity);

        $this->assertSame(10, $entity->getProbability());
    }

    /**
     * @noinspection PhpUnhandledExceptionInspection
     */
    public function testEmptyStoredProbabilitySetsFromMap(): void
    {
        $entity = $this->createFetchedOpportunity('Prospecting', null);

        $entity->setMultiple(['name' => 'Renamed']);

        $this->hook->process($entity);

        $this->assertSame(10, $entity->getProbability());
    }
}
