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


namespace Espo\Tools\EmailAccount\Api;

use Espo\Core\Api\Action;
use Espo\Core\Api\Request;
use Espo\Core\Api\Response;
use Espo\Core\Api\ResponseComposer;
use Espo\Core\Exceptions\BadRequest;
use Espo\Core\Mail\Account\GroupAccount\Service as GroupAccountService;
use Espo\Core\Mail\Account\PersonalAccount\Service as PersonalAccountService;
use Espo\Entities\EmailAccount;
use Espo\Entities\InboundEmail;
use Espo\Tools\EmailAccount\ConnectionRequestHelper;

/**
 * Lists IMAP folders of a personal (EmailAccount) or group (InboundEmail) account.
 * A POST request, as connection parameters may include a password.
 *
 * @noinspection PhpUnused
 */
class PostListFolders implements Action
{
    public function __construct(
        private ConnectionRequestHelper $helper,
        private PersonalAccountService $personalAccountService,
        private GroupAccountService $groupAccountService,
    ) {}

    public function process(Request $request): Response
    {
        $entityType = $this->helper->getEntityType($request);
        $params = $this->helper->getParams($entityType, $request->getParsedBody());

        if ($entityType === EmailAccount::ENTITY_TYPE) {
            $list = $this->personalAccountService->getFolderList($params);
        } else if ($entityType === InboundEmail::ENTITY_TYPE) {
            $list = $this->groupAccountService->getFolderList($params);
        } else {
            throw new BadRequest();
        }

        return ResponseComposer::json($list);
    }
}
