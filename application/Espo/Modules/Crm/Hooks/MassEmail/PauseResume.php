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

namespace Espo\Modules\Crm\Hooks\MassEmail;

use Espo\Core\Hook\Hook\BeforeSave;
use Espo\Modules\Crm\Entities\EmailQueueItem;
use Espo\Modules\Crm\Entities\MassEmail;
use Espo\ORM\Entity;
use Espo\ORM\EntityManager;
use Espo\ORM\Name\Attribute;
use Espo\ORM\Repository\Option\SaveOptions;

/**
 * @implements BeforeSave<MassEmail>
 */
class PauseResume implements BeforeSave
{
    public function __construct(private EntityManager $entityManager) {}

    public function beforeSave(Entity $entity, SaveOptions $options): void
    {
        if ($entity->isNew() || !$entity->isAttributeChanged(MassEmail::FIELD_STATUS)) {
            return;
        }

        $this->processPause($entity);
        $this->processResume($entity);
    }

    private function processPause(MassEmail $entity): void
    {
        if ($entity->getStatus() !== MassEmail::STATUS_PAUSED) {
            return;
        }

        $fetchedStatus = $entity->getFetched(MassEmail::FIELD_STATUS);

        if ($fetchedStatus === MassEmail::STATUS_IN_PROCESS) {
            return;
        }

        $entity->set(MassEmail::FIELD_STATUS, $fetchedStatus);
    }

    private function processResume(MassEmail $entity): void
    {
        if (
            $entity->getStatus() !== MassEmail::STATUS_IN_PROCESS ||
            $entity->getFetched(MassEmail::FIELD_STATUS) !== MassEmail::STATUS_PAUSED
        ) {
            return;
        }

        if ($this->hasItemsLeft($entity)) {
            return;
        }

        $entity->setStatus(MassEmail::STATUS_COMPLETE);
    }

    private function hasItemsLeft(MassEmail $massEmail): bool
    {
        $item = $this->entityManager
            ->getRDBRepositoryByClass(EmailQueueItem::class)
            ->select([Attribute::ID])
            ->where([
                EmailQueueItem::FIELD_STATUS => [
                    EmailQueueItem::STATUS_PENDING,
                    EmailQueueItem::STATUS_SENDING,
                ],
                EmailQueueItem::ATTR_MASS_EMAIL_ID => $massEmail->getId(),
                EmailQueueItem::FIELD_IS_TEST => false,
            ])
            ->findOne();

        return $item !== null;
    }
}
