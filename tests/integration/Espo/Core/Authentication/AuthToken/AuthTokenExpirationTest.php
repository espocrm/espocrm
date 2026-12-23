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

namespace tests\integration\Espo\Core\Authentication\AuthToken;

use Espo\Classes\Jobs\AuthTokenControl;
use Espo\Core\Field\DateTime;
use Espo\Core\ORM\Repository\Option\SaveOption;
use Espo\Entities\AuthToken;
use tests\integration\Core\BaseTestCase;

class AuthTokenExpirationTest extends BaseTestCase
{
    public function testExpiration(): void
    {
        $this->setConfigParams([
            'authTokenLifetime' => 24,
            'authTokenMaxIdleTime' => 48,
        ]);

        $oldUsed = $this->createToken(240, 0);
        $youngIdle = $this->createToken(10, 100);
        $youngUsed = $this->createToken(1, 0);

        $this->getInjectableFactory()->create(AuthTokenControl::class)->run();

        $this->assertFalse($this->isActive($oldUsed));
        $this->assertFalse($this->isActive($youngIdle));
        $this->assertTrue($this->isActive($youngUsed));
    }

    private function createToken(int $createdHoursAgo, int $idleHours): AuthToken
    {
        $em = $this->getEntityManager();

        $token = $em->getRDBRepositoryByClass(AuthToken::class)->getNew();

        $token
            ->setUserId('user-id')
            ->setToken('token-' . uniqid())
            ->setIsActive(true)
            ->set('createdAt', DateTime::createNow()->addHours(-$createdHoursAgo)->toString())
            ->set('lastAccess', DateTime::createNow()->addHours(-$idleHours)->toString());

        $em->saveEntity($token, [SaveOption::IMPORT => true]);

        return $token;
    }

    private function isActive(AuthToken $token): bool
    {
        $token = $this->getEntityManager()
            ->getRDBRepositoryByClass(AuthToken::class)
            ->getById($token->getId());

        $this->assertNotNull($token);

        return $token->isActive();
    }
}
