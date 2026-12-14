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

namespace tests\integration\Espo\Actions;

use Espo\Core\MassAction\Actions\MassDelete;
use Espo\Core\MassAction\Params;
use Espo\Core\MassAction\Service;
use Espo\Core\MassAction\ServiceParams;
use Espo\Entities\Email;
use Espo\Entities\EmailFolder;
use tests\integration\Core\BaseTestCase;

class MassDeleteTest extends BaseTestCase
{
    /**
     * @noinspection PhpUnhandledExceptionInspection
     */
    public function testMassRemoveInFolderWithFilter(): void
    {
        $user = $this->createUser([
            'userName' => 'admin-test',
            'type' => 'admin',
        ]);

        $em = $this->getEntityManager();

        $folder = $em->createEntity(EmailFolder::ENTITY_TYPE, [
            'name' => 'Folder 1',
            'assignedUserId' => $user->getId(),
        ]);

        $otherFolder = $em->createEntity(EmailFolder::ENTITY_TYPE, [
            'name' => 'Folder 2',
            'assignedUserId' => $user->getId(),
        ]);

        $createEmail = function (string $subject, ?string $folderId) use ($em, $user): Email {
            $email = $em->getRDBRepositoryByClass(Email::class)->getNew();

            $email
                ->setSubject($subject)
                ->setStatus(Email::STATUS_ARCHIVED);

            $em->saveEntity($email);

            $em->getRelation($email, Email::LINK_USERS)
                ->relateById($user->getId(), [
                    Email::USERS_COLUMN_FOLDER_ID => $folderId,
                ]);

            return $email;
        };

        // Matches both the folder and the filter.
        $email1 = $createEmail('Match', $folder->getId());
        $email2 = $createEmail('Match', $folder->getId());
        // In the folder, but does not match the filter.
        $email3 = $createEmail('Other', $folder->getId());
        // Matches the filter, but in another folder.
        $email4 = $createEmail('Match', $otherFolder->getId());
        // Matches the filter, but in the inbox.
        $email5 = $createEmail('Match', null);

        $this->authenticate('admin-test');

        $service = $this->getInjectableFactory()->create(Service::class);

        /** @noinspection PhpParamsInspection */
        $params = Params::fromRaw([
            'entityType' => Email::ENTITY_TYPE,
            'where' => [
                [
                    'type' => 'inFolder',
                    'attribute' => 'folderId',
                    'value' => $folder->getId(),
                ],
                [
                    'type' => 'equals',
                    'attribute' => 'name',
                    'value' => 'Match',
                ],
            ],
        ]);

        $serviceResult = $service->process(
            entityType: Email::ENTITY_TYPE,
            action: MassDelete::NAME,
            serviceParams: ServiceParams::create($params),
            data: (object) [],
        );

        $result = $serviceResult->getResult();

        $this->assertNotNull($result);
        $this->assertEquals(2, $result->getCount());

        $removedIds = [$email1->getId(), $email2->getId()];
        $keptIds = [$email3->getId(), $email4->getId(), $email5->getId()];

        foreach ($removedIds as $id) {
            $this->assertNull($em->getEntityById(Email::ENTITY_TYPE, $id));
        }

        foreach ($keptIds as $id) {
            $this->assertNotNull($em->getEntityById(Email::ENTITY_TYPE, $id));
        }
    }
}
