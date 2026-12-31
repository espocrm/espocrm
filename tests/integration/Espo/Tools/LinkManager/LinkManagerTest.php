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

namespace tests\integration\Espo\Tools\LinkManager;

use Espo\Core\Utils\Language;
use Espo\Modules\Crm\Entities\Account;
use Espo\Modules\Crm\Entities\Contact;
use Espo\Tools\LinkManager\LinkManager;
use Espo\Tools\LinkManager\LinkUpdateParams;
use Espo\Tools\LinkManager\RelationUpdateParams;
use tests\integration\Core\BaseTestCase;

class LinkManagerTest extends BaseTestCase
{
    /**
     * @noinspection PhpUnhandledExceptionInspection
     */
    public function testUpdate(): void
    {
        $linkManager = $this->getInjectableFactory()->create(LinkManager::class);

        $emptyParams = LinkUpdateParams::create(
            entityType: Account::ENTITY_TYPE,
            link: 'contacts',
            foreignEntityType: Contact::ENTITY_TYPE,
            foreignLink: 'accounts',
        );

        $params = $emptyParams
            ->withLabel('Test Contacts')
            ->withAudited(true)
            ->withForeignAudited(true)
            ->withLayout('testLayout')
            ->withForeignLayout('testForeignLayout')
            ->withSelectFilter('testFilter')
            ->withForeignSelectFilter('testForeignFilter');

        $linkManager->update($params);

        // Null resets. Not set parameters are left unchanged.
        $params = $emptyParams
            ->withLayout(null)
            ->withForeignSelectFilter(null);

        $linkManager->update($params);

        $this->reCreateApplication(reuse: true);

        $metadata = $this->getMetadata();
        $language = $this->getContainer()->getByClass(Language::class);

        $this->assertEquals('Test Contacts', $language->get('Account.links.contacts'));

        $this->assertTrue($metadata->get('entityDefs.Account.links.contacts.audited'));
        $this->assertTrue($metadata->get('entityDefs.Contact.links.accounts.audited'));

        $panel = $metadata->get('clientDefs.Account.relationshipPanels.contacts');
        $foreignPanel = $metadata->get('clientDefs.Contact.relationshipPanels.accounts');

        $this->assertNull($panel['layout']);
        $this->assertEquals('testFilter', $panel['selectPrimaryFilterName']);

        $this->assertEquals('testForeignLayout', $foreignPanel['layout']);
        $this->assertNull($foreignPanel['selectPrimaryFilterName']);
    }

    /**
     * @noinspection PhpUnhandledExceptionInspection
     */
    public function testUpdateParams(): void
    {
        $linkManager = $this->getInjectableFactory()->create(LinkManager::class);

        $params = new RelationUpdateParams(
            readOnly: true,
            cascadeRemoval: true,
        );

        // One-to-many. Both parameters are supported.
        $linkManager->updateParams(Account::ENTITY_TYPE, 'opportunities', $params);

        // Many-to-many. Cascade removal is not supported.
        $linkManager->updateParams(Account::ENTITY_TYPE, 'contacts', $params);

        // One-to-one. Read-only is not supported.
        $linkManager->updateParams(Account::ENTITY_TYPE, 'originalLead', $params);

        // Not passed parameters are left unchanged.
        $params = new RelationUpdateParams(readOnly: false);

        $linkManager->updateParams(Account::ENTITY_TYPE, 'opportunities', $params);

        $params = new RelationUpdateParams(cascadeRemoval: false);

        $linkManager->updateParams(Account::ENTITY_TYPE, 'contacts', $params);

        $this->reCreateApplication(reuse: true);

        $metadata = $this->getMetadata();

        $this->assertFalse($metadata->get('entityDefs.Account.links.opportunities.readOnly'));
        $this->assertTrue($metadata->get('entityDefs.Account.links.opportunities.cascadeRemoval'));

        $this->assertTrue($metadata->get('entityDefs.Account.links.contacts.readOnly'));
        $this->assertNull($metadata->get('entityDefs.Account.links.contacts.cascadeRemoval'));

        $this->assertNull($metadata->get('entityDefs.Account.links.originalLead.readOnly'));
        $this->assertTrue($metadata->get('entityDefs.Account.links.originalLead.cascadeRemoval'));
    }
}
