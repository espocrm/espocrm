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

namespace tests\unit\Espo\Core\Upgrades;

use Espo\Core\Binding\BindingContainer;
use Espo\Core\Container;
use Espo\Core\DataManager;
use Espo\Core\InjectableFactory;
use Espo\Core\Upgrades\ActionManager;
use Espo\Core\Upgrades\AbstractManager;
use Espo\Core\Utils\Config;
use Espo\Core\Utils\File\Manager as FileManager;
use Espo\Core\Utils\Log;
use Espo\ORM\EntityManager;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use ReflectionFunction;
use ReflectionMethod;
use tests\unit\ReflectionHelper;

class ActionManagerTest extends TestCase
{
    protected $object;
    protected $objects;
    private $reflection;

    protected $params = [
        'name' => 'Extension',
        'params' => [
            'packagePath' => 'tests/unit/testData/Upgrades/data/upload/extensions',
            'backupPath' => 'tests/unit/testData/Upgrades/data/.backup/extensions',

            'scriptNames' => [
                'before' => 'BeforeInstall',
                'after' => 'AfterInstall',
                'beforeUninstall' => 'BeforeUninstall',
                'afterUninstall' => 'AfterUninstall',
            ]
        ],
    ];

    protected function setUp(): void
    {
        $injectableFactory = $this->createMock(InjectableFactory::class);

        $injectableFactory
            ->method('createWithBinding')
            ->willReturnCallback(fn (string $className, BindingContainer $bindingContainer) => new $className(
                actionManager: $bindingContainer->getByInterface(ActionManager::class)->getValue(),
                container: $this->createMock(Container::class),
                fileManager: $this->createMock(FileManager::class),
                log: $this->createMock(Log::class),
                config: $this->createMock(Config::class),
                systemConfig: $this->createMock(Config\SystemConfig::class),
                entityManager: $this->createMock(EntityManager::class),
                injectableFactory: $injectableFactory,
                dataManager: $this->createMock(DataManager::class),
            ));

        $this->object = new ActionManager(
            $this->params['name'],
            $injectableFactory,
            $this->params['params']
        );

        $this->reflection = new ReflectionHelper($this->object);
    }

    protected function tearDown() : void
    {
        $this->object = NULL;
    }

    public function testGetObjectExtensionUpload()
    {
        $this->object->setAction(AbstractManager::UPLOAD);

        $class = $this->reflection->invokeMethod('getActionClassInternal');
        $this->assertInstanceOf('Espo\Core\Upgrades\Actions\Extension\Upload', $class);
    }

    public function testGetObjectExtensionInstall()
    {
        $this->object->setAction(AbstractManager::INSTALL);

        $class = $this->reflection->invokeMethod('getActionClassInternal');
        $this->assertInstanceOf('Espo\Core\Upgrades\Actions\Extension\Install', $class);
    }

    public function testGetObjectExtensionUninstall()
    {
        $this->object->setAction(AbstractManager::UNINSTALL);

        $class = $this->reflection->invokeMethod('getActionClassInternal');
        $this->assertInstanceOf('Espo\Core\Upgrades\Actions\Extension\Uninstall', $class);
    }

    public function testGetObjectExtensionDelete()
    {
        $this->object->setAction(AbstractManager::DELETE);

        $class = $this->reflection->invokeMethod('getActionClassInternal');
        $this->assertInstanceOf('Espo\Core\Upgrades\Actions\Extension\Delete', $class);
    }

    public function testGetObjectExtensionNotExists()
    {
        $this->expectException('Espo\Core\Exceptions\Error');

        $this->object->setAction('CustomClass');
        $class = $this->reflection->invokeMethod('getActionClassInternal');
    }

    public function testGetObjectUpgradeUpload()
    {
        $this->reflection->setProperty('managerName', 'Upgrade');
        $this->object->setAction(AbstractManager::UPLOAD);

        $class = $this->reflection->invokeMethod('getActionClassInternal');
        $this->assertInstanceOf('Espo\Core\Upgrades\Actions\Upgrade\Upload', $class);
    }

    public function testGetObjectUpgradeInstall()
    {
        $this->reflection->setProperty('managerName', 'Upgrade');
        $this->object->setAction(AbstractManager::INSTALL);

        $class = $this->reflection->invokeMethod('getActionClassInternal');
        $this->assertInstanceOf('Espo\Core\Upgrades\Actions\Upgrade\Install', $class);
    }

    public function testGetObjectUpgradeUninstall()
    {
        $this->expectException('Espo\Core\Exceptions\Error');

        $this->reflection->setProperty('managerName', 'Upgrade');
        $this->object->setAction(AbstractManager::UNINSTALL);

        $class = $this->reflection->invokeMethod('getActionClassInternal');
        $this->assertInstanceOf('Espo\Core\Upgrades\Actions\Upgrade\Uninstall', $class);

        $class->run([]);
    }

    public function testGetObjectUpgradeDelete()
    {
        $this->expectException('Espo\Core\Exceptions\Error');

        $this->reflection->setProperty('managerName', 'Upgrade');
        $this->object->setAction(AbstractManager::DELETE);

        $class = $this->reflection->invokeMethod('getActionClassInternal');
        $this->assertInstanceOf('Espo\Core\Upgrades\Actions\Upgrade\Delete', $class);

        $class->run([]);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function managerNameProvider(): array
    {
        return [
            'Extension' => ['Extension'],
            'Upgrade' => ['Upgrade'],
        ];
    }

    /**
     * Every public step method must be in the step map under its own name, so it can be run by a step name.
     */
    #[DataProvider('managerNameProvider')]
    public function testInstallStepMapCoversAllStepMethods(string $managerName): void
    {
        $this->reflection->setProperty('managerName', $managerName);
        $this->object->setAction(AbstractManager::INSTALL);

        /** @var \Espo\Core\Upgrades\Actions\AbstractAction $action */
        $action = $this->reflection->invokeMethod('getActionClassInternal');

        $stepMethodNames = [];

        foreach ((new ReflectionClass($action))->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
            if (preg_match('/^step[A-Z]/', $method->getName())) {
                $stepMethodNames[] = $method->getName();
            }
        }

        $mappedMethodNames = [];

        foreach ($action->getStepMap() as $stepName => $step) {
            $methodName = (new ReflectionFunction($step))->getName();

            $this->assertSame('step' . ucfirst($stepName), $methodName);

            $mappedMethodNames[] = $methodName;
        }

        sort($stepMethodNames);
        sort($mappedMethodNames);

        $this->assertNotEmpty($stepMethodNames);
        $this->assertSame($stepMethodNames, $mappedMethodNames);
    }
}
