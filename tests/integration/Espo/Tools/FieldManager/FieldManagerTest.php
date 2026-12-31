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

namespace tests\integration\Espo\Tools\FieldManager;

use Espo\Core\Binding\BindingContainerBuilder;
use Espo\Core\DataManager;
use Espo\Core\Exceptions\BadRequest;
use Espo\Core\Exceptions\Conflict;
use Espo\Core\FieldValidation\Exceptions\ValidationError;
use Espo\Core\FieldValidation\Failure;
use Espo\Core\ORM\Type\FieldType;
use Espo\Core\Utils\Json;
use Espo\Core\Utils\Language;
use Espo\Modules\Crm\Entities\Account;
use Espo\ORM\Defs\Params\FieldParam;
use Espo\Tools\FieldManager\Api\Put;
use Espo\Tools\FieldManager\FieldManager;
use Espo\Tools\FieldManager\FieldParams;
use stdClass;
use tests\integration\Core\BaseTestCase;

class FieldManagerTest extends BaseTestCase
{
    private function createFieldManager(): FieldManager
    {
        return $this->getInjectableFactory()->create(FieldManager::class);
    }

    /**
     * @noinspection PhpUnhandledExceptionInspection
     */
    public function testCreateExistingField(): void
    {
        $fieldManager = $this->createFieldManager();

        $params = FieldParams::create()
            ->withType(FieldType::VARCHAR)
            ->with(FieldParam::MAX_LENGTH, 50);

        $name = $fieldManager->create(Account::ENTITY_TYPE, 'testVarchar', $params);

        $this->assertEquals('cTestVarchar', $name);

        $this->expectException(Conflict::class);

        $params = FieldParams::create()
            ->withType(FieldType::VARCHAR)
            ->with(FieldParam::MAX_LENGTH, 50);

        $fieldManager->create(Account::ENTITY_TYPE, 'testVarchar', $params);
    }

    /**
     * @noinspection PhpUnhandledExceptionInspection
     */
    public function testIntParamValidation(): void
    {
        $fieldManager = $this->createFieldManager();

        $invalidDefault = 'test';

        try {
            $params = FieldParams::create()
                ->withType(FieldType::INT)
                ->with(FieldParam::DEFAULT, $invalidDefault);

            $fieldManager->create(Account::ENTITY_TYPE, 'testIntInvalid', $params);

            $this->fail('No BadRequest on create.');
        } catch (BadRequest) {}

        $this->assertNull($this->getMetadata()->get('entityDefs.Account.fields.cTestIntInvalid'));

        $params = FieldParams::create()
            ->withType(FieldType::INT)
            ->with(FieldParam::DEFAULT, 5);

        $nameInt = $fieldManager->create(Account::ENTITY_TYPE, 'testInt', $params);

        $params = FieldParams::create()
            ->withType(FieldType::INT)
            ->with(FieldParam::DEFAULT, '5');

        $nameString = $fieldManager->create(Account::ENTITY_TYPE, 'testIntString', $params);

        $params = FieldParams::create()
            ->with(FieldParam::DEFAULT, null);

        $fieldManager->update(Account::ENTITY_TYPE, $nameInt, $params);

        try {
            $params = FieldParams::create()
                ->with(FieldParam::DEFAULT, $invalidDefault);

            $fieldManager->update(Account::ENTITY_TYPE, $nameString, $params);

            $this->fail('No BadRequest on update.');
        } catch (BadRequest) {}

        $this->reCreateApplication(reuse: true);

        $metadata = $this->getMetadata();

        $this->assertNull($metadata->get("entityDefs.Account.fields.$nameInt.default"));
        $this->assertEquals(5, $metadata->get("entityDefs.Account.fields.$nameString.default"));
    }

    /**
     * @noinspection PhpUnhandledExceptionInspection
     */
    public function testParamValidation(): void
    {
        $fieldManager = $this->createFieldManager();

        $params = FieldParams::create()
            ->withType(FieldType::VARCHAR)
            ->withLabel('Test Invalid')
            ->with(FieldParam::MAX_LENGTH, 0);

        $failure = null;

        try {
            $fieldManager->create(Account::ENTITY_TYPE, 'testInvalid', $params);
        } catch (ValidationError $e) {
            $failure = $e->getFailure();
        }

        $this->assertFailure($failure, FieldParam::MAX_LENGTH, 'min');

        // Bad value type.
        $params = FieldParams::create()->with(FieldParam::REQUIRED, 'false');

        $failure = null;

        try {
            $fieldManager->update(Account::ENTITY_TYPE, 'name', $params);
        } catch (ValidationError $e) {
            $failure = $e->getFailure();
        }

        $this->assertFailure($failure, FieldParam::REQUIRED, 'valid');

        $this->reCreateApplication(reuse: true);

        $language = $this->getContainer()->getByClass(Language::class);

        // Nothing is saved if validation fails.
        $this->assertNull($language->get('Account.fields.cTestInvalid'));
        $this->assertNull($this->getMetadata()->get('entityDefs.Account.fields.cTestInvalid'));
        $this->assertTrue($this->getMetadata()->get('entityDefs.Account.fields.name.required'));
    }

    /**
     * @noinspection PhpUnhandledExceptionInspection
     */
    public function testChangeType(): void
    {
        $params = FieldParams::create()->withType(FieldType::TEXT);

        $this->expectException(BadRequest::class);

        $this->createFieldManager()->update(Account::ENTITY_TYPE, 'name', $params);
    }

    /**
     * Mimics saving from the front-end. All parameters are sent, including an invalid one set before.
     *
     * @noinspection PhpUnhandledExceptionInspection
     */
    public function testPutWithUnchangedInvalidParam(): void
    {
        $metadata = $this->getMetadata();

        $metadata->set('entityDefs', Account::ENTITY_TYPE, [
            'fields' => [
                'testVarchar' => [
                    'type' => FieldType::VARCHAR,
                    'maxLength' => 0,
                    'isCustom' => true,
                ],
            ],
        ]);

        $metadata->save();

        $body = [
            'name' => 'testVarchar',
            'type' => FieldType::VARCHAR,
            'maxLength' => 0,
            'required' => true,
            'isCustom' => true,
            'tooltipText' => null,
            'dynamicLogicVisible' => null,
        ];

        $request = $this->createRequest(
            method: 'PUT',
            headers: ['Content-Type' => 'application/json'],
            body: Json::encode($body),
            routeParams: [
                'entityType' => Account::ENTITY_TYPE,
                'field' => 'testVarchar',
            ],
        );

        // Prevents rebuild, which would break the transaction.
        $dataManager = $this->createStub(DataManager::class);

        $this->getInjectableFactory()
            ->createWith(Put::class, ['dataManager' => $dataManager])
            ->process($request);

        $this->reCreateApplication(reuse: true);

        $this->assertTrue($this->getMetadata()->get('entityDefs.Account.fields.testVarchar.required'));
    }

    /**
     * @noinspection PhpUnhandledExceptionInspection
     */
    public function testDefaultAttributesValidation(): void
    {
        $metadata = $this->getMetadata();

        $metadata->set('entityDefs', Account::ENTITY_TYPE, [
            'fields' => [
                'testLink' => [
                    'type' => FieldType::LINK,
                ],
                'testLinks' => [
                    'type' => FieldType::LINK_MULTIPLE,
                ],
            ],
        ]);

        $metadata->save();

        // Not an attribute of the field.
        $this->assertDefaultAttributesNotValid('testLink', (object) ['assignedUserId' => 'test-id']);

        // Bad value types.
        $this->assertDefaultAttributesNotValid('testLink', (object) ['testLinkId' => ['test-id']]);
        $this->assertDefaultAttributesNotValid('testLinks', (object) ['testLinksIds' => 'test-id']);

        $params = FieldParams::create()
            ->with('defaultAttributes', (object) [
                'testLinksIds' => ['test-id'],
                'testLinksNames' => (object) ['test-id' => 'Test'],
            ]);

        $this->createFieldManager()->update(Account::ENTITY_TYPE, 'testLinks', $params);

        $this->reCreateApplication(reuse: true);

        $metadata = $this->getMetadata();

        $this->assertNull($metadata->get('entityDefs.Account.fields.testLink.defaultAttributes'));
        $this->assertEquals(
            ['test-id'],
            $metadata->get('entityDefs.Account.fields.testLinks.defaultAttributes.testLinksIds')
        );
    }

    /**
     * @noinspection PhpUnhandledExceptionInspection
     */
    private function assertDefaultAttributesNotValid(string $field, stdClass $value): void
    {
        $params = FieldParams::create()->with('defaultAttributes', $value);

        $failure = null;

        try {
            $this->createFieldManager()->update(Account::ENTITY_TYPE, $field, $params);
        } catch (ValidationError $e) {
            $failure = $e->getFailure();
        }

        $this->assertFailure($failure, 'defaultAttributes', 'valid');
    }

    /**
     * @noinspection PhpUnhandledExceptionInspection
     */
    public function testDynamicLogicValidation(): void
    {
        $badLogic = (object) [
            'conditionGroup' => [
                (object) ['type' => 'bad', 'attribute' => 'name'],
            ],
        ];

        $params = FieldParams::create()->withDynamicLogicRequired($badLogic);
        $this->assertDynamicLogicNotValid($params, FieldParams::DYNAMIC_LOGIC_REQUIRED);

        $params = FieldParams::create()->withDynamicLogicOptions([$badLogic]);
        $this->assertDynamicLogicNotValid($params, FieldParams::DYNAMIC_LOGIC_OPTIONS);

        $logic = (object) [
            'conditionGroup' => [
                (object) ['type' => 'isNotEmpty', 'attribute' => 'name'],
            ],
        ];

        // The frontend sends null if conditions are not set.
        $optionsItem = (object) [
            'optionList' => ['Customer'],
            'conditionGroup' => null,
        ];

        $params = FieldParams::create()
            ->withDynamicLogicRequired($logic)
            ->withDynamicLogicOptions([$optionsItem]);

        $this->createFieldManager()->update(Account::ENTITY_TYPE, 'type', $params);

        $this->reCreateApplication(reuse: true);

        $metadata = $this->getMetadata();

        $this->assertEquals(
            'isNotEmpty',
            $metadata->get('logicDefs.Account.fields.type.required.conditionGroup.0.type')
        );
        $this->assertEquals(
            ['Customer'],
            $metadata->get('logicDefs.Account.options.type.0.optionList')
        );
    }

    /**
     * @noinspection PhpUnhandledExceptionInspection
     */
    private function assertDynamicLogicNotValid(FieldParams $params, string $param): void
    {
        $failure = null;

        try {
            $this->createFieldManager()->update(Account::ENTITY_TYPE, 'type', $params);
        } catch (ValidationError $e) {
            $failure = $e->getFailure();
        }

        $this->assertFailure($failure, $param, 'valid');
    }

    private function assertFailure(?Failure $failure, string $param, string $type): void
    {
        $this->assertNotNull($failure);
        $this->assertEquals(Account::ENTITY_TYPE, $failure->getEntityType());
        $this->assertEquals($param, $failure->getField());
        $this->assertEquals($type, $failure->getType());
    }

    /**
     * @noinspection PhpUnhandledExceptionInspection
     */
    public function testUpdateCoreFieldWithChanges(): void
    {
        $fieldManager = $this->createFieldManager();

        $params = FieldParams::create()
            ->withType(FieldType::VARCHAR)
            ->with(FieldParam::MAX_LENGTH, 100)
            ->withLabel('Modified Name');

        $fieldManager->update(Account::ENTITY_TYPE, 'name', $params);

        $this->assertTrue($fieldManager->isChanged());

        $this->reCreateApplication(reuse: true);

        $metadata = $this->getMetadata();
        $language = $this->getContainer()->getByClass(Language::class);

        $this->assertEquals(100, $metadata->get('entityDefs.Account.fields.name.maxLength'));
        $this->assertEquals(FieldType::VARCHAR, $metadata->get('entityDefs.Account.fields.name.type'));
        $this->assertNull($metadata->get('entityDefs.Account.fields.name.isCustom'));
        // Other core params remain intact.
        $this->assertTrue($metadata->get('entityDefs.Account.fields.name.required'));

        $customFieldDefs = $metadata->getCustom('entityDefs', Account::ENTITY_TYPE)?->fields?->name ?? null;

        $this->assertNotNull($customFieldDefs);
        $this->assertEquals(100, $customFieldDefs->maxLength);
        $this->assertObjectNotHasProperty('label', $customFieldDefs);
        $this->assertObjectNotHasProperty('isCustom', $customFieldDefs);

        $this->assertEquals('Modified Name', $language->translateLabel('name', 'fields', Account::ENTITY_TYPE));
    }

    /**
     * @noinspection PhpUnhandledExceptionInspection
     */
    public function testUpdateCoreFieldWithNoChanges(): void
    {
        $fieldManager = $this->createFieldManager();

        $metadata = $this->getMetadata();

        $maxLength = $metadata->get('entityDefs.Account.fields.name.maxLength');

        $this->assertNotNull($maxLength);

        $params = FieldParams::create()
            ->withType(FieldType::VARCHAR)
            ->withMultiple([
                FieldParam::MAX_LENGTH => $maxLength,
                FieldParam::REQUIRED => true,
                FieldParam::READ_ONLY => false,
            ])
            ->withLabel('Name');

        $fieldManager->update(Account::ENTITY_TYPE, 'name', $params);

        $this->assertFalse($fieldManager->isChanged());

        $this->reCreateApplication(reuse: true);

        $metadata = $this->getMetadata();

        $customDefs = $metadata->getCustom('entityDefs', Account::ENTITY_TYPE);

        $this->assertFalse(isset($customDefs->fields->name));
        $this->assertEquals($maxLength, $metadata->get('entityDefs.Account.fields.name.maxLength'));
    }

    /**
     * @noinspection PhpUnhandledExceptionInspection
     */
    public function testUpdateCustomField(): void
    {
        $fieldManager = $this->createFieldManager();

        $params = FieldParams::create()
            ->withType(FieldType::VARCHAR)
            ->with(FieldParam::MAX_LENGTH, 50)
            ->withLabel('Test Varchar');

        $name = $fieldManager->create(Account::ENTITY_TYPE, 'testVarchar', $params);

        $fieldManager = $this->createFieldManager();

        $params = FieldParams::create()
            ->withType(FieldType::VARCHAR)
            ->withMultiple([
                FieldParam::MAX_LENGTH => 150,
                FieldParam::REQUIRED => true,
                'isCustom' => false,
            ]);

        $fieldManager->update(Account::ENTITY_TYPE, $name, $params);

        $this->assertTrue($fieldManager->isChanged());

        $this->reCreateApplication(reuse: true);

        $metadata = $this->getMetadata();

        $defs = $metadata->get("entityDefs.Account.fields.$name");

        $this->assertEquals(FieldType::VARCHAR, $defs['type']);
        $this->assertEquals(150, $defs['maxLength']);
        $this->assertTrue($defs['required']);
        // Custom field remains custom.
        $this->assertTrue($defs['isCustom']);
    }

    /**
     * @noinspection PhpUnhandledExceptionInspection
     */
    public function testRead(): void
    {
        $fieldManager = $this->createFieldManager();

        $params = FieldParams::create()
            ->withType(FieldType::VARCHAR)
            ->with(FieldParam::MAX_LENGTH, 50)
            ->withLabel('Var Name');

        $name = $fieldManager->create(Account::ENTITY_TYPE, 'testVarchar', $params);

        $this->reCreateApplication(reuse: true);

        $fieldManager = $this->getInjectableFactory()->create(FieldManager::class);

        $defs = $fieldManager->read(Account::ENTITY_TYPE, $name);

        $this->assertEquals(FieldType::VARCHAR, $defs['type']);
        $this->assertEquals(50, $defs['maxLength']);
        $this->assertTrue($defs['isCustom']);
        $this->assertEquals('Var Name', $defs['label']);

        $defs = $fieldManager->read(Account::ENTITY_TYPE, 'name');

        $this->assertEquals(FieldType::VARCHAR, $defs['type']);
        $this->assertArrayNotHasKey('isCustom', $defs);
        $this->assertEquals('Name', $defs['label']);
    }

    /**
     * A param defined in `fieldManagerAdditionalParamList` should be saved when the field
     * has fieldManagerParamList. The client does not send `fieldManagerAdditionalParamList` in the payload
     * (it's filtered out by fieldManagerParamList), so it must be obtained from metadata.
     *
     * @noinspection PhpUnhandledExceptionInspection
     */
    public function testAdditionalParamsWithParamList(): void
    {
        $metadata = $this->getMetadata();

        $metadata->set('entityDefs', Account::ENTITY_TYPE, [
            'fields' => [
                'testEnum' => [
                    'type' => FieldType::ENUM,
                    'options' => ['A', 'B', 'C'],
                    'fieldManagerParamList' => [
                        'required',
                        'testAdditional',
                        'testAdditionalBool',
                    ],
                    'fieldManagerAdditionalParamList' => [
                        [
                            'name' => 'testAdditional',
                            'view' => 'views/admin/field-manager/fields/not-actual-options',
                        ],
                        [
                            'name' => 'testAdditionalBool',
                            'type' => FieldType::BOOL,
                        ],
                    ],
                ],
            ],
        ]);

        $metadata->save();

        $fieldManager = $this->createFieldManager();

        // Mimics the payload from the front-end.
        $params = FieldParams::create()
            ->withType(FieldType::ENUM)
            ->withMultiple([
                'options' => ['A', 'B', 'C'],
                FieldParam::REQUIRED => true,
                FieldParam::READ_ONLY => true,
                'testAdditional' => ['B', 'C'],
                'testAdditionalBool' => true,
                'fieldManagerParamList' => ['required', 'testAdditional', 'testAdditionalBool'],
                'fieldManagerAdditionalParamList' => [
                    (object) [
                        'name' => 'testAdditional',
                        'view' => 'views/admin/field-manager/fields/not-actual-options',
                    ],
                    (object) [
                        'name' => 'testAdditionalBool',
                        'type' => FieldType::BOOL,
                    ],
                ],
            ]);

        $fieldManager->update(Account::ENTITY_TYPE, 'testEnum', $params);

        $this->assertTrue($fieldManager->isChanged());

        $this->reCreateApplication(reuse: true);

        $metadata = $this->getMetadata();

        $this->assertEquals(['B', 'C'], $metadata->get('entityDefs.Account.fields.testEnum.testAdditional'));
        $this->assertTrue($metadata->get('entityDefs.Account.fields.testEnum.testAdditionalBool'));
        $this->assertTrue($metadata->get('entityDefs.Account.fields.testEnum.required'));
        // Not in fieldManagerParamList.
        $this->assertNull($metadata->get('entityDefs.Account.fields.testEnum.readOnly'));
        // Definitions are not altered.
        $this->assertEquals(
            ['required', 'testAdditional', 'testAdditionalBool'],
            $metadata->get('entityDefs.Account.fields.testEnum.fieldManagerParamList')
        );
        $this->assertCount(2, $metadata->get('entityDefs.Account.fields.testEnum.fieldManagerAdditionalParamList'));

        // Update again with a changed value.
        $fieldManager = $this->getInjectableFactory()->create(FieldManager::class);

        $params = FieldParams::create()
            ->withMultiple([
                'testAdditional' => ['C'],
                'testAdditionalBool' => false,
            ]);

        $fieldManager->update(Account::ENTITY_TYPE, 'testEnum', $params);

        $this->reCreateApplication(reuse: true);

        $metadata = $this->getMetadata();

        $this->assertEquals(['C'], $metadata->get('entityDefs.Account.fields.testEnum.testAdditional'));
        $this->assertFalse($metadata->get('entityDefs.Account.fields.testEnum.testAdditionalBool'));
    }

    /**
     * A param defined in `fieldManagerAdditionalParamList` should be saved even if
     * `fieldManagerAdditionalParamList` is not passed in the payload.
     *
     * @noinspection PhpUnhandledExceptionInspection
     */
    public function testAdditionalParamsWithoutParamList(): void
    {
        $metadata = $this->getMetadata();

        $metadata->set('entityDefs', Account::ENTITY_TYPE, [
            'fields' => [
                'testEnum' => [
                    'type' => FieldType::ENUM,
                    'options' => ['A', 'B', 'C'],
                    'fieldManagerAdditionalParamList' => [
                        [
                            'name' => 'testAdditional',
                        ],
                    ],
                ],
            ],
        ]);

        $metadata->save();

        $fieldManager = $this->createFieldManager();

        $params = FieldParams::create()
            ->withMultiple([
                'testAdditional' => ['A'],
                'testNotAllowed' => 'test',
            ]);

        $fieldManager->update(Account::ENTITY_TYPE, 'testEnum', $params);

        $this->reCreateApplication(reuse: true);

        $metadata = $this->getMetadata();

        $this->assertEquals(['A'], $metadata->get('entityDefs.Account.fields.testEnum.testAdditional'));
        // Neither a field type param nor an additional param.
        $this->assertNull($metadata->get('entityDefs.Account.fields.testEnum.testNotAllowed'));
    }

    /**
     * Additional params are taken from the field's metadata, not from the payload. A param from
     * `fieldManagerAdditionalParamList` of one field should not be permitted for another field.
     *
     * @noinspection PhpUnhandledExceptionInspection
     */
    public function testAdditionalParamsNotFromPayload(): void
    {
        $metadata = $this->getMetadata();

        $metadata->set('entityDefs', Account::ENTITY_TYPE, [
            'fields' => [
                'testEnum1' => [
                    'type' => FieldType::ENUM,
                    'options' => ['A', 'B'],
                    'fieldManagerAdditionalParamList' => [
                        [
                            'name' => 'testAdditional',
                        ],
                    ],
                ],
                'testEnum2' => [
                    'type' => FieldType::ENUM,
                    'options' => ['A', 'B'],
                ],
            ],
        ]);

        $metadata->save();

        $fieldManager = $this->createFieldManager();

        $params = FieldParams::create()
            ->withMultiple([
                'testAdditional' => ['A'],
                'fieldManagerAdditionalParamList' => [
                    (object) ['name' => 'testAdditional'],
                ],
            ]);

        $fieldManager->update(Account::ENTITY_TYPE, 'testEnum2', $params);

        $this->reCreateApplication(reuse: true);

        $metadata = $this->getMetadata();

        $this->assertNull($metadata->get('entityDefs.Account.fields.testEnum2.testAdditional'));
    }

    /**
     * @noinspection PhpUnhandledExceptionInspection
     */
    public function testFiltererParams(): void
    {
        $fieldManager = $this->getInjectableFactory()->createWithBinding(
            FieldManager::class,
            BindingContainerBuilder::create()
                ->build()
        );

        $metadata = $this->getMetadata();

        $metadata->set('entityDefs', Account::ENTITY_TYPE, [
            'fields' => [
                'testVarchar' => [
                    'type' => FieldType::VARCHAR,
                    'fieldManagerParamList' => [
                        'required',
                    ],
                ],
                'testLink' => [
                    'type' => FieldType::LINK,
                    'fieldManagerParamList' => [
                        'default',
                    ],
                ],
            ],
        ]);

        $metadata->save();

        $params = FieldParams::create()
            ->withMultiple([
                FieldParam::REQUIRED => true,
                FieldParam::READ_ONLY => true,
            ]);

        $fieldManager->update(Account::ENTITY_TYPE, 'testVarchar', $params);

        $this->assertTrue($metadata->get("entityDefs.Account.fields.testVarchar.required"));
        $this->assertNull($metadata->get("entityDefs.Account.fields.testVarchar.readOnly"));

        $params = FieldParams::create()
            ->with('defaultAttributes', (object) [
                'testLinkId' => 'test-id',
            ]);

        $fieldManager->update(Account::ENTITY_TYPE, 'testLink', $params);

        $this->assertEquals(
            'test-id',
            $metadata->get("entityDefs.Account.fields.testLink.defaultAttributes.testLinkId")
        );
    }
}
