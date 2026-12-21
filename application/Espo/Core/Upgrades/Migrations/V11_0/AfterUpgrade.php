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

namespace Espo\Core\Upgrades\Migrations\V11_0;

use Espo\Core\Authentication\Ldap\LdapLogin;
use Espo\Core\Authentication\Util\UsernameUtil;
use Espo\Core\Name\Field;
use Espo\Core\Upgrades\Migration\Script;
use Espo\Core\Utils\Config;
use Espo\Core\Utils\Log;
use Espo\Entities\User;
use Espo\ORM\EntityManager;
use Espo\ORM\Name\Attribute;
use Espo\ORM\Query\UpdateBuilder;

class AfterUpgrade implements Script
{
    public function __construct(
        private EntityManager $entityManager,
        private Config $config,
        private Log $log,
        private UsernameUtil $usernameUtil,
    ) {}

    public function run(): void
    {
        $this->normalizeLdapUsernames();
    }

    /**
     * Users created by LDAP before usernames were normalized may have a not normalized username.
     * Store normalized usernames for them.
     */
    private function normalizeLdapUsernames(): void
    {
        if ($this->config->get('authenticationMethod') !== LdapLogin::NAME) {
            return;
        }

        $users = $this->entityManager
            ->getRDBRepositoryByClass(User::class)
            ->select([
                Attribute::ID,
                User::FIELD_USER_NAME,
            ])
            ->where([
                Field::CREATED_BY . 'Id' => null,
                User::FIELD_TYPE . '!=' => [
                    User::TYPE_API,
                    User::TYPE_SYSTEM,
                    User::TYPE_SUPER_ADMIN,
                ],
            ])
            ->sth()
            ->find();

        foreach ($users as $user) {
            $this->normalizeUsername($user);
        }
    }

    private function normalizeUsername(User $user): void
    {
        $username = $user->getUserName();

        if ($username === null) {
            return;
        }

        $normalized = $this->usernameUtil->normalize($username);

        if ($normalized === $username) {
            return;
        }

        if (!$this->usernameUtil->isLengthAllowed($normalized)) {
            $this->log->warning("Username '{username}' cannot be normalized, '{normalized}' is too long.", [
                'username' => $username,
                'normalized' => $normalized,
            ]);

            return;
        }

        if ($this->isUsernameTaken($normalized, $user->getId())) {
            $this->log->warning("Username '{username}' cannot be normalized, '{normalized}' is taken.", [
                'username' => $username,
                'normalized' => $normalized,
            ]);

            return;
        }

        $query = UpdateBuilder::create()
            ->in(User::ENTITY_TYPE)
            ->set([User::FIELD_USER_NAME => $normalized])
            ->where([Attribute::ID => $user->getId()])
            ->build();

        $this->entityManager->getQueryExecutor()->execute($query);
    }

    private function isUsernameTaken(string $username, string $excludeId): bool
    {
        return (bool) $this->entityManager
            ->getRDBRepositoryByClass(User::class)
            ->select([Attribute::ID])
            ->where([
                User::FIELD_USER_NAME => $username,
                Attribute::ID . '!=' => $excludeId,
            ])
            ->findOne();
    }
}
