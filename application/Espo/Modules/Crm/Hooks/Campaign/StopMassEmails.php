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

namespace Espo\Modules\Crm\Hooks\Campaign;

use Espo\Core\Hook\Hook\AfterRemove;
use Espo\Modules\Crm\Entities\Campaign;
use Espo\Modules\Crm\Entities\MassEmail;
use Espo\ORM\Entity;
use Espo\ORM\EntityManager;
use Espo\ORM\Repository\Option\RemoveOptions;
use Exception;

/**
 * @implements AfterRemove<Campaign>
 */
class StopMassEmails implements AfterRemove
{
    private const array ACTIVE_STATUS_LIST = [
        MassEmail::STATUS_PENDING,
        MassEmail::STATUS_IN_PROCESS,
    ];

    public function __construct(
        private EntityManager $entityManager,
    ) {}

    public function afterRemove(Entity $entity, RemoveOptions $options): void
    {
        $massEmails = $this->getActiveMassEmails($entity);

        foreach ($massEmails as $massEmail) {
            $this->processMassEmail($massEmail);
        }
    }

    private function processMassEmail(MassEmail $massEmail): void
    {
        try {
            $this->entityManager->refreshEntity($massEmail);
        } catch (Exception) {
            return;
        }

        if (!in_array($massEmail->getStatus(), self::ACTIVE_STATUS_LIST)) {
            return;
        }

        $status = $massEmail->getStatus() === MassEmail::STATUS_IN_PROCESS ?
            MassEmail::STATUS_PAUSED :
            MassEmail::STATUS_DRAFT;

        $massEmail->setStatus($status);

        $this->entityManager->saveEntity($massEmail);
    }

    /**
     * @return iterable<MassEmail>
     */
    private function getActiveMassEmails(Campaign|Entity $entity): iterable
    {
        return $this->entityManager
            ->getRDBRepositoryByClass(MassEmail::class)
            ->sth()
            ->where([
                MassEmail::ATTR_CAMPAIGN_ID => $entity->getId(),
                MassEmail::FIELD_STATUS => self::ACTIVE_STATUS_LIST,
            ])
            ->find();
    }
}
