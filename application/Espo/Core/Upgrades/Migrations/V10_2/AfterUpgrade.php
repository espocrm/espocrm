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

namespace Espo\Core\Upgrades\Migrations\V10_2;

use Espo\Core\Name\Field;
use Espo\Core\Upgrades\Migration\Script;
use Espo\Core\Upgrades\Util\CanonicalNameUtil;
use Espo\Core\Utils\File\Permission;
use Espo\Core\Utils\SystemUser;
use Espo\Entities\Email;
use Espo\Entities\Extension;
use Espo\ORM\EntityManager;
use Espo\ORM\Query\UpdateBuilder;

class AfterUpgrade implements Script
{
    private const string EXTENSION_FIELD_CANONICAL_NAME = 'canonicalName';

    private const string EMAIL_FIELD_IS_IMPORTED = 'isImported';

    public function __construct(
        private EntityManager $entityManager,
        private SystemUser $systemUser,
        private Permission $permission,
    ) {}

    public function run(): void
    {
        $this->updateExtensions();
        $this->updateEmails();
        $this->setFilePermissions();
    }

    private function updateEmails(): void
    {
        $query = UpdateBuilder::create()
            ->in(Email::ENTITY_TYPE)
            ->set([self::EMAIL_FIELD_IS_IMPORTED => true])
            ->where([
                Email::FIELD_STATUS => Email::STATUS_ARCHIVED,
                Field::CREATED_BY . 'Id' => $this->systemUser->getId(),
            ])
            ->build();

        $this->entityManager->getQueryExecutor()->execute($query);
    }

    private function updateExtensions(): void
    {
        $extensions = $this->entityManager
            ->getRDBRepositoryByClass(Extension::class)
            ->where([
                self::EXTENSION_FIELD_CANONICAL_NAME => null,
            ])
            ->find();

        foreach ($extensions as $extension) {
            $canonicalName = CanonicalNameUtil::toCanonicalName($extension->getName());

            $extension->set(self::EXTENSION_FIELD_CANONICAL_NAME, $canonicalName);

            $this->entityManager->saveEntity($extension);
        }
    }

    private function setFilePermissions(): void
    {
        $this->permission->chmod('bin/instance', '0754');
    }
}
