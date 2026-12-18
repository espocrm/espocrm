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

namespace Espo\EntryPoints;

use Espo\Core\Exceptions\BadRequest;
use Espo\Core\Field\DateTime;
use Espo\Core\Utils\DateTime\Clock;
use Espo\Entities\PasswordChangeRequest;
use Espo\Core\Utils\Client\ActionRenderer;
use Espo\Core\EntryPoint\EntryPoint;
use Espo\Core\EntryPoint\Traits\NoAuth;
use Espo\Core\Api\Request;
use Espo\Core\Api\Response;
use Espo\ORM\EntityManager;
use Espo\Tools\UserSecurity\Password\ConfigProvider;

/**
 * @noinspection PhpUnused
 */
class ChangePassword implements EntryPoint
{
    use NoAuth;

    public function __construct(
        private EntityManager $entityManager,
        private ActionRenderer $actionRenderer,
        private ConfigProvider $configProvider,
        private Clock $clock,
    ) {}

    public function run(Request $request, Response $response): void
    {
        $requestId = $request->getQueryParam('id');

        if (!$requestId) {
            throw new BadRequest("No request ID.");
        }

        $passwordChangeRequest = $this->entityManager
            ->getRDBRepositoryByClass(PasswordChangeRequest::class)
            ->where([
                PasswordChangeRequest::FIELD_REQUEST_ID => $requestId,
            ])
            ->findOne();

        $now = DateTime::fromDateTime($this->clock->now());

        if (
            $passwordChangeRequest &&
            $passwordChangeRequest->getExpiresAt() &&
            $passwordChangeRequest->getExpiresAt()->isLessThan($now)
        ) {
            $passwordChangeRequest = null;
        }

        $strengthParams = [
            'passwordGenerateLength' => $this->configProvider->getGenerateLength(),
            'passwordGenerateLetterCount' => $this->configProvider->getGenerateLetterCount(),
            'generateNumberCount' => $this->configProvider->getGenerateNumberCount(),
            'passwordStrengthLength' => $this->configProvider->getStrengthLength(),
            'passwordStrengthLetterCount' => $this->configProvider->getStrengthLetterCount(),
            'passwordStrengthNumberCount' => $this->configProvider->getStrengthNumberCount(),
            'passwordStrengthBothCases' => $this->configProvider->getStrengthBothCases(),
            'passwordStrengthSpecialCharacterCount' => $this->configProvider->getStrengthSpecialCharacterCount(),
        ];

        $options = [
            'id' => $requestId,
            'strengthParams' => $strengthParams,
            'notFound' => !$passwordChangeRequest,
        ];

        $params = new ActionRenderer\Params('controllers/password-change-request', 'passwordChange', $options);

        $this->actionRenderer->write($response, $params);
    }
}
