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


namespace Espo\Modules\Crm\Tools\Meeting\MassAction;

use Espo\Core\Acl;
use Espo\Core\Acl\Table;
use Espo\Core\Exceptions\BadRequest;
use Espo\Core\Exceptions\Error;
use Espo\Core\Exceptions\Forbidden;
use Espo\Core\MassAction\Params;
use Espo\Core\MassAction\QueryBuilder;
use Espo\Core\MassAction\Result;
use Espo\Core\Utils\Metadata;
use Espo\Modules\Crm\Entities\Meeting;
use Espo\ORM\EntityManager;

class SetHeldNotHeldProcessor
{
    public function __construct(
        private QueryBuilder $queryBuilder,
        private EntityManager $entityManager,
        private Acl $acl,
        private Metadata $metadata,
    ) {}

    /**
     * @throws BadRequest
     * @throws Forbidden
     * @throws Error
     */
    public function process(Params $params, bool $held): Result
    {
        $entityType = $params->getEntityType();
        $statusField = Meeting::FIELD_STATUS;

        /** @var string[] $completedStatusList */
        $completedStatusList = $this->metadata->get("scopes.$entityType.completedStatusList") ?? [];
        /** @var string[] $canceledStatusList */
        $canceledStatusList = $this->metadata->get("scopes.$entityType.canceledStatusList") ?? [];

        $status = $held ? ($completedStatusList[0] ?? null) : ($canceledStatusList[0] ?? null);

        if (!$status) {
            throw new Error("No status for '$entityType'.");
        }

        if (!$this->acl->checkScope($entityType, Table::ACTION_EDIT)) {
            throw new Forbidden();
        }

        if (!$this->acl->checkField($entityType, $statusField, Table::ACTION_EDIT)) {
            throw new Forbidden("No edit access to '$statusField' field.");
        }

        $query = $this->queryBuilder->build($params);

        $collection = $this->entityManager
            ->getRDBRepository($entityType)
            ->clone($query)
            ->where([$statusField . '!=' => [...$completedStatusList, ...$canceledStatusList]])
            ->sth()
            ->find();

        $ids = [];

        foreach ($collection as $entity) {
            if (!$this->acl->checkEntityEdit($entity)) {
                continue;
            }

            $entity->set($statusField, $status);

            $this->entityManager->saveEntity($entity);

            $ids[] = $entity->getId();
        }

        return new Result(count($ids), $ids);
    }
}
