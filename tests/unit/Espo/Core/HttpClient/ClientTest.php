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

namespace tests\unit\Espo\Core\HttpClient;

use Espo\Core\HttpClient\Client;
use Espo\Core\HttpClient\Exceptions\NotAllowedProtocol;
use Espo\Core\HttpClient\Guzzle\GuzzleClientFactory;
use Espo\Core\HttpClient\Options;
use Espo\Core\HttpClient\Protocol;
use GuzzleHttp\Client as GuzzleClient;
use PHPUnit\Framework\TestCase;
use Slim\Psr7\Factory\RequestFactory;

class ClientTest extends TestCase
{
    /**
     * @noinspection PhpUnhandledExceptionInspection
     */
    public function testSendNotAllowedProtocol(): void
    {
        $request = new RequestFactory()->createRequest('GET', 'http://localhost/');

        $options = new Options(
            protocols: [Protocol::https]
        );

        $client = new Client(
            options: $options,
            guzzleClientFactory: $this->createStub(GuzzleClientFactory::class),
        );

        $this->expectException(NotAllowedProtocol::class);

        $client->send($request);
    }

    /**
     * @noinspection PhpUnhandledExceptionInspection
     */
    public function testSendAllowedProtocol(): void
    {
        $request = new RequestFactory()->createRequest('GET', 'http://localhost/');

        $options = new Options(
            protocols: [Protocol::https, Protocol::http]
        );

        $guzzleClientFactory = $this->createMock(GuzzleClientFactory::class);

        $client = new Client(
            options: $options,
            guzzleClientFactory: $guzzleClientFactory,
        );

        $guzzleClient = $this->createMock(GuzzleClient::class);

        $guzzleClientFactory->method('create')
            ->willReturn($guzzleClient);

        $guzzleClient->expects(self::once())
            ->method('send');

        $client->send($request);
    }
}
