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


namespace Espo\Tools\EmailAccount;

use Espo\Core\Acl;
use Espo\Core\Api\Request;
use Espo\Core\Exceptions\BadRequest;
use Espo\Core\Exceptions\Forbidden;
use Espo\Core\Mail\Account\Storage\Params;
use Espo\Entities\EmailAccount;
use Espo\Entities\InboundEmail;
use Espo\Entities\User;
use stdClass;

/**
 * @internal
 */
class ConnectionRequestHelper
{
    private const string SCOPE_EMAIL_ACCOUNT_SCOPE = 'EmailAccountScope';

    public function __construct(
        private Acl $acl,
        private User $user,
    ) {}

    /**
     * @return EmailAccount::ENTITY_TYPE|InboundEmail::ENTITY_TYPE
     * @throws BadRequest
     * @throws Forbidden
     */
    public function getEntityType(Request $request): string
    {
        $entityType = $request->getRouteParam('entityType');

        if ($entityType === EmailAccount::ENTITY_TYPE) {
            if (!$this->acl->check(self::SCOPE_EMAIL_ACCOUNT_SCOPE)) {
                throw new Forbidden();
            }

            return $entityType;
        }

        if ($entityType === InboundEmail::ENTITY_TYPE) {
            if (!$this->user->isEffectiveAdmin()) {
                throw new Forbidden();
            }

            return $entityType;
        }

        throw new BadRequest();
    }

    public function getParams(string $entityType, stdClass $data): Params
    {
        $builder = Params::createBuilder()
            ->setHost($data->host ?? null)
            ->setPort($data->port ?? null)
            ->setSecurity($data->security ?? null)
            ->setUsername($data->username ?? null)
            ->setPassword($data->password ?? null)
            ->setId($data->id ?? null);

        if ($entityType === EmailAccount::ENTITY_TYPE) {
            $builder
                ->setEmailAddress($data->emailAddress ?? null)
                ->setUserId($data->userId ?? null);
        }

        return $builder->build();
    }
}
