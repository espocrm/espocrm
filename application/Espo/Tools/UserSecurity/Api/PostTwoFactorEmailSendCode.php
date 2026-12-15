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


namespace Espo\Tools\UserSecurity\Api;

use Espo\Core\Api\Action;
use Espo\Core\Api\Request;
use Espo\Core\Api\Response;
use Espo\Core\Api\ResponseComposer;
use Espo\Core\Exceptions\BadRequest;
use Espo\Core\Exceptions\Error;
use Espo\Core\Mail\Exceptions\SendingError;
use Espo\Tools\UserSecurity\TwoFactor\AccessAsserter;
use Espo\Tools\UserSecurity\TwoFactor\EmailService;

/**
 * Sends a two-factor authentication code by email, while setting up email 2FA for a user.
 *
 * @noinspection PhpUnused
 */
class PostTwoFactorEmailSendCode implements Action
{
    public function __construct(
        private EmailService $service,
        private AccessAsserter $accessAsserter,
    ) {}

    public function process(Request $request): Response
    {
        $id = $request->getRouteParam('id') ?? throw new BadRequest();

        $this->accessAsserter->assertUser($id);

        $emailAddress = $request->getParsedBody()->emailAddress ?? null;

        if (!$emailAddress || !is_string($emailAddress)) {
            throw new BadRequest("No 'emailAddress'.");
        }

        try {
            $this->service->sendCode($id, $emailAddress);
        } catch (SendingError $e) {
            throw new Error("Could not send the code.", 500, $e);
        }

        return ResponseComposer::json(true);
    }
}
