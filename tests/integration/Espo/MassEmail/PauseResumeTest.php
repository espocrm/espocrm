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

namespace tests\integration\Espo\MassEmail;

use Espo\Core\Name\Field;
use Espo\Core\Record\ServiceContainer;
use Espo\Core\Record\UpdateParams;
use Espo\Modules\Crm\Entities\EmailQueueItem;
use Espo\Modules\Crm\Entities\MassEmail;
use tests\integration\Core\BaseTestCase;

class PauseResumeTest extends BaseTestCase
{
    public function testPause(): void
    {
        $em = $this->getEntityManager();

        $massEmail1 = $em->createEntity(MassEmail::ENTITY_TYPE, [
            Field::NAME => 'In Process',
            MassEmail::FIELD_STATUS => MassEmail::STATUS_IN_PROCESS,
        ]);

        $massEmail2 = $em->createEntity(MassEmail::ENTITY_TYPE, [
            Field::NAME => 'Complete',
            MassEmail::FIELD_STATUS => MassEmail::STATUS_COMPLETE,
        ]);

        $this->assertEquals(
            MassEmail::STATUS_PAUSED,
            $this->setStatus($massEmail1->getId(), MassEmail::STATUS_PAUSED)
        );

        // Not in process. The actual status is kept and returned.
        $this->assertEquals(
            MassEmail::STATUS_COMPLETE,
            $this->setStatus($massEmail2->getId(), MassEmail::STATUS_PAUSED)
        );
    }

    public function testResume(): void
    {
        $em = $this->getEntityManager();

        $massEmail1 = $em->createEntity(MassEmail::ENTITY_TYPE, [
            Field::NAME => 'Items left',
            MassEmail::FIELD_STATUS => MassEmail::STATUS_PAUSED,
        ]);

        $massEmail2 = $em->createEntity(MassEmail::ENTITY_TYPE, [
            Field::NAME => 'No items left',
            MassEmail::FIELD_STATUS => MassEmail::STATUS_PAUSED,
        ]);

        $this->createQueueItem($massEmail1->getId(), EmailQueueItem::STATUS_PENDING);
        $this->createQueueItem($massEmail2->getId(), EmailQueueItem::STATUS_SENT);
        // Test items are not counted.
        $this->createQueueItem($massEmail2->getId(), EmailQueueItem::STATUS_PENDING, true);

        $this->assertEquals(
            MassEmail::STATUS_IN_PROCESS,
            $this->setStatus($massEmail1->getId(), MassEmail::STATUS_IN_PROCESS)
        );

        $this->assertEquals(
            MassEmail::STATUS_COMPLETE,
            $this->setStatus($massEmail2->getId(), MassEmail::STATUS_IN_PROCESS)
        );
    }

    /**
     * Updates via the record service, as the frontend does. Returns the status from the result.
     */
    private function setStatus(string $id, string $status): ?string
    {
        $service = $this->getContainer()
            ->getByClass(ServiceContainer::class)
            ->getByClass(MassEmail::class);

        /** @noinspection PhpUnhandledExceptionInspection */
        $massEmail = $service->update($id, (object) ['status' => $status], UpdateParams::create());

        $this->assertEquals(
            $massEmail->getEntity()->getStatus(),
            $this->getEntityManager()->getRDBRepositoryByClass(MassEmail::class)->getById($id)?->getStatus()
        );

        return $massEmail->getEntity()->getStatus();
    }

    private function createQueueItem(string $massEmailId, string $status, bool $isTest = false): void
    {
        $this->getEntityManager()->createEntity(EmailQueueItem::ENTITY_TYPE, [
            EmailQueueItem::ATTR_MASS_EMAIL_ID => $massEmailId,
            EmailQueueItem::FIELD_STATUS => $status,
            EmailQueueItem::FIELD_IS_TEST => $isTest,
            'targetType' => 'Lead',
            'targetId' => 'dummy-id',
        ]);
    }
}
