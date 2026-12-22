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

namespace tests\integration\Espo\Campaign;

use Espo\Core\Exceptions\Conflict;
use Espo\Core\Record\DeleteParams;
use Espo\Core\Record\ServiceContainer;
use Espo\Modules\Crm\Entities\Campaign;
use Espo\Modules\Crm\Entities\MassEmail;
use tests\integration\Core\BaseTestCase;

class DeleteTest extends BaseTestCase
{
    public function testDeleteWithActiveMassEmails(): void
    {
        $em = $this->getEntityManager();

        $campaign = $em->createEntity(Campaign::ENTITY_TYPE, [
            'name' => 'Test',
            'type' => Campaign::TYPE_EMAIL,
        ]);

        $massEmailPending = $em->createEntity(MassEmail::ENTITY_TYPE, [
            'name' => 'Pending',
            'status' => MassEmail::STATUS_PENDING,
            'campaignId' => $campaign->getId(),
        ]);

        $massEmailInProcess = $em->createEntity(MassEmail::ENTITY_TYPE, [
            'name' => 'In Process',
            'status' => MassEmail::STATUS_IN_PROCESS,
            'campaignId' => $campaign->getId(),
        ]);

        $massEmailComplete = $em->createEntity(MassEmail::ENTITY_TYPE, [
            'name' => 'Complete',
            'status' => MassEmail::STATUS_COMPLETE,
            'campaignId' => $campaign->getId(),
        ]);

        $service = $this->getContainer()
            ->getByClass(ServiceContainer::class)
            ->getByClass(Campaign::class);

        $isThrown = false;

        try {
            /** @noinspection PhpUnhandledExceptionInspection */
            $service->delete($campaign->getId(), DeleteParams::create());
        } catch (Conflict) {
            $isThrown = true;
        }

        $this->assertTrue($isThrown);
        $this->assertNotNull($em->getEntityById(Campaign::ENTITY_TYPE, $campaign->getId()));

        $em->removeEntity($campaign);

        $massEmailPending = $em->getRDBRepositoryByClass(MassEmail::class)->getById($massEmailPending->getId());
        $massEmailInProcess = $em->getRDBRepositoryByClass(MassEmail::class)->getById($massEmailInProcess->getId());
        $massEmailComplete = $em->getRDBRepositoryByClass(MassEmail::class)->getById($massEmailComplete->getId());

        $this->assertEquals(MassEmail::STATUS_DRAFT, $massEmailPending?->getStatus());
        $this->assertEquals(MassEmail::STATUS_PAUSED, $massEmailInProcess?->getStatus());
        $this->assertEquals(MassEmail::STATUS_COMPLETE, $massEmailComplete?->getStatus());
    }
}
