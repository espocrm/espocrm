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

use Espo\Core\Utils\Client\LoaderParamsProvider;
use Espo\Core\Utils\Json;
use Espo\Core\Utils\Util;
use Espo\Core\Utils\Client\DevModeJsFileListProvider;
use Espo\Core\Utils\File\Manager as FileManager;

require_once 'install/core/PostData.php';
require_once 'install/core/SystemHelper.php';
require_once 'install/core/Utils.php';
require_once 'install/core/Installer.php';
require_once 'install/core/TemplateData.php';
require_once 'install/core/ActionFactory.php';

class EntryRunner
{
    public function run(?PostData $postData = null): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }

        $postData ??= new PostData();

        $actionName = $this->getAction($postData);

        $this->checkAction($actionName);

        // Temp save all settings.
        $ignoredFields = [
            'installProcess',
            'dbName',
            'hostName',
            'dbUserName',
            'dbUserPass',
            'dbDriver',
        ];

        // A whitespace is a valid value for these fields.
        $notTrimmedFields = [
            'thousandSeparator',
            'decimalMark',
        ];

        $allPostData = $postData->getAll();

        if (!empty($allPostData)) {
            foreach ($allPostData as $key => $val) {
                if (in_array($key, $ignoredFields)) {
                    continue;
                }

                $_SESSION['install'][$key] = in_array($key, $notTrimmedFields) ? $val : trim($val);
            }
        }

        [$languages, $sanitizedLanguages] = $this->prepareLanguages();

        $this->checkPhpVersion($sanitizedLanguages['messages']['phpVersion'] ?? '?');

        $systemHelper = new SystemHelper();

        $this->checkWritable($systemHelper, $sanitizedLanguages['messages']['Bad init Permission'] ?? '');

        $installer = new Installer();

        $this->checkIfAppWasInstalled($installer);

        $_SESSION['install']['installProcess'] = true;

        /** @var array<string, mixed> $scriptOptions Options passed to the InstallScript. */
        $scriptOptions = [
            'action' => $actionName,
            'langs' => $languages,
        ];

        switch ($actionName) {
            case 'step3':
            case 'errors':
            case 'setupConfirmation':
                $scriptOptions['modRewriteUrl'] = $systemHelper->getModRewriteUrl();
                $scriptOptions['apiPath'] = $systemHelper->getApiPath();
                $scriptOptions['serverType'] = $systemHelper->getServerType();
                $scriptOptions['OS'] = $systemHelper->getOS();

                break;
        }

        $templateData = new TemplateData();

        $actionFactory = new ActionFactory(
            injectableFactory: $installer->getInjectableFactory(),
            installer: $installer,
            postData: $postData,
            systemHelper: $systemHelper,
            templateData: $templateData,
            languages: $languages,
            sanitizedLanguages: $sanitizedLanguages,
        );

        // Before the action, as an action can clear the session.
        $theme = $this->getTheme();

        $actionFactory->create($actionName)->run();

        $this->processRender(
            installer: $installer,
            sanitizedLanguages: $sanitizedLanguages,
            actionName: $actionName,
            templateData: $templateData,
            scriptOptions: $scriptOptions,
            theme: $theme,
        );
    }

    /**
     * @return array{mixed, mixed}
     */
    private function prepareLanguages(): array
    {
        $userLang = (!empty($_SESSION['install']['user-lang'])) ? $_SESSION['install']['user-lang'] : 'en_US';

        require_once 'install/core/Language.php';

        $language = new Language();

        $languages = $language->get($userLang);

        $sanitizedLanguages = Util::sanitizeHtml($languages);

        return [$languages, $sanitizedLanguages];
    }

    private function checkPhpVersion(string $phpVersion): void
    {
        $systemConfig = include('application/Espo/Resources/defaults/systemConfig.php');

        if (
            !isset($systemConfig['requiredPhpVersion']) ||
            !version_compare(PHP_VERSION, $systemConfig['requiredPhpVersion'], '<')
        ) {
            return;
        }

        $message = str_replace(
            search: "{minVersion}",
            replace: $systemConfig['requiredPhpVersion'],
            subject: $phpVersion,
        ) . ".\n";

        die($message);
    }

    private function checkIfAppWasInstalled(Installer $installer): void
    {
        if (!$installer->isInstalled() || isset($_SESSION['install']['installProcess'])) {
            return;
        }

        if (isset($_SESSION['install']['redirected']) && $_SESSION['install']['redirected']) {
            die('The installation is disabled. It can be enabled in config files.');
        }

        /** @noinspection HttpUrlsUsage */
        $url = "http://" . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI'];
        $url = preg_replace('/install\/?/', '', $url, 1) ?? $url;
        $url = (string) strtok($url, '#');
        $url = (string) strtok($url, '?');

        $_SESSION['install']['redirected'] = true;

        header("Location: $url");

        exit;
    }

    private function checkAction(string $actionName): void
    {
        if (!Utils::checkActionExists($actionName)) {
            die('This page does not exist.');
        }
    }

    private function getAction(PostData $postData): string
    {
        $data = $postData->getAll();

        return !empty($data['action']) ? $data['action'] : 'main';
    }

    private function checkWritable(SystemHelper $systemHelper, string $errorMessage): void
    {
        if ($systemHelper->initWritable()) {
            return;
        }

        $dir = $systemHelper->getWritableDir();

        $message = $errorMessage;
        $message = str_replace('{*}', $dir, $message);
        $message = str_replace('{C}', $systemHelper->getPermissionCommands([$dir, ''], '775'), $message);
        $message = str_replace('{CSU}', $systemHelper->getPermissionCommands([$dir, ''], '775', true), $message);

        die($message . "\n");
    }

    /**
     * @param array<string, array<string, mixed>> $sanitizedLanguages
     * @param array<string, mixed> $scriptOptions
     */
    private function processRender(
        Installer $installer,
        mixed $sanitizedLanguages,
        string $actionName,
        TemplateData $templateData,
        array $scriptOptions,
        string $theme,
    ): void {

        if (!$this->templateExists($actionName)) {
            return;
        }

        /** @var array<string, mixed> $data */
        $data = [];

        $data['version'] = $installer->getVersion();
        $data['langs'] = $sanitizedLanguages;
        $data['stylesheet'] = $installer->getMetadata()->get(['themes', $theme, 'stylesheet']);
        $data['pageTitle'] = $sanitizedLanguages['labels'][ucfirst($actionName) . ' page title'] ?? '';
        $data['logoSrc'] = $this->getLogoSrc($installer);
        $data['isBuilt'] = $this->isBuilt();
        $data['libFileList'] = $this->getLibFileList($installer);

        $data = array_merge($data, $templateData->getAll());

        $data['loaderParams'] = Json::encode($this->getLoaderParams($installer));
        $data['scriptOptions'] = Json::encode($scriptOptions, JSON_HEX_TAG | JSON_HEX_AMP);
        $data['content'] = Utils::renderTemplate($actionName, $data);

        echo Utils::renderTemplate('index', $data);
    }

    private function getLogoSrc(Installer $installer): string
    {
        $theme = $_SESSION['install']['theme'] ?? $installer->getConfig()->get('theme');

        return $installer->getLogoSrc($theme);
    }

    /**
     * @return string[]
     */
    private function getLibFileList(Installer $installer): array
    {
        return $this->isBuilt() ?
            $installer->getMetadata()->get(['app', 'client', 'scriptList']) ?? [] :
            new DevModeJsFileListProvider(new FileManager())->get();
    }


    private function isBuilt(): bool
    {
        return file_exists('client/lib/espo.js');
    }

    /**
     * @param string $actionName
     * @return bool
     */
    private function templateExists(string $actionName): bool
    {
        return file_exists(Utils::$templatePath . '/' . $actionName . '.hbs');
    }

    private function getTheme(): string
    {
        return $_SESSION['install']['theme'] ?? 'Espo';
    }

    /**
     * @return array<string, mixed>
     */
    private function getLoaderParams(Installer $installer): array
    {
        $loaderParamsProvider = $installer->getInjectableFactory()->create(LoaderParamsProvider::class);

        return [
            'basePath' => '../',
            'libsConfig' => $loaderParamsProvider->getLibsConfig(),
            'aliasMap' => $loaderParamsProvider->getAliasMap(),
        ];
    }
}
