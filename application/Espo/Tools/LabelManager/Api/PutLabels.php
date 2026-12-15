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


namespace Espo\Tools\LabelManager\Api;

use Espo\Core\Api\Action;
use Espo\Core\Api\Request;
use Espo\Core\Api\Response;
use Espo\Core\Api\ResponseComposer;
use Espo\Core\DataManager;
use Espo\Core\Exceptions\BadRequest;
use Espo\Core\Exceptions\Forbidden;
use Espo\Entities\User;
use Espo\Tools\LabelManager\LabelManager;
use Espo\Tools\LabelManager\ParamsValidator;

/**
 * Saves labels of a scope in a language. Only the passed labels are changed.
 * Returns the updated labels.
 *
 * @noinspection PhpUnused
 */
class PutLabels implements Action
{
    public function __construct(
        private User $user,
        private LabelManager $labelManager,
        private ParamsValidator $paramsValidator,
        private DataManager $dataManager,
    ) {}

    public function process(Request $request): Response
    {
        if (!$this->user->isEffectiveAdmin()) {
            throw new Forbidden();
        }

        $language = $request->getRouteParam('language') ?? throw new BadRequest("No language.");
        $scope = $request->getRouteParam('scope') ?? throw new BadRequest("No scope.");

        $this->paramsValidator->validate($language, $scope);

        /** @var array<string, string> $labels */
        $labels = get_object_vars($request->getParsedBody());

        $result = $this->labelManager->saveLabels($language, $scope, $labels);

        $this->dataManager->clearCache();

        return ResponseComposer::json($result);
    }
}
