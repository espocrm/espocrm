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


namespace Espo\Tools\LinkManager\Api;

use Espo\Core\Api\Action;
use Espo\Core\Api\Request;
use Espo\Core\Api\Response;
use Espo\Core\Api\ResponseComposer;
use Espo\Core\Exceptions\BadRequest;
use Espo\Core\Exceptions\Forbidden;
use Espo\Entities\User;
use Espo\Tools\LinkManager\LinkManager;

/**
 * Creates a link.
 *
 * @noinspection PhpUnused
 */
class Post implements Action
{
    /** @var string[] */
    private const array OPTIONAL_PARAM_LIST = [
        'linkMultipleField',
        'linkMultipleFieldForeign',
        'audited',
        'auditedForeign',
        'parentEntityTypeList',
        'foreignLinkEntityTypeList',
        'layout',
        'layoutForeign',
        'selectFilter',
        'selectFilterForeign',
    ];

    public function __construct(
        private User $user,
        private LinkManager $linkManager,
    ) {}

    public function process(Request $request): Response
    {
        if (!$this->user->isEffectiveAdmin()) {
            throw new Forbidden();
        }

        $entityType = $request->getRouteParam('entityType') ?? throw new BadRequest("No entityType.");

        $data = get_object_vars($request->getParsedBody());

        $params = [
            'entity' => htmlspecialchars($entityType),
        ];

        foreach (['link', 'linkForeign', 'label', 'linkType'] as $item) {
            if (empty($data[$item])) {
                throw new BadRequest("No $item.");
            }

            $params[$item] = htmlspecialchars($data[$item]);
        }

        foreach (['entityForeign', 'relationName', 'labelForeign'] as $item) {
            $params[$item] = $data[$item] ?? null;

            if (is_string($params[$item])) {
                $params[$item] = htmlspecialchars($params[$item]);
            }
        }

        $params['labelForeign'] = $params['labelForeign'] ?? $params['linkForeign'];

        foreach (self::OPTIONAL_PARAM_LIST as $item) {
            if (array_key_exists($item, $data)) {
                $params[$item] = $data[$item];
            }
        }

        /** @var array{
         *     linkType: string,
         *     entity: string,
         *     link: string,
         *     entityForeign: string,
         *     linkForeign: string,
         *     label: string,
         *     labelForeign: string,
         *     relationName?: ?string,
         *     linkMultipleField?: bool,
         *     linkMultipleFieldForeign?: bool,
         *     audited?: bool,
         *     auditedForeign?: bool,
         *     layout?: string,
         *     layoutForeign?: string,
         *     selectFilter?: string,
         *     selectFilterForeign?: string,
         * } $params
         */

        $this->linkManager->create($params);

        return ResponseComposer::json(true);
    }
}
