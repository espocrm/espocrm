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

use Espo\Core\Exceptions\Forbidden;
use Espo\Core\Record\ServiceContainer;
use Espo\Core\Record\UpdateParams;
use Espo\Modules\Crm\Entities\Campaign;
use Espo\Modules\Crm\Entities\MassEmail;
use tests\integration\Core\BaseTestCase;

class ChangeTypeTest extends BaseTestCase
{
    public function testStartedMassEmailBlocksAnyTypeChange(): void
    {
        $em = $this->getEntityManager();

        $campaign1 = $em->createEntity(Campaign::ENTITY_TYPE, [
            'name' => 'Draft only',
            'type' => Campaign::TYPE_EMAIL,
        ]);

        $em->createEntity(MassEmail::ENTITY_TYPE, [
            'name' => 'Draft',
            'status' => MassEmail::STATUS_DRAFT,
            'campaignId' => $campaign1->getId(),
        ]);

        $campaign2 = $em->createEntity(Campaign::ENTITY_TYPE, [
            'name' => 'Complete',
            'type' => Campaign::TYPE_EMAIL,
        ]);

        $em->createEntity(MassEmail::ENTITY_TYPE, [
            'name' => 'Complete',
            'status' => MassEmail::STATUS_COMPLETE,
            'campaignId' => $campaign2->getId(),
        ]);

        $this->assertTrue($this->changeType($campaign1->getId(), Campaign::TYPE_NEWSLETTER));
        $this->assertFalse($this->changeType($campaign2->getId(), Campaign::TYPE_NEWSLETTER));
    }

    public function testDraftMassEmailBlocksChangeToNonEmailType(): void
    {
        $em = $this->getEntityManager();

        $campaign1 = $em->createEntity(Campaign::ENTITY_TYPE, [
            'name' => 'No mass emails',
            'type' => Campaign::TYPE_EMAIL,
        ]);

        $campaign2 = $em->createEntity(Campaign::ENTITY_TYPE, [
            'name' => 'Draft',
            'type' => Campaign::TYPE_EMAIL,
        ]);

        $em->createEntity(MassEmail::ENTITY_TYPE, [
            'name' => 'Draft',
            'status' => MassEmail::STATUS_DRAFT,
            'campaignId' => $campaign2->getId(),
        ]);

        $this->assertTrue($this->changeType($campaign1->getId(), 'Web'));
        $this->assertFalse($this->changeType($campaign2->getId(), 'Web'));
    }

    /**
     * Returns false if the change was forbidden.
     */
    private function changeType(string $id, string $type): bool
    {
        $service = $this->getContainer()
            ->getByClass(ServiceContainer::class)
            ->getByClass(Campaign::class);

        try {
            /** @noinspection PhpUnhandledExceptionInspection */
            $service->update($id, (object) ['type' => $type], UpdateParams::create());
        } catch (Forbidden) {
            return false;
        }

        return true;
    }
}
