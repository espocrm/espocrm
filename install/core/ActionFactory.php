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

use Espo\Core\Binding\BindingContainerBuilder;
use Espo\Core\Binding\ContextualBinder;
use Espo\Core\InjectableFactory;

require_once 'install/core/Action.php';
require_once 'install/core/TemplateData.php';

class ActionFactory
{
    private const string DIR = 'install/core/actions';

    /**
     * @param array<string, array<string, mixed>> $languages
     * @param array<string, array<string, mixed>> $sanitizedLanguages
     */
    public function __construct(
        private InjectableFactory $injectableFactory,
        private Installer $installer,
        private PostData $postData,
        private SystemHelper $systemHelper,
        private TemplateData $templateData,
        private array $languages,
        private array $sanitizedLanguages,
    ) {}

    public function create(string $name): Action
    {
        $className = $this->getClassName($name);

        $binding = BindingContainerBuilder::create()
            ->bindInstance(Installer::class, $this->installer)
            ->bindInstance(PostData::class, $this->postData)
            ->bindInstance(SystemHelper::class, $this->systemHelper)
            ->bindInstance(TemplateData::class, $this->templateData)
            ->inContext($className, function (ContextualBinder $binder) {
                $binder->bindValue('$languages', $this->languages);
                $binder->bindValue('$sanitizedLanguages', $this->sanitizedLanguages);
            })
            ->build();

        return $this->injectableFactory->createWithBinding($className, $binding);
    }

    /**
     * @return class-string<Action>
     */
    private function getClassName(string $name): string
    {
        if (!preg_match('/^[a-zA-Z0-9]+$/', $name)) {
            throw new RuntimeException("Bad action name '$name'.");
        }

        $className = ucfirst($name);

        $file = self::DIR . '/' . $className . '.php';

        if (!file_exists($file)) {
            throw new RuntimeException("Action '$name' does not exist.");
        }

        require_once $file;

        if (!is_subclass_of($className, Action::class)) {
            throw new RuntimeException("Class '$className' does not implement Action.");
        }

        return $className;
    }
}
