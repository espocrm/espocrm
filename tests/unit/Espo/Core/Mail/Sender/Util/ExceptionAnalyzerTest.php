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

namespace tests\unit\Espo\Core\Mail\Sender\Util;

use Espo\Core\Mail\Sender\ErrorReason;
use Espo\Core\Mail\Sender\Util\ExceptionAnalyzer;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Mailer\Exception\TransportException;

class ExceptionAnalyzerTest extends TestCase
{
    #[DataProvider('provider')]
    public function testAnalyze(string $message, ErrorReason $expected): void
    {
        $analyzer = new ExceptionAnalyzer();

        $reason = $analyzer->analyze(new TransportException($message));

        $this->assertSame($expected, $reason);
    }

    /**
     * @return array<string, array{string, ErrorReason}>
     */
    public static function provider(): array
    {
        return [
            'password' => [
                'Failed to authenticate on SMTP server: Incorrect Password.',
                ErrorReason::invalidCredentials,
            ],
            'credentials' => [
                'Expected response code "235" but got code "535", with message "535 Invalid Credentials".',
                ErrorReason::invalidCredentials,
            ],
            '5.7.8' => [
                '535 5.7.8 Username and Password not accepted.',
                ErrorReason::invalidCredentials,
            ],
            '5.7.3' => [
                '535 5.7.3 Authentication unsuccessful.',
                ErrorReason::invalidCredentials,
            ],
            '5.1.1' => [
                '550 5.1.1 The email account that you tried to reach does not exist.',
                ErrorReason::recipientNotFound,
            ],
            '5.4.6' => [
                '554 5.4.6 Hop count exceeded - possible mail loop.',
                ErrorReason::recipientNotFound,
            ],
            'credentials over recipient' => [
                '5.1.1 Invalid credentials.',
                ErrorReason::invalidCredentials,
            ],
            'unknown' => [
                'Connection could not be established with host "localhost:587".',
                ErrorReason::unknown,
            ],
            'empty' => [
                '',
                ErrorReason::unknown,
            ],
        ];
    }
}
