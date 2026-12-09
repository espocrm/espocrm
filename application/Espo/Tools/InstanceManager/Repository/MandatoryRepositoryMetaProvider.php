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

namespace Espo\Tools\InstanceManager\Repository;

use Espo\Core\Utils\Config;
use Espo\Tools\InstanceManager\Repository\Espo\EspoRepositoryFactory;
use Espo\Tools\InstanceManager\RepositoryMeta;
use UnexpectedValueException;

class MandatoryRepositoryMetaProvider
{
    public function __construct(
        private Config $config,
    ) {}

    /**
     * @return RepositoryMeta[]
     */
    public function getAll(): array
    {
        $rawList = $this->config->get('instanceMandatoryRepositoryList');

        if (!is_array($rawList)) {
            return [];
        }

        $output = [];

        foreach ($rawList as $it) {
            if (is_object($it)) {
                $it = get_object_vars($it);
            }

            if (!is_array($it) || array_is_list($it)) {
                continue;
            }

            $output[] = $this->prepareRepositoryMeta($it);
        }

        return $output;
    }

    /**
     * @param array<string, mixed> $it
     */
    private function prepareRepositoryMeta(array $it): RepositoryMeta
    {
        $name = $it['name'] ?? null;
        $type = $it['type'] ?? EspoRepositoryFactory::TYPE;
        $url = $it['url'] ?? null;

        if (
            !is_string($name) ||
            !is_string($type) ||
            !is_string($url)
        ) {
            throw new UnexpectedValueException("Invalid repository definition in 'instanceMandatoryRepositoryList'.");
        }

        return new RepositoryMeta(
            name: $name,
            type: $type,
            url: $url,
        );
    }
}
