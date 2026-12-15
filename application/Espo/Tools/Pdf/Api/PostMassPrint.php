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


namespace Espo\Tools\Pdf\Api;

use Espo\Core\Acl;
use Espo\Core\Api\Action;
use Espo\Core\Api\Request;
use Espo\Core\Api\Response;
use Espo\Core\Api\ResponseComposer;
use Espo\Core\Exceptions\BadRequest;
use Espo\Core\Exceptions\Forbidden;
use Espo\Entities\Template;
use Espo\Tools\Pdf\MassService;

/**
 * Prints multiple records to PDF with a template. Returns the ID of the generated file attachment.
 *
 * @noinspection PhpUnused
 */
class PostMassPrint implements Action
{
    public function __construct(
        private MassService $service,
        private Acl $acl,
    ) {}

    public function process(Request $request): Response
    {
        $data = $request->getParsedBody();

        $ids = $data->ids ?? null;
        $entityType = $data->entityType ?? null;
        $templateId = $data->templateId ?? null;

        if (!$ids || !is_array($ids)) {
            throw new BadRequest("No 'ids'.");
        }

        if (!$entityType || !is_string($entityType)) {
            throw new BadRequest("No 'entityType'.");
        }

        if (!$templateId || !is_string($templateId)) {
            throw new BadRequest("No 'templateId'.");
        }

        if (!$this->acl->checkScope(Template::ENTITY_TYPE)) {
            throw new Forbidden();
        }

        if (!$this->acl->checkScope($entityType)) {
            throw new Forbidden();
        }

        $id = $this->service->generate(
            entityType: $entityType,
            ids: $ids,
            templateId: $templateId,
        );

        return ResponseComposer::json(['id' => $id]);
    }
}
