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

namespace tests\integration\Espo\Email;

use Espo\Core\Acl\Table;
use Espo\Core\ORM\Repository\Option\SaveOption;
use Espo\Core\Select\SearchParams;
use Espo\Core\Select\SelectBuilderFactory;
use Espo\Core\Select\Where\Item;
use Espo\Entities\Email;
use Espo\Tools\Email\Folder;
use Espo\Tools\Email\InboxService;
use tests\integration\Core\BaseTestCase;

class DraftsFolderTest extends BaseTestCase
{
    public function testAssignedDrafts(): void
    {
        $roleData = [
            'data' => [
                Email::ENTITY_TYPE => [
                    'create' => Table::LEVEL_YES,
                    'read' => Table::LEVEL_ALL,
                    'edit' => Table::LEVEL_OWN,
                    'delete' => Table::LEVEL_OWN,
                ],
            ],
        ];

        $user = $this->createUser('test-1', $roleData);
        $otherUser = $this->createUser('test-2', $roleData);

        $this->createEmail('Own', Email::STATUS_DRAFT, $user->getId());
        $this->createEmail('Own, assigned to other', Email::STATUS_DRAFT, $user->getId(), $otherUser->getId());
        $this->createEmail('Assigned', Email::STATUS_DRAFT, $otherUser->getId(), $user->getId());
        $this->createEmail('Other', Email::STATUS_DRAFT, $otherUser->getId(), $otherUser->getId());
        $this->createEmail('Assigned, not draft', Email::STATUS_ARCHIVED, $otherUser->getId(), $user->getId());

        $this->auth('test-1');
        $this->reCreateApplication();

        $this->assertSame(
            ['Assigned', 'Own', 'Own, assigned to other'],
            $this->getDraftNameList()
        );

        $counts = $this->getInjectableFactory()
            ->create(InboxService::class)
            ->getFoldersNotReadCounts();

        $this->assertSame(3, $counts[Folder::DRAFTS]);
    }

    private function createEmail(
        string $subject,
        string $status,
        string $createdById,
        ?string $assignedUserId = null,
    ): void {

        $this->getEntityManager()->createEntity(Email::ENTITY_TYPE, [
            'subject' => $subject,
            'status' => $status,
            'assignedUserId' => $assignedUserId,
        ], [SaveOption::CREATED_BY_ID => $createdById]);
    }

    /**
     * @return string[]
     */
    private function getDraftNameList(): array
    {
        $query = $this->getInjectableFactory()
            ->create(SelectBuilderFactory::class)
            ->create()
            ->from(Email::ENTITY_TYPE)
            ->withStrictAccessControl()
            ->withSearchParams(
                SearchParams::create()->withWhere(
                    Item::fromRaw([
                        'type' => 'inFolder',
                        'attribute' => 'folderId',
                        'value' => Folder::DRAFTS,
                    ])
                )
            )
            ->build();

        $list = [];

        foreach ($this->getEntityManager()->getRDBRepositoryByClass(Email::class)->clone($query)->find() as $email) {
            $list[] = $email->getSubject() ?? '';
        }

        sort($list);

        return $list;
    }
}
