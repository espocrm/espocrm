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

use Espo\Core\FieldValidation\Exceptions\ValidationError;
use Espo\Core\Utils\Json;
use Espo\Modules\Crm\Entities\Account;
use Espo\Modules\Crm\Entities\Meeting;
use Espo\Tools\EntityManager\Api\Put;
use Espo\Tools\EntityManager\EntityTypeManager;
use Espo\Tools\EntityManager\EntityTypeUpdateParams;
use tests\integration\Core\BaseTestCase;
use tests\integration\testClasses\FieldValidation\EntityManagerParamValidator;

/**
 * Only parameters that do not cause rebuild are updated here. Rebuild changes the database schema,
 * which would require running without a transaction.
 */
class EntityTypeUpdateTest extends BaseTestCase
{
    private const string PARAM_PRESERVE_AUDIT_LOG = 'preserveAuditLog';
    private const string PARAM_DUPLICATE_CHECK_FIELD_LIST = 'duplicateCheckFieldList';
    private const string PARAM_ACTIVITY_STATUS_LIST = 'activityStatusList';
    private const string PARAM_TEST = 'test';

    /**
     * @noinspection PhpUnhandledExceptionInspection
     */
    public function testPut(): void
    {
        $body = [
            'name' => Account::ENTITY_TYPE,
            'type' => null,
            EntityTypeUpdateParams::COLOR => '#123456',
            EntityTypeUpdateParams::COUNT_DISABLED => true,
            EntityTypeUpdateParams::SORT_BY => null,
            EntityTypeUpdateParams::SORT_DIRECTION => null,
            self::PARAM_PRESERVE_AUDIT_LOG => true,
            self::PARAM_DUPLICATE_CHECK_FIELD_LIST => ['name'],
        ];

        $request = $this->createRequest(
            method: 'PUT',
            headers: ['Content-Type' => 'application/json'],
            body: Json::encode($body),
            routeParams: ['entityType' => Account::ENTITY_TYPE],
        );

        $this->getInjectableFactory()
            ->create(Put::class)
            ->process($request);

        $metadata = $this->getMetadata();

        $this->assertEquals('#123456', $metadata->get('clientDefs.Account.color'));
        $this->assertTrue($metadata->get('entityDefs.Account.collection.countDisabled'));
        $this->assertEquals('createdAt', $metadata->get('entityDefs.Account.collection.orderBy'));
        $this->assertTrue($metadata->get('scopes.Account.preserveAuditLog'));
        $this->assertEquals(['name'], $metadata->get('scopes.Account.duplicateCheckFieldList'));
    }

    /**
     * @noinspection PhpUnhandledExceptionInspection
     */
    public function testAdditionalParamValidation(): void
    {
        // Required.
        $params = EntityTypeUpdateParams::create()->with(self::PARAM_ACTIVITY_STATUS_LIST, []);

        $this->assertUpdateFails(
            entityType: Meeting::ENTITY_TYPE,
            params: $params,
            field: self::PARAM_ACTIVITY_STATUS_LIST,
            type: 'required',
        );

        // Bad value type.
        $params = EntityTypeUpdateParams::create()->with(self::PARAM_PRESERVE_AUDIT_LOG, 'true');

        $this->assertUpdateFails(
            entityType: Meeting::ENTITY_TYPE,
            params: $params,
            field: self::PARAM_PRESERVE_AUDIT_LOG,
            type: 'valid',
        );
    }

    /**
     * A validator can access an entity type, other additional parameters, and built-in parameters that are not sent.
     *
     * @noinspection PhpUnhandledExceptionInspection
     */
    public function testValidatorAccessesOtherParams(): void
    {
        $this->getMetadata()->set('app', 'entityManagerParams', [
            Account::ENTITY_TYPE => [
                self::PARAM_TEST => [
                    'location' => 'scopes',
                    'fieldDefs' => [
                        'type' => 'bool',
                        'mandatoryValidationList' => ['testType'],
                        'validatorClassNameMap' => [
                            'testType' => EntityManagerParamValidator::class,
                        ],
                    ],
                ],
            ],
        ]);

        $params = EntityTypeUpdateParams::create()
            ->with(self::PARAM_TEST, true)
            ->with(self::PARAM_PRESERVE_AUDIT_LOG, false);

        $this->getInjectableFactory()
            ->create(EntityTypeManager::class)
            ->update(Account::ENTITY_TYPE, $params);

        $this->assertTrue($this->getMetadata()->get('scopes.Account.test'));

        $this->assertUpdateFails(
            entityType: Account::ENTITY_TYPE,
            params: $params->with(self::PARAM_PRESERVE_AUDIT_LOG, true),
            field: self::PARAM_TEST,
            type: 'testType',
        );
    }

    /**
     * @noinspection PhpUnhandledExceptionInspection
     */
    private function assertUpdateFails(
        string $entityType,
        EntityTypeUpdateParams $params,
        string $field,
        string $type,
    ): void {

        $tool = $this->getInjectableFactory()->create(EntityTypeManager::class);

        $failure = null;

        try {
            $tool->update($entityType, $params);
        } catch (ValidationError $e) {
            $failure = $e->getFailure();
        }

        $this->assertNotNull($failure);
        $this->assertEquals($entityType, $failure->getEntityType());
        $this->assertEquals($field, $failure->getField());
        $this->assertEquals($type, $failure->getType());
    }
}
