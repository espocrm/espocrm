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

namespace Espo\Core\HttpClient;

use Espo\Core\HttpClient\Exceptions\ConnectException;
use Espo\Core\HttpClient\Exceptions\NotAllowedProtocol;
use Espo\Core\HttpClient\Exceptions\SendException;
use Espo\Core\HttpClient\Exceptions\TooManyRedirectsException;
use Espo\Core\HttpClient\Guzzle\GuzzleClientFactory;
use GuzzleHttp;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;
use RuntimeException;

class Client
{
    /**
     * To be instantiated with the ClientFactory.
     *
     * @internal
     */
    public function __construct(
        private Options $options,
        private GuzzleClientFactory $guzzleClientFactory,
    ) {}

    /**
     * Send a request. Does not throw exceptions on error responses.
     *
     * @throws TooManyRedirectsException
     * @throws ConnectException
     * @throws SendException
     */
    public function send(RequestInterface $request): ResponseInterface
    {
        $this->assertProtocol($request);

        $client = $this->prepareGuzzleClient();

        try {
            return $client->send($request);
        } catch (GuzzleHttp\Exception\ConnectException $e) {
            Util::handleConnectException($e);
        } catch (GuzzleHttp\Exception\TooManyRedirectsException $e) {
            throw new TooManyRedirectsException(previous: $e);
        } catch (GuzzleHttp\Exception\GuzzleException $e) {
            throw new RuntimeException(previous: $e);
        }
    }

    /**
     * Send a request in async.
     *
     * @throws SendException
     */
    public function sendAsync(RequestInterface $request): Promise
    {
        $this->assertProtocol($request);

        $client = $this->prepareGuzzleClient();

        $promise = $client->sendAsync($request);

        return new Promise($promise);
    }

    private function prepareGuzzleClient(): GuzzleHttp\Client
    {
        return $this->guzzleClientFactory->create($this->options);
    }

    /**
     * @throws NotAllowedProtocol
     */
    private function assertProtocol(RequestInterface $request): void
    {
        $protocols = array_map(fn ($it) => $it->value, $this->options->protocols);
        $scheme = strtolower($request->getUri()->getScheme());

        if (!in_array($scheme, $protocols)) {
            throw new NotAllowedProtocol("Not allowed protocol $scheme.");
        }
    }
}
