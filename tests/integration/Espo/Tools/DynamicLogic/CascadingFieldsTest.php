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

namespace tests\integration\Espo\Tools\DynamicLogic;

use Espo\Core\Exceptions\BadRequest;
use Espo\Core\Record\CreateParams;
use Espo\Core\Record\ServiceContainer;
use Espo\Modules\Crm\Entities\Account;
use Espo\Modules\Crm\Entities\Contact;
use Espo\Tools\EntityManager\EntityTypeManager;
use Espo\Tools\FieldManager\FieldManager;
use Espo\Tools\FieldManager\FieldParams;
use Espo\Tools\LinkManager\LinkCreateParams;
use Espo\Tools\LinkManager\LinkManager;
use Espo\Tools\LinkManager\RelationshipType;
use tests\integration\Core\BaseTestCase;

class CascadingFieldsTest extends BaseTestCase
{
    /**
     * @noinspection PhpUnhandledExceptionInspection
     */
    public function testLinkMultiple(): void
    {
        $emTool = $this->getInjectableFactory()->create(EntityTypeManager::class);
        $lmTool = $this->getInjectableFactory()->create(LinkManager::class);
        $fmTool = $this->getInjectableFactory()->create(FieldManager::class);

        $emTool->create('MyTest', 'Base');

        $params = new LinkCreateParams(
            link: 'accounts',
            foreignLink: 'tests',
            type: RelationshipType::manyToMany,
            entityType: 'CMyTest',
            foreignEntityType: Account::ENTITY_TYPE,
            label: 'Account',
            foreignLabel: 'Test',
            relationName: 'testAccount',
            linkMultipleField: true,
            foreignLinkMultipleField: true,
        );

        $lmTool->create($params);

        $params = new LinkCreateParams(
            link: 'contacts',
            foreignLink: 'tests',
            type: RelationshipType::manyToMany,
            entityType: 'CMyTest',
            foreignEntityType: Contact::ENTITY_TYPE,
            label: 'Contact',
            foreignLabel: 'Test',
            relationName: 'testContact',
            linkMultipleField: true,
            foreignLinkMultipleField: true,
        );

        $lmTool->create($params);

        $params = FieldParams::create()
            ->withDynamicLogicCascading((object) [
                'items' => [
                    (object) [
                        'localField' => 'accounts',
                        'foreignField' => 'accounts',
                        'matchRequired' => true,
                    ]
                ]
            ]);

        $fmTool->update('CMyTest', 'contacts', $params);

        $this->reCreateApplication();

        $em = $this->getEntityManager();

        $a1 = $em->createEntity(Account::ENTITY_TYPE);
        $a2 = $em->createEntity(Account::ENTITY_TYPE);

        $c1A12 = $em->createEntity(Contact::ENTITY_TYPE, [
            'accountsIds' => [$a1->getId(), $a2->getId()],
            'accountId' => $a1->getId(),
        ]);

        $c2A1 = $em->createEntity(Contact::ENTITY_TYPE, [
            'accountsIds' => [$a1->getId()],
            'accountId' => $a1->getId(),
        ]);

        $service = $this->getContainer()->getByClass(ServiceContainer::class)->get('CMyTest');

        //

        $service->create((object) [
            'name' => 't1',
            'accountsIds' => [$a1->getId()],
            'contactsIds' => [$c2A1->getId()],
        ], CreateParams::create());

        //

        $service->create((object) [
            'name' => 't1',
            'accountsIds' => [$a1->getId(), $a2->getId()],
            'contactsIds' => [$c1A12->getId()],
        ], CreateParams::create());

        //

        $thrown = false;

        try {
            $service->create((object) [
                'name' => 't1',
                'accountsIds' => [$a1->getId(), $a2->getId()],
                'contactsIds' => [$c2A1->getId()],
            ], CreateParams::create());
        } catch (BadRequest) {
            $thrown = true;
        }

        $this->assertTrue($thrown);
    }

    /**
     * @noinspection PhpUnhandledExceptionInspection
     */
    public function testLink(): void
    {
        $emTool = $this->getInjectableFactory()->create(EntityTypeManager::class);
        $lmTool = $this->getInjectableFactory()->create(LinkManager::class);
        $fmTool = $this->getInjectableFactory()->create(FieldManager::class);

        $emTool->create('MyTest', 'Base');

        $params = new LinkCreateParams(
            link: 'account',
            foreignLink: 'tests',
            type: RelationshipType::manyToOne,
            entityType: 'CMyTest',
            foreignEntityType: Account::ENTITY_TYPE,
            label: 'Account',
            foreignLabel: 'Test',
            linkMultipleField: true,
            foreignLinkMultipleField: true,
        );

        $lmTool->create($params);

        $params = new LinkCreateParams(
            link: 'contact',
            foreignLink: 'tests',
            type: RelationshipType::manyToOne,
            entityType: 'CMyTest',
            foreignEntityType: Contact::ENTITY_TYPE,
            label: 'Contact',
            foreignLabel: 'Test',
            linkMultipleField: true,
            foreignLinkMultipleField: true,
        );

        $lmTool->create($params);

        $params = FieldParams::create()
            ->withDynamicLogicCascading((object) [
                'items' => [
                    (object) [
                        'localField' => 'account',
                        'foreignField' => 'accounts',
                        'matchRequired' => true,
                    ]
                ]
            ]);

        $fmTool->update('CMyTest', 'contact', $params);

        $this->reCreateApplication();

        $em = $this->getEntityManager();

        $a1 = $em->createEntity(Account::ENTITY_TYPE);
        $a2 = $em->createEntity(Account::ENTITY_TYPE);

        $c1A12 = $em->createEntity(Contact::ENTITY_TYPE, [
            'accountsIds' => [$a1->getId(), $a2->getId()],
            'accountId' => $a1->getId(),
        ]);

        $c2A1 = $em->createEntity(Contact::ENTITY_TYPE, [
            'accountsIds' => [$a1->getId()],
            'accountId' => $a1->getId(),
        ]);

        $service = $this->getContainer()->getByClass(ServiceContainer::class)->get('CMyTest');

        //

        $service->create((object) [
            'name' => 't1',
            'accountId' => $a1->getId(),
            'contactId' => $c2A1->getId(),
        ], CreateParams::create());

        //

        $service->create((object) [
            'name' => 't1',
            'accountId' => $a2->getId(),
            'contactId' => $c1A12->getId(),
        ], CreateParams::create());

        //

        $thrown = false;

        try {
            $service->create((object) [
                'name' => 't1',
                'accountId' => $a2->getId(),
                'contactId' => $c2A1->getId(),
            ], CreateParams::create());
        } catch (BadRequest) {
            $thrown = true;
        }

        $this->assertTrue($thrown);
    }
}
