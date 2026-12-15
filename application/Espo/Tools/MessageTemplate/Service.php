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


namespace Espo\Tools\MessageTemplate;

use Espo\Core\Exceptions\Forbidden;
use Espo\Core\Exceptions\NotFound;
use Espo\Core\Utils\Config;
use Espo\Core\Utils\Metadata;
use Espo\Core\Utils\TemplateFileManager;
use Espo\Entities\User;
use stdClass;

class Service
{
    private const string PART_SUBJECT = 'subject';
    private const string PART_BODY = 'body';

    public function __construct(
        private Metadata $metadata,
        private TemplateFileManager $templateFileManager,
        private Config $config,
        private User $user,
    ) {}

    /**
     * @return stdClass & object{body: string, subject: string}
     * @throws NotFound
     */
    public function get(string $name, ?string $scope): stdClass
    {
        $this->assertExists($name, $scope);

        return $this->read($name, $scope);
    }

    /**
     * @throws NotFound
     * @throws Forbidden
     */
    public function save(string $name, ?string $scope, ?string $subject, ?string $body): void
    {
        $this->assertExists($name, $scope);
        $this->assertCanSave($name);

        if ($subject !== null) {
            $this->templateFileManager->saveTemplate($name, self::PART_SUBJECT, $subject, $scope);
        }

        if ($body !== null) {
            $this->templateFileManager->saveTemplate($name, self::PART_BODY, $body, $scope);
        }
    }

    /**
     * @return stdClass & object{body: string, subject: string} The default template.
     * @throws NotFound
     */
    public function resetToDefault(string $name, ?string $scope): stdClass
    {
        $this->assertExists($name, $scope);

        if ($this->hasSubject($name)) {
            $this->templateFileManager->resetTemplate($name, self::PART_SUBJECT, $scope);
        }

        $this->templateFileManager->resetTemplate($name, self::PART_BODY, $scope);

        return $this->read($name, $scope);
    }

    /**
     * @param string $name
     * @param string|null $scope
     * @return stdClass & object{body: string, subject: string}
     */
    private function read(string $name, ?string $scope): stdClass
    {
        $data = (object) [];

        $data->body = $this->templateFileManager->getTemplate($name, self::PART_BODY, $scope);

        if ($this->hasSubject($name)) {
            $data->subject = $this->templateFileManager->getTemplate($name, self::PART_SUBJECT, $scope);
        }

        /** @var stdClass & object{body: string, subject: string} */
        return $data;
    }

    private function hasSubject(string $name): bool
    {
        return !$this->metadata->get("app.templates.$name.noSubject");
    }

    /**
     * @throws NotFound
     */
    private function assertExists(string $name, ?string $scope): void
    {
        if (!preg_match('/^[a-zA-Z0-9]+$/', $name)) {
            throw new NotFound("Template `$name` does not exist.");
        }

        if ($this->metadata->get("app.templates.$name") === null) {
            throw new NotFound("Template `$name` does not exist.");
        }

        if ($scope !== null && !$this->metadata->get(['scopes', $scope, 'entity'])) {
            throw new NotFound("Entity type `$scope` does not exist.");
        }
    }

    /**
     * @throws Forbidden
     */
    private function assertCanSave(string $name): void
    {
        if (
            $name === 'passwordChangeLink' &&
            $this->config->get('restrictedMode') &&
            !$this->user->isSuperAdmin()
        ) {
            throw new Forbidden();
        }
    }
}
