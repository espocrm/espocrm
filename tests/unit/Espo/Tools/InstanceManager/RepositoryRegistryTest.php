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

use Espo\Tools\InstanceManager\RepositoryMeta;
use Espo\Tools\InstanceManager\RepositoryRegistry;
use PHPUnit\Framework\TestCase;
use RuntimeException;

class RepositoryRegistryTest extends TestCase
{
    private RepositoryRegistry $registry;

    protected function setUp(): void
    {
        $this->registry = new RepositoryRegistry();
    }

    /**
     * @param ?string[] $owns
     */
    private static function createMeta(string $name, ?array $owns = null): RepositoryMeta
    {
        return new RepositoryMeta(
            name: $name,
            type: 'espo',
            url: "https://$name.example.com/",
            owns: $owns,
            params: [],
        );
    }

    /**
     * Keys are preserved, so that comparing with a list also checks the result is a list.
     *
     * @param RepositoryMeta[] $items
     * @return string[]
     */
    private static function names(array $items): array
    {
        return array_map(fn ($it) => $it->name, $items);
    }

    public function testRegisterAndGet(): void
    {
        $repo1 = self::createMeta('repo-1');
        $repo2 = self::createMeta('repo-2');

        $this->registry->register($repo1);
        $this->registry->register($repo2);

        $this->assertSame($repo2, $this->registry->get('repo-2'));
        $this->assertNull($this->registry->get('repo-3'));

        // Registration order is kept as it defines lookup priority.
        $this->assertSame(['repo-1', 'repo-2'], self::names($this->registry->getAll()));
    }

    public function testDuplicateName(): void
    {
        $this->registry->register(self::createMeta('repo-1'));

        $this->expectException(RuntimeException::class);

        $this->registry->register(self::createMeta('repo-1', ['ext-a']));
    }

    public function testOpenAndBound(): void
    {
        $this->registry->register(self::createMeta('open-1'));
        $this->registry->register(self::createMeta('bound', ['ext-a', 'ext-b']));
        $this->registry->register(self::createMeta('open-2'));

        $this->assertSame(['open-1', 'open-2'], self::names($this->registry->getOpen()));

        $this->assertSame('bound', $this->registry->getBound('ext-a')?->name);
        $this->assertSame('bound', $this->registry->getBound('ext-b')?->name);
        $this->assertNull($this->registry->getBound('ext-c'));
    }

    public function testFirstRegisteredOwnerWins(): void
    {
        $this->registry->register(self::createMeta('repo-1', ['ext-a']));
        $this->registry->register(self::createMeta('repo-2', ['ext-a', 'ext-b']));

        $this->assertSame('repo-1', $this->registry->getBound('ext-a')?->name);
        $this->assertSame('repo-2', $this->registry->getBound('ext-b')?->name);
    }

    public function testUnregister(): void
    {
        $this->registry->register(self::createMeta('open'));
        $this->registry->register(self::createMeta('bound', ['ext-a']));
        $this->registry->register(self::createMeta('other'));

        $this->registry->unregister('open');
        $this->registry->unregister('bound');

        $this->assertNull($this->registry->get('open'));
        $this->assertNull($this->registry->get('bound'));
        $this->assertNull($this->registry->getBound('ext-a'));
        $this->assertSame(['other'], self::names($this->registry->getOpen()));
        $this->assertSame(['other'], self::names($this->registry->getAll()));

        // Unknown name is ignored.
        $this->registry->unregister('unknown');

        // The name can be registered again.
        $this->registry->register(self::createMeta('bound', ['ext-a']));

        $this->assertSame('bound', $this->registry->getBound('ext-a')?->name);
    }

    public function testUnregisterOwnerNextOwnerTakesOver(): void
    {
        $this->registry->register(self::createMeta('repo-1', ['ext-a']));
        $this->registry->register(self::createMeta('repo-2', ['ext-a']));
        $this->registry->register(self::createMeta('repo-3', ['ext-a']));

        $this->registry->unregister('repo-1');

        $this->assertSame('repo-2', $this->registry->getBound('ext-a')?->name);
        $this->assertSame([], $this->registry->getOpen());
    }

    public function testReplace(): void
    {
        $this->registry->register(self::createMeta('repo-1'));
        $this->registry->register(self::createMeta('repo-2', ['ext-a']));
        $this->registry->register(self::createMeta('repo-3'));

        $this->registry->replace(self::createMeta('repo-2'));

        // The position is kept.
        $this->assertSame(['repo-1', 'repo-2', 'repo-3'], self::names($this->registry->getAll()));
        // Indexes are rebuilt.
        $this->assertNull($this->registry->getBound('ext-a'));
        $this->assertSame(['repo-1', 'repo-2', 'repo-3'], self::names($this->registry->getOpen()));

        $this->registry->replace(self::createMeta('repo-1', ['ext-b']));

        $this->assertSame('repo-1', $this->registry->getBound('ext-b')?->name);
        $this->assertSame(['repo-2', 'repo-3'], self::names($this->registry->getOpen()));
    }

    public function testReplaceNotExisting(): void
    {
        $this->expectException(RuntimeException::class);

        $this->registry->replace(self::createMeta('repo-1'));
    }

    public function testGetAllNonMandatory(): void
    {
        $this->registry->register(self::createMeta('mandatory-1'), mandatory: true);
        $this->registry->register(self::createMeta('repo-1'));
        $this->registry->register(self::createMeta('mandatory-2'), mandatory: true);
        $this->registry->register(self::createMeta('repo-2', ['ext-a']));

        $this->assertSame(['repo-1', 'repo-2'], self::names($this->registry->getAllNonMandatory()));

        // Mandatory repositories take part in lookup as usual.
        $this->assertSame(
            ['mandatory-1', 'repo-1', 'mandatory-2', 'repo-2'],
            self::names($this->registry->getAll())
        );
        $this->assertSame(['mandatory-1', 'repo-1', 'mandatory-2'], self::names($this->registry->getOpen()));
    }

    public function testMandatoryCannotBeUnregistered(): void
    {
        $this->registry->register(self::createMeta('mandatory'), mandatory: true);

        try {
            $this->registry->unregister('mandatory');

            $this->fail('No exception.');
        } catch (RuntimeException $e) {
            $this->assertSame("Cannot unregister mandatory repository 'mandatory'.", $e->getMessage());
        }

        $this->assertNotNull($this->registry->get('mandatory'));
    }

    public function testMandatoryCannotBeReplaced(): void
    {
        $this->registry->register(self::createMeta('mandatory'), mandatory: true);

        try {
            $this->registry->replace(self::createMeta('mandatory', ['ext-a']));

            $this->fail('No exception.');
        } catch (RuntimeException $e) {
            $this->assertSame("Cannot replace mandatory repository 'mandatory'.", $e->getMessage());
        }

        $this->assertNull($this->registry->getBound('ext-a'));
        $this->assertSame(['mandatory'], self::names($this->registry->getOpen()));
    }

    public function testNonMandatoryWithMandatoryName(): void
    {
        $this->registry->register(self::createMeta('mandatory'), mandatory: true);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage("Repository with name 'mandatory' already exists.");

        $this->registry->register(self::createMeta('mandatory'));
    }
}
