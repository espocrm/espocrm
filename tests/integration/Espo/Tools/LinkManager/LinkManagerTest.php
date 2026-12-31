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

use Espo\Modules\Crm\Entities\Account;
use Espo\Tools\LinkManager\LinkManager;
use Espo\Tools\LinkManager\LinkUpdateParams;
use tests\integration\Core\BaseTestCase;

class LinkManagerTest extends BaseTestCase
{
    /**
     * @noinspection PhpUnhandledExceptionInspection
     */
    public function testUpdateParams(): void
    {
        $linkManager = $this->getInjectableFactory()->create(LinkManager::class);

        $params = new LinkUpdateParams(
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
        $params = new LinkUpdateParams(readOnly: false);

        $linkManager->updateParams(Account::ENTITY_TYPE, 'opportunities', $params);

        $params = new LinkUpdateParams(cascadeRemoval: false);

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
