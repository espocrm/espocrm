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

namespace tests\unit\Espo\Tools\InstanceManager;

use Espo\Tools\InstanceManager\Requirement;
use Espo\Tools\InstanceManager\RequirementRegistry;
use PHPUnit\Framework\TestCase;

class RequirementRegistryTest extends TestCase
{
    private RequirementRegistry $registry;

    protected function setUp(): void
    {
        $this->registry = new RequirementRegistry();
    }

    /**
     * @param Requirement[] $items
     * @return array<string, string> Name => constraint.
     */
    private static function toMap(array $items): array
    {
        return array_column($items, 'constraint', 'name');
    }

    public function testRegisterAndGet(): void
    {
        $requirement = new Requirement('ext-a', '^1.0');

        $this->registry->register($requirement);

        $this->assertSame($requirement, $this->registry->get('ext-a'));
        $this->assertNull($this->registry->get('ext-b'));
    }

    public function testGetAllSortedByNameAndReplaced(): void
    {
        $this->registry->register(new Requirement('ext-c', '^1.0'));
        $this->registry->register(new Requirement('ext-a', '^1.0'));
        $this->registry->register(new Requirement('ext-b', '^1.0'));
        $this->registry->register(new Requirement('ext-a', '^2.0'));

        $all = $this->registry->getAll();

        $this->assertTrue(array_is_list($all));
        $this->assertSame(['ext-a' => '^2.0', 'ext-b' => '^1.0', 'ext-c' => '^1.0'], self::toMap($all));
    }

    public function testUnregister(): void
    {
        $this->registry->register(new Requirement('ext-a', '^1.0'));
        $this->registry->register(new Requirement('ext-b', '^1.0'));

        $this->registry->unregister('ext-a');
        // Unknown name is ignored.
        $this->registry->unregister('ext-c');

        $this->assertNull($this->registry->get('ext-a'));
        $this->assertSame(['ext-b' => '^1.0'], self::toMap($this->registry->getAll()));
    }
}
