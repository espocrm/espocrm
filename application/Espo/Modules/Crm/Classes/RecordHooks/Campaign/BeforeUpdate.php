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

namespace Espo\Modules\Crm\Classes\RecordHooks\Campaign;

use Espo\Core\Exceptions\Error\Body;
use Espo\Core\Exceptions\Forbidden;
use Espo\Core\Record\Hook\SaveHook;
use Espo\Modules\Crm\Entities\Campaign;
use Espo\Modules\Crm\Entities\MassEmail;
use Espo\ORM\Entity;
use Espo\ORM\EntityManager;

/**
 * @implements SaveHook<Campaign>
 */
class BeforeUpdate implements SaveHook
{
    public function __construct(
        private EntityManager $entityManager,
    ) {}

    public function process(Entity $entity): void
    {
        $this->checkType($entity);
    }

    /**
     * @throws Forbidden
     */
    private function checkType(Campaign $entity): void
    {
        if (!$entity->isAttributeChanged(Campaign::FIELD_TYPE)) {
            return;
        }

        $massEmail = $this->entityManager
            ->getRDBRepositoryByClass(MassEmail::class)
            ->where([
                MassEmail::ATTR_CAMPAIGN_ID => $entity->getId(),
                MassEmail::FIELD_STATUS => [
                    MassEmail::STATUS_COMPLETE,
                    MassEmail::STATUS_IN_PROCESS,
                    MassEmail::STATUS_PAUSED,
                    MassEmail::STATUS_FAILED,
                ],
            ])
            ->findOne();

        if ($massEmail) {
            $this->throwCannotChangeType();
        }

        $massEmail = $this->entityManager
            ->getRDBRepositoryByClass(MassEmail::class)
            ->where([
                MassEmail::ATTR_CAMPAIGN_ID => $entity->getId(),
            ])
            ->findOne();

        if (!$massEmail) {
            return;
        }

        $emailTypes = [
            Campaign::TYPE_EMAIL,
            Campaign::TYPE_NEWSLETTER,
            Campaign::TYPE_INFORMATIONAL_EMAIL,
        ];

        if (
            !in_array($entity->getType(), $emailTypes) &&
            in_array($entity->getFetched(Campaign::FIELD_TYPE), $emailTypes)
        ) {
            $this->throwCannotChangeType();
        }
    }

    /**
     * @throws Forbidden
     */
    private function throwCannotChangeType(): never
    {
        throw Forbidden::createWithBody(
            'Cannot change type.',
            Body::create()->withMessageTranslation('cannotChangeType', Campaign::ENTITY_TYPE)
        );
    }
}
