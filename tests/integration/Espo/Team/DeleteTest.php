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

namespace tests\integration\Espo\Team;

use Espo\Core\Exceptions\Conflict;
use Espo\Core\MassAction\Params as MassActionParams;
use Espo\Core\MassAction\Service as MassActionService;
use Espo\Core\MassAction\ServiceParams;
use Espo\Core\Record\ServiceContainer;
use Espo\Core\Select\SearchParams;
use Espo\Entities\Team;
use Espo\Entities\User;
use tests\integration\Core\BaseTestCase;

class DeleteTest extends BaseTestCase
{
    public function testDeleteWithUsers(): void
    {
        [$team] = $this->prepare();

        $service = $this->getContainer()
            ->getByClass(ServiceContainer::class)
            ->getByClass(Team::class);

        $this->expectException(Conflict::class);

        $service->delete($team->getId());
    }

    public function testDeleteWithoutUsers(): void
    {
        [, $team] = $this->prepare();

        $service = $this->getContainer()
            ->getByClass(ServiceContainer::class)
            ->getByClass(Team::class);

        $service->delete($team->getId());

        $this->assertNull($this->getEntityManager()->getEntityById(Team::ENTITY_TYPE, $team->getId()));
    }

    public function testMassDeleteByIds(): void
    {
        [$team1, $team2] = $this->prepare();

        $params = MassActionParams::createWithIds(Team::ENTITY_TYPE, [$team1->getId(), $team2->getId()]);

        $this->processMassDelete($params, $team1, $team2);
    }

    public function testMassDeleteBySearchParams(): void
    {
        [$team1, $team2] = $this->prepare();

        $params = MassActionParams::createWithSearchParams(Team::ENTITY_TYPE, SearchParams::create());

        $this->processMassDelete($params, $team1, $team2);
    }

    public function testMassDeleteAllWithUsers(): void
    {
        [$team] = $this->prepare();

        $params = MassActionParams::createWithIds(Team::ENTITY_TYPE, [$team->getId()]);

        $result = $this->getInjectableFactory()
            ->create(MassActionService::class)
            ->process(Team::ENTITY_TYPE, 'delete', ServiceParams::create($params), (object) [])
            ->getResult();

        $this->assertNotNull($result);
        $this->assertEquals(0, $result->getCount());
        $this->assertNotNull($this->getEntityManager()->getEntityById(Team::ENTITY_TYPE, $team->getId()));
    }

    private function processMassDelete(MassActionParams $params, Team $teamWithUsers, Team $teamWithoutUsers): void
    {
        $result = $this->getInjectableFactory()
            ->create(MassActionService::class)
            ->process(Team::ENTITY_TYPE, 'delete', ServiceParams::create($params), (object) [])
            ->getResult();

        $this->assertNotNull($result);
        $this->assertEquals(1, $result->getCount());

        if ($params->hasIds()) {
            $this->assertEquals([$teamWithoutUsers->getId()], $result->getIds());
        }

        $em = $this->getEntityManager();

        $this->assertNotNull($em->getEntityById(Team::ENTITY_TYPE, $teamWithUsers->getId()));
        $this->assertNull($em->getEntityById(Team::ENTITY_TYPE, $teamWithoutUsers->getId()));
    }

    /**
     * @return array{Team, Team}
     */
    private function prepare(): array
    {
        $em = $this->getEntityManager();

        $team1 = $em->getRDBRepositoryByClass(Team::class)->getNew();
        $team1->setName('Team 1');
        $em->saveEntity($team1);

        $team2 = $em->getRDBRepositoryByClass(Team::class)->getNew();
        $team2->setName('Team 2');
        $em->saveEntity($team2);

        $user = $this->createUser('tester');

        $em->getRelation($team1, Team::LINK_USERS)->relate($user);

        $this->createUser([
            'userName' => 'admin-tester',
            'type' => User::TYPE_ADMIN,
        ]);

        $this->authenticate('admin-tester');

        $em = $this->getEntityManager();

        /** @var array{Team, Team} */
        return [
            $em->getRDBRepositoryByClass(Team::class)->getById($team1->getId()),
            $em->getRDBRepositoryByClass(Team::class)->getById($team2->getId()),
        ];
    }
}
