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

namespace tests\integration\Espo\ExternalAccount;

use Espo\Core\Api\ControllerActionProcessor;
use Espo\Core\Exceptions\Forbidden;
use Espo\Core\Exceptions\ForbiddenSilent;
use Espo\Core\Record\Service as RecordService;
use Espo\Core\Record\ServiceContainer;
use Espo\Core\Utils\Metadata;
use Espo\Entities\ExternalAccount;
use Espo\ORM\EntityManager;
use Espo\Tools\Export\Params as ExportParams;
use Espo\Tools\Export\Service as ExportService;
use Espo\Tools\Export\ServiceParams as ExportServiceParams;
use Espo\Tools\ExternalAccount\Service as ExternalAccountService;
use tests\integration\Core\BaseTestCase;

class AclTest extends BaseTestCase
{
    private const INTEGRATION = 'TestOAuth';

    /** @var non-empty-string */
    private string $ownId;
    /** @var non-empty-string */
    private string $foreignId;

    private function prepare(): void
    {
        $metadata = $this->getContainer()->getByClass(Metadata::class);

        $metadata->set('integrations', self::INTEGRATION, [
            'allowUserAccounts' => true,
            'externalAccountSecretAttributeList' => ['accessToken', 'refreshToken'],
        ]);

        $metadata->save();

        $role = ['data' => [ExternalAccount::ENTITY_TYPE => true]];

        $user = $this->createUser('test', $role);
        $otherUser = $this->createUser('other', $role);

        $this->ownId = self::INTEGRATION . '__' . $user->getId();
        $this->foreignId = self::INTEGRATION . '__' . $otherUser->getId();

        $this->createAccount($this->ownId);
        $this->createAccount($this->foreignId);

        $this->authenticate('test');
    }

    private function createAccount(string $id): void
    {
        $em = $this->getContainer()->getByClass(EntityManager::class);

        $account = $em->getRDBRepositoryByClass(ExternalAccount::class)->getNew();

        $account->set('id', $id);
        $account->setIsEnabled(true);
        $account->setAccessToken('access-token');
        $account->setRefreshToken('refresh-token');

        $em->saveEntity($account);
    }

    public function testGetDuplicateAttributesActionForbidden(): void
    {
        $this->prepare();

        $processor = $this->getInjectableFactory()->create(ControllerActionProcessor::class);

        $request = $this->createRequest(
            method: 'POST',
            headers: ['Content-Type' => 'application/json'],
            body: json_encode(['id' => $this->ownId], JSON_THROW_ON_ERROR),
        );

        $this->expectException(Forbidden::class);

        $processor->process(ExternalAccount::ENTITY_TYPE, 'getDuplicateAttributes', $request, $this->createResponse());
    }

    public function testDeleteForeignForbidden(): void
    {
        $this->prepare();

        $processor = $this->getInjectableFactory()->create(ControllerActionProcessor::class);

        $request = $this->createRequest(method: 'DELETE', routeParams: ['id' => $this->foreignId]);

        try {
            $processor->process(ExternalAccount::ENTITY_TYPE, 'delete', $request, $this->createResponse());

            $this->fail('No exception.');
        } catch (Forbidden) {}

        $account = $this->getContainer()
            ->getByClass(EntityManager::class)
            ->getRDBRepositoryByClass(ExternalAccount::class)
            ->where(['id' => $this->foreignId])
            ->findOne();

        $this->assertNotNull($account);
    }

    public function testDuplicateAttributesForeignForbidden(): void
    {
        $this->prepare();

        $this->expectException(ForbiddenSilent::class);

        $this->getRecordService()->getDuplicateAttributes($this->foreignId);
    }

    public function testDuplicateAttributesOwnWithoutSecrets(): void
    {
        $this->prepare();

        $attributes = $this->getRecordService()->getDuplicateAttributes($this->ownId);

        $this->assertTrue($attributes->enabled);
        $this->assertObjectNotHasProperty('accessToken', $attributes);
        $this->assertObjectNotHasProperty('refreshToken', $attributes);
    }

    public function testReadOwnWithoutSecrets(): void
    {
        $this->prepare();

        $values = $this->getRecordService()->read($this->ownId)->getValueMap();

        $this->assertTrue($values->enabled);
        $this->assertObjectNotHasProperty('accessToken', $values);
        $this->assertObjectNotHasProperty('refreshToken', $values);
    }

    public function testUpdateOwnWithoutSecrets(): void
    {
        $this->prepare();

        $service = $this->getInjectableFactory()->create(ExternalAccountService::class);

        $values = $service->update($this->ownId, (object) []);

        $this->assertTrue($values->enabled);
        $this->assertObjectNotHasProperty('accessToken', $values);
        $this->assertObjectNotHasProperty('refreshToken', $values);
    }

    public function testUpdateIgnoresId(): void
    {
        $this->prepare();

        $service = $this->getInjectableFactory()->create(ExternalAccountService::class);

        $service->update($this->ownId, (object) [
            'id' => $this->foreignId,
            'enabled' => false,
        ]);

        $repository = $this->getContainer()
            ->getByClass(EntityManager::class)
            ->getRDBRepositoryByClass(ExternalAccount::class);

        $own = $repository->getById($this->ownId);
        $foreign = $repository->getById($this->foreignId);

        $this->assertFalse($own?->isEnabled());
        $this->assertTrue($foreign?->isEnabled());
        $this->assertSame('access-token', $foreign?->getAccessToken());
    }

    public function testUpdateIgnoresProtectedAttributes(): void
    {
        $this->prepare();

        $service = $this->getInjectableFactory()->create(ExternalAccountService::class);

        $service->update($this->ownId, (object) [
            'accessToken' => 'changed',
            'isLocked' => true,
            'data' => (object) ['refreshToken' => 'changed'],
        ]);

        $account = $this->getContainer()
            ->getByClass(EntityManager::class)
            ->getRDBRepositoryByClass(ExternalAccount::class)
            ->getById($this->ownId);

        $this->assertSame('access-token', $account?->getAccessToken());
        $this->assertSame('refresh-token', $account?->getRefreshToken());
        $this->assertFalse($account?->isLocked());
    }

    public function testExportDisabledForAdmin(): void
    {
        $this->prepare();

        $this->createUser([
            'userName' => 'test-admin',
            'type' => 'admin',
        ]);

        $this->authenticate('test-admin');

        $service = $this->getInjectableFactory()->create(ExportService::class);

        $this->expectException(ForbiddenSilent::class);

        $service->process(ExportParams::create(ExternalAccount::ENTITY_TYPE), ExportServiceParams::create());
    }

    /**
     * @return RecordService<ExternalAccount>
     */
    private function getRecordService(): RecordService
    {
        return $this->getContainer()
            ->getByClass(ServiceContainer::class)
            ->getByClass(ExternalAccount::class);
    }
}
