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

namespace Espo\Tools\InstanceManager\Util;

use Espo\Core\Utils\Config;
use Espo\Core\Utils\Config\ConfigWriter;

class TokenUtil
{
    public function __construct(
        private Config $config,
        private ConfigWriter $configWriter,
    ) {}

    public function remove(string $name): void
    {
        $token = $this->config->get("instanceRepositories.$name.token");

        if ($token === null) {
            return;
        }

        $value = $this->config->get("instanceRepositories");

        if (
            !is_array($value) ||
            !array_key_exists($name, $value) ||
            !is_array($value[$name])
        ) {
            return;
        }

        unset($value[$name]['token']);

        if ($value[$name] === []) {
            unset($value[$name]);
        }

        $this->configWriter->set('instanceRepositories', $value);
        $this->configWriter->save();
    }

    public function store(string $name, string $token): void
    {
        $value = $this->config->get('instanceRepositories') ?? [];

        if (!is_array($value)) {
            $value = [];
        }

        if (!array_key_exists($name, $value)) {
            $value[$name] = [];
        }

        if (is_object($value[$name])) {
            $value[$name] = (array) $value[$name];
        }

        if (!is_array($value[$name])) {
            $value[$name] = [];
        }

        if (($value[$name]['token'] ?? null) === $token) {
            return;
        }

        $value[$name]['token'] = $token;

        $this->configWriter->set('instanceRepositories', $value);
        $this->configWriter->save();
    }
}
