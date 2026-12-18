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

namespace tests\integration\Espo\Tools\UserSecurity;

use Espo\Core\Authentication\AuthToken\Data;
use Espo\Core\Authentication\AuthToken\Manager;
use Espo\Core\Binding\Binder;
use Espo\Core\Exceptions\ForbiddenSilent;
use Espo\Core\Exceptions\NotFound;
use Espo\Core\Field\DateTime;
use Espo\Core\Field\EmailAddress;
use Espo\Core\Field\EmailAddressGroup;
use Espo\Core\Mail\EmailSender;
use Espo\Core\Mail\Sender;
use Espo\Core\Utils\DateTime\Clock;
use Espo\Core\Utils\Json;
use Espo\Core\Utils\PasswordHash;
use Espo\Entities\AuthToken;
use Espo\Entities\EmailAddress as EmailAddressEntity;
use Espo\Entities\PasswordChangeRequest;
use Espo\Entities\User;
use Espo\EntryPoints\ChangePassword;
use Espo\ORM\Name\Attribute;
use Espo\ORM\Query\UpdateBuilder;
use Espo\Tools\OAuthServer\Entities\AccessToken;
use Espo\Tools\OAuthServer\Entities\RefreshToken;
use Espo\Tools\UserSecurity\Api\PostChangePasswordByRequest;
use Espo\Tools\UserSecurity\Password\RecoveryService;
use tests\integration\Core\BaseTestCase;
use Throwable;

class PasswordRecoveryTest extends BaseTestCase
{
    /**
     * @noinspection PhpUnhandledExceptionInspection
     */
    public function testRequestEmailAddressMatch(): void
    {
        $em = $this->getEntityManager();

        $user = $em->getRDBRepositoryByClass(User::class)
            ->getNew()
            ->setUserName('test-user')
            ->setType(User::TYPE_REGULAR)
            ->setEmailAddressGroup(
                EmailAddressGroup::create([
                    EmailAddress::create('test.user@example.com'),
                    EmailAddress::create('test.user.secondary@example.com'),
                ])
            );

        $em->saveEntity($user);
        $em->refreshEntity($user);

        $this->assertEquals('test.user@example.com', $user->getEmailAddress());
        $this->assertContains('test.user.secondary@example.com', $user->getEmailAddressGroup()->getAddressList());

        $service = $this->getInjectableFactory()->create(RecoveryService::class);

        $notMatchingList = [
            // A non-primary address.
            'test.user.secondary@example.com',
            'test@example.com',
            'test.user@example.org',
            'test.user@exämple.com',
            'test.user1@example.com',
            'test.usér@example.com',
            'test.user@sub.example.com',
        ];

        foreach ($notMatchingList as $address) {
            try {
                $service->request($address, 'test-user', null);

                $this->fail("Address '$address' matched.");
            } catch (NotFound) {}
        }

        $requestCount = $em->getRDBRepositoryByClass(PasswordChangeRequest::class)
            ->where([PasswordChangeRequest::ATTR_USER_ID => $user->getId()])
            ->count();

        $this->assertEquals(0, $requestCount);

        $this->processSoftDeleted($service);

        try {
            $service->request('Test.User@example.com', 'test-user', null);
        } catch (NotFound) {
            $this->fail("Address not matched.");
        } catch (Throwable) {}
    }

    /**
     * @noinspection PhpUnhandledExceptionInspection
     */
    public function testChangePasswordByRecoveryRevokesTokens(): void
    {
        $em = $this->getEntityManager();
        $if = $this->getInjectableFactory();

        $oldPassword = 'old-password';
        $newPassword = 'new-password';

        $passwordHash = $if->create(PasswordHash::class);

        $user = $em->getRDBRepositoryByClass(User::class)
            ->getNew()
            ->setUserName('test-user')
            ->setType(User::TYPE_REGULAR);

        $user->set(User::FIELD_PASSWORD, $passwordHash->hash($oldPassword));

        $em->saveEntity($user);

        // A control user whose tokens must not be affected.
        $otherUser = $em->getRDBRepositoryByClass(User::class)
            ->getNew()
            ->setUserName('test-other')
            ->setType(User::TYPE_REGULAR);

        $em->saveEntity($otherUser);

        $authToken1 = $this->createAuthToken($user->getId());
        $authToken2 = $this->createAuthToken($user->getId());
        $otherAuthToken = $this->createAuthToken($otherUser->getId());

        [$refreshToken, $accessToken] = $this->createOAuthTokens($user);
        [$otherRefreshToken, $otherAccessToken] = $this->createOAuthTokens($otherUser);

        // Preconditions.
        $this->assertTrue($this->fetchAuthToken($authToken1)->isActive());
        $this->assertTrue($this->fetchAuthToken($authToken2)->isActive());
        $this->assertFalse($refreshToken->isRevoked());
        $this->assertFalse($accessToken->isRevoked());

        $passwordChangeRequest = $if->create(RecoveryService::class)->createRequestForNewUser($user);

        $requestId = $passwordChangeRequest->getRequestId();

        $this->assertNotEmpty($requestId);

        // Change the password by the request, as the front-end does on the recovery page.
        $request = $this->createRequest(
            method: 'POST',
            headers: ['Content-Type' => 'application/json'],
            body: Json::encode([
                'requestId' => $requestId,
                'password' => $newPassword,
            ]),
            resourcePath: '/User/changePasswordByRequest',
        );

        $response = $if->create(PostChangePasswordByRequest::class)->process($request);

        $this->assertEquals(200, $response->getStatusCode());

        $em->refreshEntity($user);

        $this->assertTrue($passwordHash->verify($newPassword, $user->getPassword()));
        $this->assertFalse($passwordHash->verify($oldPassword, $user->getPassword()));

        // The request is consumed.
        $requestCount = $em->getRDBRepositoryByClass(PasswordChangeRequest::class)
            ->where([PasswordChangeRequest::FIELD_REQUEST_ID => $requestId])
            ->count();

        $this->assertEquals(0, $requestCount);

        // Internal auth tokens of the user are inactivated.
        $this->assertFalse($this->fetchAuthToken($authToken1)->isActive());
        $this->assertFalse($this->fetchAuthToken($authToken2)->isActive());
        $this->assertEquals(0, $this->countActiveAuthTokens($user->getId()));

        // OAuth tokens of the user are revoked.
        $em->refreshEntity($refreshToken);
        $em->refreshEntity($accessToken);

        $this->assertTrue($refreshToken->isRevoked());
        $this->assertTrue($accessToken->isRevoked());

        // Tokens of the other user are not affected.
        $em->refreshEntity($otherRefreshToken);
        $em->refreshEntity($otherAccessToken);

        $this->assertTrue($this->fetchAuthToken($otherAuthToken)->isActive());
        $this->assertFalse($otherRefreshToken->isRevoked());
        $this->assertFalse($otherAccessToken->isRevoked());
    }

    /**
     * Expiration must work without the cleanup job being run.
     *
     * @noinspection PhpUnhandledExceptionInspection
     */
    public function testRequestExpiration(): void
    {
        $now = DateTime::fromString('2026-01-01 10:00:00');
        $sentCount = 0;

        $this->reCreateApplicationWithClockAndSender($now, $sentCount);

        $em = $this->getEntityManager();

        $user = $this->createRecoveryUser();

        $service = $this->getInjectableFactory()->create(RecoveryService::class);

        $this->assertTrue($service->request('test.user@example.com', 'test-user', null));
        $this->assertEquals(1, $sentCount);

        $request = $em->getRDBRepositoryByClass(PasswordChangeRequest::class)
            ->where([PasswordChangeRequest::ATTR_USER_ID => $user->getId()])
            ->findOne();

        $this->assertNotNull($request);
        $this->assertEquals('2026-01-01 13:00:00', $request->getExpiresAt()?->toString());

        // Not expired yet.
        $now = DateTime::fromString('2026-01-01 11:00:00');

        try {
            $service->request('test.user@example.com', 'test-user', null);

            $this->fail("A second request allowed while the first one is not expired.");
        } catch (ForbiddenSilent $e) {
            $this->assertEquals('Already-Sent', $e->getMessage());
        }

        $this->assertEquals(1, $sentCount);
        $this->assertEquals($request->getId(), $service->getRequest($request->getRequestId())->getId());

        // The last valid moment.
        $now = DateTime::fromString('2026-01-01 13:00:00');

        $this->assertEquals($request->getId(), $service->getRequest($request->getRequestId())->getId());

        // Expired. The cleanup job has not run, the record still exists.
        $now = DateTime::fromString('2026-01-01 13:00:01');

        try {
            $service->getRequest($request->getRequestId());

            $this->fail("An expired request is found.");
        } catch (NotFound) {}

        $this->assertNotNull($em->getEntityById(PasswordChangeRequest::ENTITY_TYPE, $request->getId()));

        // An expired request does not block a new one.
        $this->assertTrue($service->request('test.user@example.com', 'test-user', null));
        $this->assertEquals(2, $sentCount);

        $newRequest = $em->getRDBRepositoryByClass(PasswordChangeRequest::class)
            ->where([
                PasswordChangeRequest::ATTR_USER_ID => $user->getId(),
                Attribute::ID . '!=' => $request->getId(),
            ])
            ->findOne();

        $this->assertNotNull($newRequest);
        $this->assertEquals('2026-01-01 16:00:01', $newRequest->getExpiresAt()?->toString());
        $this->assertEquals($newRequest->getId(), $service->getRequest($newRequest->getRequestId())->getId());
    }

    /**
     * @noinspection PhpUnhandledExceptionInspection
     */
    public function testChangePasswordByExpiredRequest(): void
    {
        $now = DateTime::fromString('2026-01-01 10:00:00');
        $sentCount = 0;

        $this->reCreateApplicationWithClockAndSender($now, $sentCount);

        $em = $this->getEntityManager();
        $if = $this->getInjectableFactory();

        $passwordHash = $if->create(PasswordHash::class);

        $user = $this->createRecoveryUser();

        $user->set(User::FIELD_PASSWORD, $passwordHash->hash('old-password'));

        $em->saveEntity($user);

        $request = $if->create(RecoveryService::class)->createRequestForNewUser($user);

        $this->assertEquals('2026-01-03 10:00:00', $request->getExpiresAt()?->toString());

        $this->assertFalse($this->isChangePasswordPageNotFound($request->getRequestId()));

        $now = DateTime::fromString('2026-01-03 10:00:01');

        $this->assertTrue($this->isChangePasswordPageNotFound($request->getRequestId()));

        $apiRequest = $this->createRequest(
            method: 'POST',
            headers: ['Content-Type' => 'application/json'],
            body: Json::encode([
                'requestId' => $request->getRequestId(),
                'password' => 'new-password',
            ]),
            resourcePath: '/User/changePasswordByRequest',
        );

        try {
            $if->create(PostChangePasswordByRequest::class)->process($apiRequest);

            $this->fail("Password changed by an expired request.");
        } catch (NotFound) {}

        $em->refreshEntity($user);

        $this->assertTrue($passwordHash->verify('old-password', $user->getPassword()));
    }

    /**
     * The clock returns the current value of the passed variable, so tests can move the time.
     */
    private function reCreateApplicationWithClockAndSender(DateTime &$now, int &$sentCount): void
    {
        $clock = $this->createMock(Clock::class);

        $clock->expects(self::any())
            ->method('now')
            ->willReturnCallback(function () use (&$now) {
                return $now->toDateTime();
            });

        $sender = $this->createMock(Sender::class);

        $sender->expects(self::any())
            ->method('send')
            ->willReturnCallback(function () use (&$sentCount) {
                $sentCount++;
            });

        $emailSender = $this->createMock(EmailSender::class);

        $emailSender->expects(self::any())
            ->method('hasSystemSmtp')
            ->willReturn(true);

        $emailSender->expects(self::any())
            ->method('create')
            ->willReturn($sender);

        $this->reCreateApplication(
            reuse: true,
            binding: $this->prepareBinding(function (Binder $binder) use ($clock, $emailSender) {
                $binder
                    ->bindInstance(Clock::class, $clock)
                    ->bindInstance(EmailSender::class, $emailSender);
            }),
        );
    }

    private function createRecoveryUser(): User
    {
        $em = $this->getEntityManager();

        $user = $em->getRDBRepositoryByClass(User::class)
            ->getNew()
            ->setUserName('test-user')
            ->setType(User::TYPE_REGULAR)
            ->setEmailAddressGroup(
                EmailAddressGroup::create([
                    EmailAddress::create('test.user@example.com'),
                ])
            );

        $em->saveEntity($user);

        return $user;
    }

    /**
     * @noinspection PhpUnhandledExceptionInspection
     */
    private function isChangePasswordPageNotFound(string $requestId): bool
    {
        $request = $this->createRequest(
            method: 'GET',
            queryParams: [
                'entryPoint' => 'changePassword',
                'id' => $requestId,
            ],
        );

        $response = $this->createResponse();

        $this->getInjectableFactory()
            ->create(ChangePassword::class)
            ->run($request, $response);

        $body = (string) $response->getBody();

        if (str_contains($body, '"notFound":true')) {
            return true;
        }

        $this->assertStringContainsString('"notFound":false', $body);

        return false;
    }

    private function createAuthToken(string $userId): string
    {
        $authToken = $this->getContainer()
            ->getByClass(Manager::class)
            ->create(
                Data::create([
                    'userId' => $userId,
                    'passwordVersion' => 1,
                ])
            );

        return $authToken->getToken();
    }

    private function fetchAuthToken(string $token): AuthToken
    {
        $authToken = $this->getEntityManager()
            ->getRDBRepositoryByClass(AuthToken::class)
            ->where([AuthToken::FIELD_TOKEN => $token])
            ->findOne();

        $this->assertNotNull($authToken);

        return $authToken;
    }

    private function countActiveAuthTokens(string $userId): int
    {
        return $this->getEntityManager()
            ->getRDBRepositoryByClass(AuthToken::class)
            ->where([
                AuthToken::ATTR_USER_ID => $userId,
                AuthToken::FIELD_IS_ACTIVE => true,
            ])
            ->count();
    }

    /**
     * @return array{RefreshToken, AccessToken}
     */
    private function createOAuthTokens(User $user): array
    {
        $em = $this->getEntityManager();

        $refreshToken = $em->getRDBRepositoryByClass(RefreshToken::class)
            ->getNew()
            ->setUser($user);

        $accessToken = $em->getRDBRepositoryByClass(AccessToken::class)
            ->getNew()
            ->setUser($user);

        $em->saveEntity($refreshToken);
        $em->saveEntity($accessToken);

        return [$refreshToken, $accessToken];
    }

    /**
     * @noinspection PhpUnhandledExceptionInspection
     */
    private function processSoftDeleted(RecoveryService $service): void
    {
        $em = $this->getEntityManager();

        // A user whose email address relation is soft-deleted.
        $user = $em->getRDBRepositoryByClass(User::class)
            ->getNew()
            ->setUserName('test-user-deleted')
            ->setType(User::TYPE_REGULAR)
            ->setEmailAddressGroup(
                EmailAddressGroup::create([
                    EmailAddress::create('test.user.deleted@example.com'),
                ])
            );

        $em->saveEntity($user);

        $updateQuery = UpdateBuilder::create()
            ->in(EmailAddressEntity::RELATION_ENTITY_EMAIL_ADDRESS)
            ->set([Attribute::DELETED => true])
            ->where([
                'entityId' => $user->getId(),
                'entityType' => User::ENTITY_TYPE,
            ])
            ->build();

        $affectedCount = $em->getQueryExecutor()->execute($updateQuery)->rowCount();

        $this->assertEquals(1, $affectedCount);

        try {
            $service->request('test.user.deleted@example.com', 'test-user-deleted', null);

            $this->fail("Address with a soft-deleted relation matched.");
        } catch (NotFound) {}

        $requestCount = $em->getRDBRepositoryByClass(PasswordChangeRequest::class)
            ->where([PasswordChangeRequest::ATTR_USER_ID => $user->getId()])
            ->count();

        $this->assertEquals(0, $requestCount);
    }
}
