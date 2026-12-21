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

namespace tests\integration\Espo\Core\Authentication\Ldap;

use Espo\Core\Api\Method;
use Espo\Core\Api\RequestWrapper;
use Espo\Core\Api\Response;
use Espo\Core\ApplicationUser;
use Espo\Core\Authentication\Authentication;
use Espo\Core\Authentication\AuthenticationData;
use Espo\Core\Authentication\HeaderKey;
use Espo\Core\Authentication\Ldap\Client;
use Espo\Core\Authentication\Ldap\ClientFactory;
use Espo\Core\Authentication\Ldap\LdapLogin;
use Espo\Core\Authentication\Result;
use Espo\Core\Binding\Binder;
use Espo\Core\ORM\DatabaseParamsFactory;
use Espo\Core\Utils\Database\Platform;
use Espo\Core\Utils\PasswordHash;
use Espo\Entities\AuthToken;
use Espo\Entities\User;
use ArrayIterator;
use Laminas\Ldap\Collection;
use Laminas\Ldap\Exception\LdapException;
use tests\integration\Core\BaseTestCase;

/**
 * By default, the LDAP client fails to bind, so password logins go through the admin fallback.
 * Setting an LDAP user DN makes binds succeed and the user search return that DN.
 */
class LdapLoginTest extends BaseTestCase
{
    private const string COOKIE_AUTH_TOKEN_SECRET = 'auth-token-secret';

    private const string USERNAME = 'test';
    private const string PASSWORD = 'test-password';
    private const string LDAP_PASSWORD = 'ldap-password';

    private ?string $ldapUserDn = null;

    /** @var array<string, string[]> */
    private array $ldapUserEntry = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->setConfigParams([
            'authenticationMethod' => LdapLogin::NAME,
            'ldapHost' => 'localhost',
        ]);

        $client = $this->createMock(Client::class);

        $client
            ->method('bind')
            ->willReturnCallback(function () use ($client) {
                if ($this->ldapUserDn === null) {
                    throw new LdapException();
                }

                return $client;
            });

        $client
            ->method('search')
            ->willReturnCallback(fn () => $this->createSearchResult(
                $this->ldapUserDn !== null ? [['dn' => $this->ldapUserDn]] : []
            ));

        $client
            ->method('getEntry')
            ->willReturnCallback(fn () => $this->ldapUserEntry);

        $clientFactory = $this->createMock(ClientFactory::class);
        $clientFactory->method('create')->willReturn($client);

        $applicationUser = $this->createMock(ApplicationUser::class);

        $this->reCreateApplication(
            reuse: true,
            noUser: true,
            binding: $this->prepareBinding(function (Binder $binder) use ($clientFactory, $applicationUser) {
                $binder
                    ->bindInstance(ClientFactory::class, $clientFactory)
                    ->bindInstance(ApplicationUser::class, $applicationUser);
            }),
        );
    }

    public function testAdminFallbackSuccess(): void
    {
        $user = $this->createTestUser(User::TYPE_ADMIN);

        $result = $this->logInByPassword(self::USERNAME, self::PASSWORD);

        $this->assertTrue($result->isSuccess());
        $this->assertEquals($user->getId(), $result->getUser()?->getId());
    }

    public function testAdminFallbackFailWrongPassword(): void
    {
        $this->createTestUser(User::TYPE_ADMIN);

        $result = $this->logInByPassword(self::USERNAME, 'wrong');

        $this->assertTrue($result->isFail());
    }

    public function testAdminFallbackFailRegularUser(): void
    {
        $this->createTestUser(User::TYPE_REGULAR);

        $result = $this->logInByPassword(self::USERNAME, self::PASSWORD);

        $this->assertTrue($result->isFail());
    }

    public function testAuthTokenSuccess(): void
    {
        $user = $this->createTestUser(User::TYPE_ADMIN);

        [$token, $secret] = $this->obtainToken(self::USERNAME);

        $result = $this->logInByToken(self::USERNAME, $token, $secret);

        $this->assertTrue($result->isSuccess());
        $this->assertEquals($user->getId(), $result->getUser()?->getId());
    }

    public function testAuthTokenFailAfterPasswordChange(): void
    {
        $user = $this->createTestUser(User::TYPE_ADMIN);

        [$token, $secret] = $this->obtainToken(self::USERNAME);

        $passwordHash = $this->getInjectableFactory()->create(PasswordHash::class);

        $user->set(User::FIELD_PASSWORD, $passwordHash->hash('new-password'));
        $this->getEntityManager()->saveEntity($user);

        $result = $this->logInByToken(self::USERNAME, $token, $secret);

        $this->assertTrue($result->isFail());
    }

    public function testLdapSuccessCaseInsensitive(): void
    {
        $user = $this->createTestUser(User::TYPE_ADMIN);

        $this->ldapUserDn = 'uid=Test,dc=example,dc=com';

        $result = $this->logInByPassword('Test', self::LDAP_PASSWORD);

        if ($this->isCaseSensitiveDatabase()) {
            $this->assertTrue($result->isFail());

            return;
        }

        $this->assertTrue($result->isSuccess());
        $this->assertEquals($user->getId(), $result->getUser()?->getId());
    }

    public function testLdapFailAccentInsensitiveMatch(): void
    {
        $this->createTestUser(User::TYPE_ADMIN);

        $this->ldapUserDn = 'uid=tést,dc=example,dc=com';

        $result = $this->logInByPassword('tést', self::LDAP_PASSWORD);

        $this->assertTrue($result->isFail());
    }

    public function testLdapFailAccentInsensitiveMatchWithUserCreation(): void
    {
        $this->setConfigParams([
            'ldapCreateEspoUser' => true,
            'ldapUserNameAttribute' => 'uid',
        ]);

        $user = $this->createTestUser(User::TYPE_ADMIN);

        $userCount = $this->getEntityManager()->getRDBRepositoryByClass(User::class)->count();

        $this->ldapUserDn = 'uid=tést,dc=example,dc=com';
        $this->ldapUserEntry = ['uid' => ['tést']];

        $result = $this->logInByPassword('tést', self::LDAP_PASSWORD);

        $this->assertNotEquals($user->getId(), $result->getUser()?->getId());

        if ($this->isCaseSensitiveDatabase()) {
            return;
        }

        $this->assertTrue($result->isFail());
        $this->assertEquals($userCount, $this->getEntityManager()->getRDBRepositoryByClass(User::class)->count());
    }

    /**
     * PostgreSQL compares strings exactly, so the user lookup never matches a different-case or different-accent
     * username there.
     */
    private function isCaseSensitiveDatabase(): bool
    {
        $platform = $this->getInjectableFactory()
            ->create(DatabaseParamsFactory::class)
            ->create()
            ->getPlatform();

        return $platform === Platform::POSTGRESQL;
    }

    private function createTestUser(string $type): User
    {
        return $this->createUser([
            User::FIELD_USER_NAME => self::USERNAME,
            User::FIELD_PASSWORD => self::PASSWORD,
            User::FIELD_TYPE => $type,
        ]);
    }

    /**
     * @return array{string, string}
     */
    private function obtainToken(string $username): array
    {
        $result = $this->logInByPassword($username, self::PASSWORD);

        $this->assertTrue($result->isSuccess());

        $token = $result->getUser()?->get(User::FIELD_TOKEN);

        $this->assertIsString($token);

        $secret = $this->getEntityManager()
            ->getRDBRepositoryByClass(AuthToken::class)
            ->where([AuthToken::FIELD_TOKEN => $token])
            ->findOne()
            ?->getSecret();

        $this->assertIsString($secret);

        return [$token, $secret];
    }

    /**
     * @param array<int, array<string, mixed>> $items
     */
    private function createSearchResult(array $items): Collection
    {
        $iterator = new ArrayIterator($items);

        $collection = $this->createMock(Collection::class);

        $collection->method('count')->willReturn(count($items));
        $collection->method('rewind')->willReturnCallback(fn () => $iterator->rewind());
        $collection->method('valid')->willReturnCallback(fn () => $iterator->valid());
        $collection->method('current')->willReturnCallback(fn () => $iterator->current());
        $collection->method('key')->willReturnCallback(fn () => $iterator->key());
        $collection->method('next')->willReturnCallback(fn () => $iterator->next());

        return $collection;
    }

    private function logInByPassword(string $username, string $password): Result
    {
        return $this->getInjectableFactory()->create(Authentication::class)->login(
            data: AuthenticationData::create()
                ->withUsername($username)
                ->withPassword($password),
            request: $this->createLoginRequest(
                headers: [HeaderKey::AUTHORIZATION => 'any'],
            ),
            response: $this->createMock(Response::class),
        );
    }

    private function logInByToken(string $username, string $token, string $secret): Result
    {
        return $this->getInjectableFactory()->create(Authentication::class)->login(
            data: AuthenticationData::create()
                ->withUsername($username)
                ->withPassword($token),
            request: $this->createLoginRequest(
                cookieParams: [self::COOKIE_AUTH_TOKEN_SECRET => $secret],
            ),
            response: $this->createMock(Response::class),
        );
    }

    /**
     * @param array<string, string> $headers
     * @param array<string, string> $cookieParams
     */
    private function createLoginRequest(
        array $headers = [],
        array $cookieParams = [],
    ): RequestWrapper {

        return $this->createRequest(
            method: Method::GET,
            headers: [
                HeaderKey::CREATE_TOKEN_SECRET => 'true',
                ...$headers,
            ],
            cookieParams: $cookieParams,
        );
    }
}
