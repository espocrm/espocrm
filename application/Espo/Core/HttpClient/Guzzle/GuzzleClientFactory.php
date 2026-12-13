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

namespace Espo\Core\HttpClient\Guzzle;

use Espo\Core\HttpClient\Exceptions\NotAllowedInternalHost;
use Espo\Core\HttpClient\Options;
use Espo\Core\HttpClient\Protocol;
use Espo\Core\HttpClient\Util;
use Espo\Core\Utils\Security\UrlCheck;
use GuzzleHttp;
use Psr\Http\Message\RequestInterface;

/**
 * @internal
 */
class GuzzleClientFactory
{
    private const int MAX_REDIRECT_NUMBER = 5;

    public function __construct(
        private UrlCheck $urlCheck,
    ) {}

    public function create(Options $options): GuzzleHttp\Client
    {
        return new GuzzleHttp\Client($this->prepareOptions($options));
    }

    /**
     * @return array<string, mixed>
     */
    private function prepareOptions(Options $options): array
    {
        $output = [
            'allow_redirects' => false,
            'http_errors' => false,
            'stream' => $options->stream,
        ];

        if ($options->redirect->allow) {
            $output['allow_redirects'] = [
                'max' => $options->redirect->maxNumber ?? self::MAX_REDIRECT_NUMBER,
                'strict' => $options->redirect->strict,
                'protocols' => array_map(
                    fn (Protocol $protocol) => $protocol->value,
                    $options->redirect->protocols
                ),
            ];
        }

        if ($options->timeout !== null) {
            $output['timeout'] = $options->timeout;
        }

        if ($options->connectTimeout !== null) {
            $output['connect_timeout'] = $options->connectTimeout;
        }

        $stack = GuzzleHttp\HandlerStack::create(new GuzzleHttp\Handler\CurlHandler());

        if ($options->internalHostRestriction->restrict) {
            $stack->push(
                GuzzleHttp\Middleware::mapRequest(function (RequestInterface $request) use ($options) {
                    $url = (string) $request->getUri();

                    $this->checkUrl($url, $options->internalHostRestriction->allowed);

                    return $request;
                })
            );

            $stack->push(function (callable $handler) use ($options) {
                return function (RequestInterface $request, array $requestOptions) use ($handler, $options) {
                    $url = (string) $request->getUri();

                    $resolve = $this->urlCheck->getCurlResolve($url);

                    if ($resolve === []) {
                        throw new NotAllowedInternalHost("Could not resolve host for '$url'.");
                    }

                    $allowed = $options->internalHostRestriction->allowed;

                    if ($resolve !== null && !$this->urlCheck->validateCurlResolveNotInternal($resolve, $allowed)) {
                        throw new NotAllowedInternalHost("Not allowed internal host in '$url'.");
                    }

                    if ($resolve) {
                        $requestOptions['curl'] ??= [];
                        $requestOptions['curl'][CURLOPT_RESOLVE] = $resolve;
                    }

                    return $handler($request, $requestOptions);
                };
            });
        }

        $output['handler'] = $stack;

        return $output;
    }

    /**
     * @param string[] $allowed
     * @throws NotAllowedInternalHost
     */
    private function checkUrl(string $url, array $allowed): void
    {
        if (
            !Util::matchUrlToAddressList($url, $allowed) &&
            !$this->urlCheck->isUrlAndNotInternal($url)
        ) {
            throw new NotAllowedInternalHost("Not allowed internal host in '$url'.");
        }
    }
}
