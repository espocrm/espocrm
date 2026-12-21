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

namespace Espo\Core\Mail\Sender\Util;

use Espo\Core\Mail\Sender\ErrorReason;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

/**
 * @internal
 */
class ExceptionAnalyzer
{
    public function analyze(TransportExceptionInterface $exception): ErrorReason
    {
        if ($this->isInvalidCredentials($exception)) {
            return ErrorReason::invalidCredentials;
        }

        if ($this->isRecipientNotFound($exception)) {
            return ErrorReason::recipientNotFound;
        }

        return ErrorReason::unknown;
    }

    private function isInvalidCredentials(TransportExceptionInterface $exception): bool
    {
        $message = $exception->getMessage();

        return
            stripos($message, 'password') !== false ||
            stripos($message, 'credentials') !== false ||
            stripos($message, '5.7.8') !== false ||
            stripos($message, '5.7.3') !== false;
    }

    private function isRecipientNotFound(TransportExceptionInterface $exception): bool
    {
        $message = $exception->getMessage();

        return
            stripos($message, '5.1.1') !== false ||
            stripos($message, '5.4.6') !== false;
    }
}
