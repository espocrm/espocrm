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

namespace Espo\Tools\App\Api;

use Espo\Core\Api\Action;
use Espo\Core\Api\HeaderKey;
use Espo\Core\Api\Request;
use Espo\Core\Api\Response;
use Espo\Core\Api\ResponseComposer;
use Espo\Core\ApplicationState;
use Espo\Core\Exceptions\NotFound;
use Espo\Core\Utils\Json;
use Espo\Tools\App\Frontend\ManifestProvider;

/**
 * @noinspection PhpUnused
 */
class GetManifest implements Action
{
    private int $maxAge = 31536000;

    public function __construct(
        private ManifestProvider $provider,
        private ApplicationState $applicationState,
    ) {}

    public function process(Request $request): Response
    {
        if ($this->applicationState->isPortal()) {
            throw new NotFound("Not supported in portals.");
        }

        $manifest = $this->provider->get();

        $body = Json::encode($manifest->jsonSerialize(), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        return ResponseComposer::empty()
            ->setHeader(HeaderKey::CONTENT_TYPE, 'application/manifest+json')
            ->setHeader('Cache-Control', $this->composeCacheControlHeader($request))
            ->setHeader('Expires', $this->getExpires($request))
            ->writeBody($body);
    }

    private function composeCacheControlHeader(Request $request): string
    {
        if (!$request->hasQueryParam('r')) {
            return 'no-cache';
        }

        return "max-age=$this->maxAge, immutable";
    }

    private function getExpires(Request $request): string
    {
        if (!$request->hasQueryParam('r')) {
            return '0';
        }

        return gmdate(DATE_RFC7231, time() + $this->maxAge);
    }
}
