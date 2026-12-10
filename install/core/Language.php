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

require_once 'install/core/SystemHelper.php';

class Language
{
    private string $defaultLanguage = 'en_US';

    private SystemHelper $systemHelper;

    /** @var array<string, array<string, mixed>> */
    private $data = [];

    /** @var array<string, mixed>  */
    private $defaultLabels = [
        'nginx' => 'linux',
        'apache' => 'linux',
        'microsoft-iis' => 'windows',
    ];

    public function __construct()
    {
        $this->systemHelper = new SystemHelper();
    }

    /**
     * @return array<string, mixed>
     */
    public function get(string $language): array
    {
        if (isset($this->data[$language])) {
            return $this->data[$language];
        }

        if (empty($language)) {
            $language = $this->defaultLanguage;
        }

        $langFileName = 'install/core/i18n/'.$language.'/install.json';
        if (!file_exists($langFileName)) {
            $langFileName = 'install/core/i18n/'.$this->defaultLanguage.'/install.json';
        }

        $i18n = $this->getLangData($langFileName);

        if ($language != $this->defaultLanguage) {
            $i18n = $this->mergeWithDefaults($i18n);
        }

        $this->afterRetrieve($i18n);

        $this->data[$language] = $i18n;

        return $this->data[$language];
    }

    /**
     * Merge current language with default one.
     *
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    private function mergeWithDefaults(array $data): array
    {
        $defaultLangFile = 'install/core/i18n/'.$this->defaultLanguage.'/install.json';
        $defaultData = $this->getLangData($defaultLangFile);

        foreach ($data as $categoryName => &$labels) {
            foreach ($defaultData[$categoryName] as $defaultLabelName => $defaultLabel) {
                if (!isset($labels[$defaultLabelName])) {
                    $labels[$defaultLabelName] = $defaultLabel;
                }
            }
        }

        return array_merge($defaultData, $data);
    }

    /**
     * @return array<string, mixed>
     */
    private function getLangData(string $filePath): array
    {
        $contents = file_get_contents($filePath);

        if ($contents === false) {
            throw new RuntimeException("Could not read '$filePath'.");
        }

        $data = json_decode($contents, true);

        if (!is_array($data)) {
            throw new RuntimeException("Bad JSON in '$filePath'.");
        }

        return $data;
    }

    /**
     * After retrieve actions.
     *
     * @param array<string, mixed> $i18n
     */
    private function afterRetrieve(array &$i18n): void
    {
        /** Get rewrite rules. */
        $serverType = $this->systemHelper->getServerType();
        $serverOs = $this->systemHelper->getOs();

        $rewriteRules = $this->systemHelper->getRewriteRules();

        $label = $i18n['options']['modRewriteInstruction'][$serverType][$serverOs] ?? null;

        if (!isset($label) && isset($this->defaultLabels[$serverType])) {
            $defaultLabel = $this->defaultLabels[$serverType];

            if (!isset($i18n['options']['modRewriteInstruction'][$serverType][$defaultLabel])) {
                $defaultLangFile = 'install/core/i18n/' . $this->defaultLanguage . '/install.json';
                $defaultData = $this->getLangData($defaultLangFile);

                $i18n['options']['modRewriteInstruction'][$serverType][$defaultLabel] =
                    $defaultData['options']['modRewriteInstruction'][$serverType][$defaultLabel];
            }

            $label = $i18n['options']['modRewriteInstruction'][$serverType][$defaultLabel];
        }

        if (!$label) {
            return;
        }

        preg_match_all('/\{(.*?)}/', $label, $match);

        foreach ($match[1] as $varName) {
            if (isset($rewriteRules[$varName])) {
                $label = str_replace('{'.$varName.'}', $rewriteRules[$varName], $label);
            }
        }

        $i18n['options']['modRewriteInstruction'][$serverType][$serverOs] = $label;
    }
}
