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

namespace Espo\Core\Utils\Client;

use Closure;
use DevTheorem\Handlebars\Handlebars;
use Espo\Core\Utils\Config\SystemConfig;
use Espo\Core\Utils\File\Exceptions\PermissionError;
use Espo\Core\Utils\File\Manager as FileManager;
use Espo\Core\Utils\Log;

/**
 * @internal
 */
class RendererProvider
{
    private string $filePath = 'html/main.hbs';
    private string $cacheFilePath = 'data/cache/application/main-page.php';

    public function __construct(
        private FileManager $fileManager,
        private SystemConfig $systemConfig,
        private Log $log,
    ) {}

    public function get(): Closure
    {
        if ($this->systemConfig->useCache()) {
            $renderer = $this->getWithCacheOn();

            if ($renderer) {
                return $renderer;
            }
        }

        return $this->compile();
    }

    private function getWithCacheOn(): ?Closure
    {
        if (!$this->fileManager->isFile($this->cacheFilePath)) {
            $templateContent = $this->fileManager->getContents($this->filePath);

            $precompiled = Handlebars::precompile($templateContent);

            $code = "<?php " . $precompiled;

            $stored = false;

            try {
                $stored = $this->fileManager->putContents($this->cacheFilePath, $code, LOCK_EX, true);
            } catch (PermissionError) {
                $this->log->warning("No permission to write '$this->cacheFilePath'.");
            }

            if (!$stored) {
                return Handlebars::template($precompiled);
            }
        }

        if ($this->fileManager->isFile($this->cacheFilePath)) {
            $renderer = include $this->cacheFilePath;

            if (!$renderer instanceof Closure) {
                $this->log->warning("Bad compiled template in '$this->cacheFilePath'.");

                return null;
            }

            return $renderer;
        }

        return null;
    }

    private function compile(): Closure
    {
        $templateContent = $this->fileManager->getContents($this->filePath);

        return Handlebars::compile($templateContent);
    }
}
