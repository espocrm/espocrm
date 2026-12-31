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


namespace Espo\Tools\FieldManager\Api;

use Espo\Core\Api\Action;
use Espo\Core\Api\Request;
use Espo\Core\Api\Response;
use Espo\Core\Api\ResponseComposer;
use Espo\Core\DataManager;
use Espo\Core\Exceptions\BadRequest;
use Espo\Core\Exceptions\Error;
use Espo\Core\Exceptions\Forbidden;
use Espo\Entities\User;
use Espo\Tools\FieldManager\FieldManager;
use Espo\Tools\FieldManager\RequestParamsFetcher;

/**
 * Creates a field.
 *
 * @noinspection PhpUnused
 */
class Post implements Action
{
    public function __construct(
        private User $user,
        private FieldManager $fieldManager,
        private DataManager $dataManager,
        private RequestParamsFetcher $paramsFetcher,
    ) {}

    public function process(Request $request): Response
    {
        if (!$this->user->isEffectiveAdmin()) {
            throw new Forbidden();
        }

        $entityType = $request->getRouteParam('entityType') ?? throw new BadRequest("No entityType.");

        $data = $request->getParsedBody();

        $name = $data->name ?? null;

        if (!$name || !is_string($name)) {
            throw new BadRequest("No name.");
        }

        $params = $this->paramsFetcher->fetch($request);

        $name = $this->fieldManager->create($entityType, $name, $params);

        try {
            $this->dataManager->rebuild([$entityType]);
        } catch (Error $e) {
            $this->fieldManager->delete($entityType, $name);

            throw new Error($e->getMessage());
        }

        return ResponseComposer::json($this->fieldManager->read($entityType, $name));
    }
}
