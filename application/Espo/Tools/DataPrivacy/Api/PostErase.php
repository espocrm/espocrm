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


namespace Espo\Tools\DataPrivacy\Api;

use Espo\Core\Acl;
use Espo\Core\Api\Action;
use Espo\Core\Api\Request;
use Espo\Core\Api\Response;
use Espo\Core\Api\ResponseComposer;
use Espo\Core\Exceptions\BadRequest;
use Espo\Core\Exceptions\Forbidden;
use Espo\Tools\DataPrivacy\Erasor;

/**
 * Erases personal data fields of a record.
 *
 * @noinspection PhpUnused
 */
class PostErase implements Action
{
    public function __construct(
        private Erasor $erasor,
        private Acl $acl,
    ) {}

    public function process(Request $request): Response
    {
        if ($this->acl->getPermissionLevel(Acl\Permission::DATA_PRIVACY) === Acl\Table::LEVEL_NO) {
            throw new Forbidden();
        }

        $entityType = $request->getRouteParam('entityType') ?? throw new BadRequest("No entityType.");
        $id = $request->getRouteParam('id') ?? throw new BadRequest("No id.");

        $fieldList = $request->getParsedBody()->fieldList ?? null;

        if (!$fieldList || !is_array($fieldList)) {
            throw new BadRequest("No fieldList.");
        }

        foreach ($fieldList as $field) {
            if (!is_string($field)) {
                throw new BadRequest("Bad fieldList.");
            }
        }

        /** @var string[] $fieldList */

        $this->erasor->erase($entityType, $id, $fieldList);

        return ResponseComposer::json(true);
    }
}
