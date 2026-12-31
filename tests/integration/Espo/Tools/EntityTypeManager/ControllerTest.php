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

namespace tests\integration\Espo\Tools\EntityTypeManager;

use Espo\Core\Api\ControllerActionProcessor;
use Espo\Core\Controllers\RecordBase;
use Espo\Core\Exceptions\NotFound;
use Espo\Core\Templates\Entities\Base;
use Espo\Core\Utils\Json;
use Espo\Tools\EntityManager\EntityTypeManager;
use Espo\Tools\EntityManager\EntityTypeUpdateParams;
use integration\Core\NoTransaction;
use stdClass;
use tests\integration\Core\BaseTestCase;

#[NoTransaction]
class ControllerTest extends BaseTestCase
{
    /**
     * @noinspection PhpUnhandledExceptionInspection
     */
    public function testBase(): void
    {
        $tool = $this->getInjectableFactory()->create(EntityTypeManager::class);

        $tool->create('TestTemplated', Base::TEMPLATE_TYPE);

        $this->assertFileDoesNotExist('custom/Espo/Custom/Controllers/CTestTemplated.php');

        $this->reCreateApplication();
        $this->authenticateAdmin();

        $created = $this->process('CTestTemplated', 'create', 'POST', body: ['name' => 'Test 1']);

        $read = $this->process('CTestTemplated', 'read', 'GET', routeParams: ['id' => $created->id]);

        $this->assertEquals('Test 1', $read->name);

        $list = $this->process('CTestTemplated', 'list', 'GET');

        $this->assertEquals(1, $list->total);
    }

    /**
     * @noinspection PhpUnhandledExceptionInspection
     */
    public function testCategories(): void
    {
        $tool = $this->getInjectableFactory()->create(EntityTypeManager::class);

        $tool->create('TestTemplated', Base::TEMPLATE_TYPE);
        $tool->update('CTestTemplated', EntityTypeUpdateParams::create()->with('categories', true));

        $this->reCreateApplication();
        $this->authenticateAdmin();

        $category = $this->process('CTestTemplatedCategory', 'create', 'POST', body: ['name' => 'Category 1']);

        $tree = $this->process('CTestTemplatedCategory', 'listTree', 'GET');

        $this->assertCount(1, $tree->list);
        $this->assertEquals($category->id, $tree->list[0]->id);

        $created = $this->process('CTestTemplated', 'create', 'POST', body: [
            'name' => 'Test 1',
            'categoryId' => $category->id,
        ]);

        $read = $this->process('CTestTemplated', 'read', 'GET', routeParams: ['id' => $created->id]);

        $this->assertEquals($category->id, $read->categoryId);
    }

    /**
     * @noinspection PhpUnhandledExceptionInspection
     */
    public function testNotFoundForEntityTypeWithoutTemplate(): void
    {
        $this->authenticateAdmin();

        $this->expectException(NotFound::class);

        $this->process('ArrayValue', 'list', 'GET');
    }

    /**
     * @noinspection PhpUnhandledExceptionInspection
     */
    public function testRecordDefs(): void
    {
        $metadata = $this->getMetadata();

        $metadata->set('recordDefs', 'ArrayValue', [
            'controllerClassName' => RecordBase::class,
        ]);

        $metadata->save();

        $this->reCreateApplication();
        $this->authenticateAdmin();

        $list = $this->process('ArrayValue', 'list', 'GET');

        $this->assertIsArray($list->list);
    }

    private function authenticateAdmin(): void
    {
        $this->createUser([
            'userName' => 'admin-test',
            'type' => 'admin',
        ]);

        $this->authenticate('admin-test');
    }

    /**
     * @param array<string, mixed>|null $body
     * @param array<string, string> $routeParams
     * @throws NotFound
     */
    private function process(
        string $controller,
        string $action,
        string $method,
        ?array $body = null,
        array $routeParams = [],
    ): stdClass {

        $processor = $this->getInjectableFactory()->create(ControllerActionProcessor::class);

        $request = $this->createRequest(
            method: $method,
            headers: ['Content-Type' => 'application/json'],
            body: $body !== null ? Json::encode($body) : null,
            routeParams: $routeParams,
        );

        $response = $this->createResponse();

        $processor->process($controller, $action, $request, $response);

        $result = Json::decode((string) $response->toPsr7()->getBody());

        $this->assertInstanceOf(stdClass::class, $result);

        return $result;
    }
}
