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

namespace Espo\Tools\EntityManager;

use Espo\Core\Binding\Attributes\Qualify;
use Espo\Core\Exceptions\Error;
use Espo\Core\Exceptions\BadRequest;
use Espo\Core\Exceptions\Forbidden;
use Espo\Core\Exceptions\Conflict;
use Espo\Tools\EntityManager\Hook\CreateHook;
use Espo\Tools\EntityManager\Hook\DeleteHook;
use Espo\Core\DataManager;
use Espo\Core\InjectableFactory;
use Espo\Core\Utils\Config;
use Espo\Core\Utils\Config\ConfigWriter;
use Espo\Core\Utils\File\Manager as FileManager;
use Espo\Core\Utils\Json;
use Espo\Core\Utils\Language;
use Espo\Core\Utils\Metadata;
use Espo\Core\Utils\Security\PathSegment;
use Espo\Core\Utils\Util;
use Espo\Tools\EntityManager\Hook\UpdateHook;
use Espo\Tools\LinkManager\LinkManager;
use Exception;
use RuntimeException;

/**
 * Administration > Entity Manager.
 *
 * @phpstan-type AdditionalParamDefs array{
 *     location?: string | null,
 *     param: string,
 *     fieldDefs: array{
 *         type: string,
 *         ...<string, mixed>,
 *     },
 * }
 */
class EntityTypeManager
{
    private const string DEFAULT_PARAM_LOCATION = 'scopes';

    /**
     * @internal
     */
    public const string MODULE_CUSTOM = 'Custom';

    /** @var string[] */
    private const array ALLOWED_PARAM_LOCATIONS = [
        'scopes',
        'entityDefs',
        'clientDefs',
        'recordDefs',
        'aclDefs',
    ];

    /** @var string[] */
    private const array FORMULA_TYPES = [
        'beforeSaveCustomScript',
        'beforeSaveApiScript',
    ];

    public function __construct(
        private Metadata $metadata,
        #[Qualify(Language::QUALIFIER_USER)]
        private Language $language,
        #[Qualify(Language::QUALIFIER_BASE)]
        private Language $baseLanguage,
        private FileManager $fileManager,
        private Config $config,
        private ConfigWriter $configWriter,
        private DataManager $dataManager,
        private InjectableFactory $injectableFactory,
        private NameUtil $nameUtil,
        private LinkManager $linkManager,
        private AdditionalParamValidator $additionalParamValidator,
    ) {}

    /**
     * @return string An actual name.
     * @throws BadRequest
     * @throws Error
     * @throws Conflict
     */
    public function create(
        string $name,
        string $type,
        ?EntityTypeParams $params = null,
        ?CreateParams $createParams = null,
    ): string {

        $params ??= new EntityTypeParams();
        $createParams ??= new CreateParams();

        $name = ucfirst($name);
        $name = trim($name);

        if (!$name || !$type) {
            throw new BadRequest();
        }

        $this->assertTypeValid($type);
        $this->assertSafeName($type);

        $templateDefs = $this->getTemplateDefs($type) ?? throw new RuntimeException();

        if ($templateDefs['isNotCreatable'] && !$createParams->forceCreate) {
            throw new Error("Type '$type' is not creatable.");
        }

        if (!$createParams->skipCustomPrefix) {
            $name = $this->nameUtil->addCustomPrefix($name, true);
        }

        $this->assertEntityTypeNameValid($name);
        $this->assertSafeName($name);

        $templateModuleName = $templateDefs['module'];

        $templatePath = "application/Espo/Core/Templates";

        if ($templateModuleName) {
            $this->assertSafeName($templateModuleName);

            $normalizedTemplateModuleName = Util::normalizeClassName($templateModuleName);

            $templatePath = "custom/Espo/Modules/$normalizedTemplateModuleName/Core/Templates";
        }

        $stream = $params->stream;
        $disabled = $params->disabled;
        $labelSingular = $params->labelSingular ?? $name;
        $labelPlural = $params->labelPlural ?? $name;

        $languageList = $this->getLanguageListSafe();

        foreach ($languageList as $language) {
            $filePath = "$templatePath/i18n/$language/$type.json";

            if (!$this->fileManager->exists($filePath)) {
                continue;
            }

            $languageContents = $this->fileManager->getContents($filePath);
            $languageContents = $this->replace($languageContents, $name, $createParams->replaceData);
            $languageContents = str_replace('{entityTypeTranslated}', $labelSingular, $languageContents);

            $destinationFilePath = "custom/Espo/Custom/Resources/i18n/$language/$name.json";

            $this->fileManager->putContents($destinationFilePath, $languageContents);
        }

        $filePath = "$templatePath/Metadata/$type/scopes.json";

        $scopesDataContents = $this->fileManager->getContents($filePath);
        $scopesDataContents = $this->replace($scopesDataContents, $name, $createParams->replaceData);

        $scopesData = Json::decode($scopesDataContents, true);

        $scopesData['stream'] = $stream;
        $scopesData['disabled'] = $disabled;
        $scopesData['type'] = $type;
        $scopesData['module'] = self::MODULE_CUSTOM;
        $scopesData['object'] = true;
        $scopesData['isCustom'] = true;

        if ($createParams->isNotRemovable) {
            $scopesData['isNotRemovable'] = true;
        }

        $this->metadata->set('scopes', $name, $scopesData);

        $filePath = "$templatePath/Metadata/$type/entityDefs.json";

        $entityDefsDataContents = $this->fileManager->getContents($filePath);
        $entityDefsDataContents = $this->replace($entityDefsDataContents, $name, $createParams->replaceData);

        $entityDefsData = Json::decode($entityDefsDataContents, true);

        $this->metadata->set('entityDefs', $name, $entityDefsData);

        $filePath = $templatePath . "/Metadata/$type/clientDefs.json";

        $clientDefsContents = $this->fileManager->getContents($filePath);
        $clientDefsContents = $this->replace($clientDefsContents, $name, $createParams->replaceData);

        $clientDefsData = Json::decode($clientDefsContents, true);

        if ($params->color !== null) {
            $clientDefsData['color'] = $params->color;
        }

        if ($params->iconClass !== null) {
            $clientDefsData['iconClass'] = $params->iconClass;
        }

        $this->metadata->set('clientDefs', $name, $clientDefsData);

        $this->processMetadataCreateSelectDefs($templatePath, $name, $type);
        $this->processMetadataCreateRecordDefs($templatePath, $name, $type);
        $this->processMetadataCreateLogicDefs($templatePath, $name, $type);

        $this->baseLanguage->set('Global', 'scopeNames', $name, $labelSingular);
        $this->baseLanguage->set('Global', 'scopeNamesPlural', $name, $labelPlural);

        $this->metadata->save();
        $this->baseLanguage->save();

        $layoutsPath = "$templatePath/Layouts/$type";

        if ($this->fileManager->isDir($layoutsPath)) {
            $this->fileManager->copy($layoutsPath, "custom/Espo/Custom/Resources/layouts/$name");
        }

        $entityTypeParams = new Params(
            name: $name,
            type: $type,
            params: $params->toAssoc(),
        );

        $this->processCreateHook($entityTypeParams);

        if ($createParams->addTab) {
            $tabList = $this->config->get('tabList', []);

            if (!in_array($name, $tabList)) {
                $tabList[] = $name;

                $this->configWriter->set('tabList', $tabList);
                $this->configWriter->save();
            }
        }

        $this->dataManager->rebuild();

        return $name;
    }

    /**
     * @param array<string, string> $data
     */
    private function replace(
        string $contents,
        string $name,
        array $data
    ): string {

        $contents = str_replace('{entityType}', $name, $contents);
        $contents = str_replace('{entityTypeLowerFirst}', lcfirst($name), $contents);

        foreach ($data as $key => $value) {
            $contents = str_replace('{' . $key . '}', $value, $contents);
        }

        return $contents;
    }

    private function processMetadataCreateSelectDefs(string $templatePath, string $name, string $type): void
    {
        $path = "$templatePath/Metadata/$type/selectDefs.json";

        if (!$this->fileManager->isFile($path)) {
            return;
        }

        $contents = $this->fileManager->getContents($path);

        $data = Json::decode($contents, true);

        $this->metadata->set('selectDefs', $name, $data);
    }

    private function processMetadataCreateRecordDefs(string $templatePath, string $name, string $type): void
    {
        $path = "$templatePath/Metadata/$type/recordDefs.json";

        if (!$this->fileManager->isFile($path)) {
            return;
        }

        $contents = $this->fileManager->getContents($path);

        $data = Json::decode($contents, true);

        $this->metadata->set('recordDefs', $name, $data);
    }

    private function processMetadataCreateLogicDefs(string $templatePath, string $name, string $type): void
    {
        $path = "$templatePath/Metadata/$type/logicDefs.json";

        if (!$this->fileManager->isFile($path)) {
            return;
        }

        $contents = $this->fileManager->getContents($path);

        $data = Json::decode($contents, true);

        $this->metadata->set('logicDefs', $name, $data);
    }

    /**
     * @throws BadRequest
     * @throws Error
     * @throws Conflict
     */
    public function update(string $name, EntityTypeUpdateParams $params): void
    {
        if (!$this->metadata->get("scopes.$name")) {
            throw new Error("Entity `$name` does not exist.");
        }

        if (!$this->isScopeCustomizable($name)) {
            throw new Error("Entity type $name is not customizable.");
        }

        $isCustom = $this->isScopeCustom($name);
        $type = $this->getScopeType($name);

        if ($this->getScopeMetadataParam($name, 'statusFieldLocked')) {
            $params = $params->without(EntityTypeUpdateParams::STATUS_FIELD);
        }

        $this->assertUpdateParamsValid($name, $params);

        $initialData = [
            EntityTypeUpdateParams::OPTIMISTIC_CONCURRENCY_CONTROL =>
                $this->metadata->get(['entityDefs', $name, 'optimisticConcurrencyControl']) ?? false,
            EntityTypeUpdateParams::FULL_TEXT_SEARCH =>
                $this->metadata->get(['entityDefs', $name, 'collection', 'fullTextSearch']) ?? false,
        ];

        $currentParams = $this->getCurrentParams($name);

        $entityTypeParams = new Params($name, $type, array_merge($currentParams, $params->toAssoc()));
        $previousEntityTypeParams = new Params($name, $type, $currentParams);

        $this->processBeforeUpdateHook($entityTypeParams, $previousEntityTypeParams);

        $params = $this->resetStatusDependentParams($name, $params);

        $this->updateScopes($name, $params);
        $this->updateCollectionDefs($name, $params);
        $this->updateClientDefs($name, $params);
        $this->setAdditionalParamsInMetadata($name, $params);
        $this->updateLabels($name, $params, $isCustom);

        $this->metadata->save();
        $this->language->save();

        if ($isCustom && $this->isLanguageNotBase()) {
            $this->baseLanguage->save();
        }

        $this->processUpdateHook($entityTypeParams, $previousEntityTypeParams);

        $this->dataManager->clearCache();

        if (
            !$initialData[EntityTypeUpdateParams::OPTIMISTIC_CONCURRENCY_CONTROL] &&
            $params->get(EntityTypeUpdateParams::OPTIMISTIC_CONCURRENCY_CONTROL) &&
            (
                !$params->get(EntityTypeUpdateParams::FULL_TEXT_SEARCH) ||
                $initialData[EntityTypeUpdateParams::FULL_TEXT_SEARCH]
            )
        ) {
            $this->dataManager->rebuild();
        }
    }

    private function resetStatusDependentParams(string $name, EntityTypeUpdateParams $params): EntityTypeUpdateParams
    {
        if (!$params->has(EntityTypeUpdateParams::STATUS_FIELD) || $params->get(EntityTypeUpdateParams::STATUS_FIELD)) {
            return $params;
        }

        if ($this->getClientDefsMetadataParam($name, 'kanbanViewMode')) {
            $params = $params
                ->withKanbanViewMode(false)
                ->withKanbanStatusIgnoreList(null);
        }

        if ($this->getClientDefsMetadataParam($name, 'progressBar')) {
            $params = $params
                ->withProgressBar(false)
                ->withKanbanStatusIgnoreList(null);
        }

        return $params;
    }

    private function updateScopes(string $name, EntityTypeUpdateParams $params): void
    {
        $list = [
            EntityTypeUpdateParams::STREAM,
            EntityTypeUpdateParams::DISABLED,
            EntityTypeUpdateParams::STATUS_FIELD,
        ];

        foreach ($list as $param) {
            if ($params->has($param)) {
                $this->metadata->set('scopes', $name, [$param => $params->get($param)]);
            }
        }

        if ($params->has(EntityTypeUpdateParams::KANBAN_STATUS_IGNORE_LIST)) {
            $ignoreList = $params->get(EntityTypeUpdateParams::KANBAN_STATUS_IGNORE_LIST) ?: null;

            $this->metadata->set('scopes', $name, ['kanbanStatusIgnoreList' => $ignoreList]);
        }
    }

    private function updateCollectionDefs(string $name, EntityTypeUpdateParams $params): void
    {
        $data = [];

        if ($params->has(EntityTypeUpdateParams::SORT_BY)) {
            $data['orderBy'] = $params->get(EntityTypeUpdateParams::SORT_BY);
        }

        if (
            $params->has(EntityTypeUpdateParams::SORT_BY) &&
            $params->has(EntityTypeUpdateParams::SORT_DIRECTION)
        ) {
            $data['order'] = $params->get(EntityTypeUpdateParams::SORT_DIRECTION);
        }

        $list = [
            EntityTypeUpdateParams::TEXT_FILTER_FIELDS,
            EntityTypeUpdateParams::FULL_TEXT_SEARCH,
            EntityTypeUpdateParams::COUNT_DISABLED,
        ];

        foreach ($list as $param) {
            if ($params->has($param)) {
                $data[$param] = $params->get($param);
            }
        }

        if ($data === []) {
            return;
        }

        $this->metadata->set('entityDefs', $name, ['collection' => $data]);
    }

    private function updateClientDefs(string $name, EntityTypeUpdateParams $params): void
    {
        $list = [
            EntityTypeUpdateParams::KANBAN_VIEW_MODE,
            EntityTypeUpdateParams::PROGRESS_BAR,
            EntityTypeUpdateParams::COLOR,
            EntityTypeUpdateParams::ICON_CLASS,
        ];

        foreach ($list as $param) {
            if ($params->has($param)) {
                $this->metadata->set('clientDefs', $name, [$param => $params->get($param)]);
            }
        }
    }

    private function updateLabels(string $name, EntityTypeUpdateParams $params, bool $isCustom): void
    {
        $labelSingular = $params->get(EntityTypeUpdateParams::LABEL_SINGULAR);
        $labelPlural = $params->get(EntityTypeUpdateParams::LABEL_PLURAL);

        if ($labelSingular) {
            $labelCreate = $this->language->translateLabel('Create') . ' ' . $labelSingular;

            $this->language->set('Global', 'scopeNames', $name, $labelSingular);
            $this->language->set($name, 'labels', 'Create ' . $name, $labelCreate);

            if ($isCustom) {
                $this->baseLanguage->set('Global', 'scopeNames', $name, $labelSingular);
                $this->baseLanguage->set($name, 'labels', 'Create ' . $name, $labelCreate);
            }
        }

        if ($labelPlural) {
            $this->language->set('Global', 'scopeNamesPlural', $name, $labelPlural);

            if ($isCustom) {
                $this->baseLanguage->set('Global', 'scopeNamesPlural', $name, $labelPlural);
            }
        }
    }

    /**
     * @throws Forbidden
     * @throws Error
     */
    public function delete(string $name, ?DeleteParams $deleteParams = null): void
    {
        $deleteParams ??= new DeleteParams();

        if (!$this->isScopeCustom($name)) {
            throw new Forbidden;
        }

        $this->assertSafeName($name);

        if (!$this->isScopeCustomizable($name) && !$deleteParams->forceRemove()) {
            throw new Error("Entity type $name is not customizable.");
        }

        $type = $this->getScopeType($name);

        $isNotRemovable = $this->getScopeMetadataParam($name, 'isNotRemovable');

        $templateDefs = $type ? $this->getTemplateDefs($type) : null;

        if (
            ($templateDefs && $templateDefs['isNotRemovable'] || $isNotRemovable) &&
            !$deleteParams->forceRemove()
        ) {
            throw new Error("Type '$type' is not removable.");
        }

        foreach ($this->metadata->get(['entityDefs', $name, 'links'], []) as $link => $item) {
            try {
                $this->linkManager->delete(['entity' => $name, 'link' => $link]);
            } catch (Exception) {}
        }

        $entityTypeParams = new Params($name, $type, $this->getCurrentParams($name));

        $this->metadata->delete('entityDefs', $name);
        $this->metadata->delete('clientDefs', $name);
        $this->metadata->delete('recordDefs', $name);
        $this->metadata->delete('selectDefs', $name);
        $this->metadata->delete('entityAcl', $name);
        $this->metadata->delete('aclDefs', $name);
        $this->metadata->delete('scopes', $name);

        $this->removeFiles($name);

        try {
            $this->language->delete('Global', 'scopeNames', $name);
            $this->language->delete('Global', 'scopeNamesPlural', $name);

            $this->baseLanguage->delete('Global', 'scopeNames', $name);
            $this->baseLanguage->delete('Global', 'scopeNamesPlural', $name);
        } catch (Exception) {}

        $this->metadata->save();
        $this->language->save();

        if ($this->isLanguageNotBase()) {
            $this->baseLanguage->save();
        }

        if ($type) {
            $this->processDeleteHook($entityTypeParams);
        }

        $this->deleteEntityTypeFromConfigParams($name);

        $this->dataManager->clearCache();
    }

    private function deleteEntityTypeFromConfigParams(string $entityType): void
    {
        $paramList = $this->metadata->get(['app', 'config', 'entityTypeListParamList']) ?? [];

        foreach ($paramList as $param) {
            $this->deleteEntityTypeFromConfigParam($entityType, $param);
        }

        $this->configWriter->save();
    }

    private function deleteEntityTypeFromConfigParam(string $entityType, string $param): void
    {
        $list = $this->config->get($param) ?? [];

        if (($key = array_search($entityType, $list)) !== false) {
            unset($list[$key]);

            $list = array_values($list);
        }

        $this->configWriter->set($param, $list);
    }

    private function isScopeCustom(string $scope): bool
    {
        return (bool) $this->getScopeMetadataParam($scope, 'isCustom');
    }

    /**
     * @param array<string, string> $data
     * @throws Error
     * @throws BadRequest
     */
    public function setFormulaData(string $scope, array $data): void
    {
        if (!$this->isScopeCustomizableFormula($scope)) {
            throw new Error("Entity type $scope is not customizable.");
        }

        foreach (array_keys($data) as $type) {
            if (!in_array($type, self::FORMULA_TYPES, true)) {
                throw new BadRequest("Formula type '$type' is not supported.");
            }
        }

        $this->metadata->set('formula', $scope, $data);
        $this->metadata->save();

        $this->dataManager->clearCache();
    }

    /**
     * @throws Conflict
     * @throws Error
     */
    private function processBeforeUpdateHook(Params $params, Params $previousParams): void
    {
        /** @var class-string<UpdateHook>[] $classNameList */
        $classNameList = $this->metadata->get(['app', 'entityManager', 'beforeUpdateHookClassNameList']) ?? [];

        foreach ($classNameList as $className) {
            $hook = $this->injectableFactory->create($className);

            $hook->process($params, $previousParams);
        }
    }

    /**
     * @throws Conflict
     * @throws Error
     */
    private function processUpdateHook(Params $params, Params $previousParams): void
    {
        /** @var class-string<UpdateHook>[] $classNameList */
        $classNameList = $this->metadata->get(['app', 'entityManager', 'updateHookClassNameList']) ?? [];

        foreach ($classNameList as $className) {
            $hook = $this->injectableFactory->create($className);

            $hook->process($params, $previousParams);
        }
    }

    /**
     * @throws Error
     */
    private function processDeleteHook(Params $params): void
    {
        /** @var class-string<DeleteHook>[] $classNameList */
        $classNameList = $this->metadata->get(['app', 'entityManager', 'deleteHookClassNameList']) ?? [];

        foreach ($classNameList as $className) {
            $hook = $this->injectableFactory->create($className);

            $hook->process($params);
        }
    }

    /**
     * @throws Error
     */
    private function processCreateHook(Params $params): void
    {
        /** @var class-string<CreateHook>[] $classNameList */
        $classNameList = $this->metadata->get(['app', 'entityManager', 'createHookClassNameList']) ?? [];

        foreach ($classNameList as $className) {
            $hook = $this->injectableFactory->create($className);

            $hook->process($params);
        }
    }

    /**
     * @throws Error
     * @throws Conflict
     */
    public function resetToDefaults(string $name): void
    {
        if ($this->isScopeCustom($name)) {
            throw new Error("Can't reset to defaults custom entity type '$name.'");
        }

        $type = $this->getScopeType($name);

        $previousEntityTypeParams = new Params($name, $type, $this->getCurrentParams($name));

        $this->metadata->delete('scopes', $name, [
            'disabled',
            'stream',
            'statusField',
            'kanbanStatusIgnoreList',
        ]);

        $this->metadata->delete('clientDefs', $name, [
            'iconClass',
            'statusField',
            'kanbanViewMode',
            'progressBar',
            'color',
        ]);

        $this->metadata->delete('entityDefs', $name, [
            'collection.sortBy',
            'collection.asc',
            'collection.orderBy',
            'collection.order',
            'collection.textFilterFields',
            'collection.fullTextSearch',
            'collection.countDisabled',
        ]);

        foreach ($this->getAdditionalParamLocationMap($name) as $it) {
            ['location' => $location, 'param' => $actualParam] = $it;

            $this->metadata->delete($location, $name, [$actualParam]);
        }

        $this->metadata->save();

        $this->language->delete('Global', 'scopeNames', $name);
        $this->language->delete('Global', 'scopeNamesPlural', $name);
        $this->language->delete($name, 'labels', 'Create ' . $name);
        $this->language->save();

        $entityTypeParams = new Params($name, $type, $this->getCurrentParams($name));

        $this->processUpdateHook($entityTypeParams, $previousEntityTypeParams);

        $this->dataManager->clearCache();

        if (
            !$previousEntityTypeParams->get(EntityTypeUpdateParams::OPTIMISTIC_CONCURRENCY_CONTROL) &&
            $entityTypeParams->get(EntityTypeUpdateParams::OPTIMISTIC_CONCURRENCY_CONTROL)
        ) {
            $this->dataManager->rebuild();
        }
    }

    private function setAdditionalParamsInMetadata(string $entityType, EntityTypeUpdateParams $params): void
    {
        foreach ($this->getAdditionalParamLocationMap($entityType) as $param => $it) {
            ['location' => $location, 'param' => $actualParam] = $it;

            if (!$params->has($param)) {
                continue;
            }

            $value = $params->get($param);

            $this->metadata->setParam($location, $entityType, $actualParam, $value);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function getCurrentParams(string $scope): array
    {
        $data = [];

        foreach ($this->getAdditionalParamLocationMap($scope) as $param => $item) {
            ['location' => $location, 'param' => $actualParam] = $item;

            $data[$param] = $this->metadata->get([$location, $scope, $actualParam]);
        }

        $data[EntityTypeUpdateParams::STATUS_FIELD] = $this->getScopeMetadataParam($scope, 'statusField');
        $data[EntityTypeUpdateParams::KANBAN_VIEW_MODE] = $this->getClientDefsMetadataParam($scope, 'kanbanViewMode');
        $data[EntityTypeUpdateParams::PROGRESS_BAR] = $this->getClientDefsMetadataParam($scope, 'progressBar');
        $data[EntityTypeUpdateParams::DISABLED] = $this->getScopeMetadataParam($scope, 'disabled');
        $data[EntityTypeUpdateParams::STREAM] = $this->getScopeMetadataParam($scope, 'stream');
        $data[EntityTypeUpdateParams::KANBAN_STATUS_IGNORE_LIST] =
            $this->getScopeMetadataParam($scope, 'kanbanStatusIgnoreList');
        $data[EntityTypeUpdateParams::COLOR] = $this->getClientDefsMetadataParam($scope, 'color');
        $data[EntityTypeUpdateParams::ICON_CLASS] = $this->getClientDefsMetadataParam($scope, 'iconClass');
        $data[EntityTypeUpdateParams::LABEL_SINGULAR] = $this->language->translateLabel($scope, 'scopeNames');
        $data[EntityTypeUpdateParams::LABEL_PLURAL] = $this->language->translateLabel($scope, 'scopeNamesPlural');

        /** @var array<string, mixed> $collectionDefs */
        $collectionDefs = $this->metadata->get("entityDefs.$scope.collection") ?? [];

        $data[EntityTypeUpdateParams::SORT_BY] = $collectionDefs['orderBy'] ?? null;
        $data[EntityTypeUpdateParams::SORT_DIRECTION] = $collectionDefs['order'] ?? null;
        $data[EntityTypeUpdateParams::TEXT_FILTER_FIELDS] = $collectionDefs['textFilterFields'] ?? null;
        $data[EntityTypeUpdateParams::FULL_TEXT_SEARCH] = $collectionDefs['fullTextSearch'] ?? null;
        $data[EntityTypeUpdateParams::COUNT_DISABLED] = $collectionDefs['countDisabled'] ?? null;

        return $data;
    }

    /**
     * @return array<string, array{location: string, param: string}>
     */
    private function getAdditionalParamLocationMap(string $scope): array
    {
        $params = $this->getAllAdditionalParamDefs($scope);

        $result = [];

        foreach ($params as $param => $defs) {
            $location = $defs['location'] ?? self::DEFAULT_PARAM_LOCATION;
            $actualParam = $defs['param'] ?? $param;

            if (!in_array($location, self::ALLOWED_PARAM_LOCATIONS)) {
                throw new RuntimeException("Param location `$location` is not supported.");
            }

            $result[$param] = [
                'location' => $location,
                'param' => $actualParam,
            ];
        }

        return $result;
    }

    private function isLanguageNotBase(): bool
    {
        return $this->language->getLanguage() !== $this->baseLanguage->getLanguage();
    }

    public function resetFormulaToDefault(string $scope, string $type): void
    {
        $this->metadata->delete('formula', $scope, $type);
        $this->metadata->save();
    }

    private function isScopeCustomizable(string $scope): bool
    {
        if (!$this->getScopeMetadataParam($scope, 'customizable')) {
            return false;
        }

        if ($this->getScopeMetadataParam($scope, 'entityManager.edit') === false) {
            return false;
        }

        return true;
    }

    private function isScopeCustomizableFormula(string $scope): bool
    {
        if (!$this->getScopeMetadataParam($scope, 'customizable')) {
            return false;
        }

        if ($this->getScopeMetadataParam($scope, 'entityManager.formula') === false) {
            return false;
        }

        return true;
    }

    private function removeFiles(string $name): void
    {
        if (!PathSegment::isSafe($name)) {
            throw new RuntimeException();
        }

        $normalizedName = Util::normalizeClassName($name);

        $dirs = [
            'aclDefs',
            'clientDefs',
            'entityAcl',
            'entityDefs',
            'formula',
            'logicDefs',
            'recordDefs',
            'scopes',
            'selectDefs',
        ];

        foreach ($dirs as $dir) {
            $this->fileManager->removeFile("custom/Espo/Custom/Resources/metadata/$dir/$name.json");
        }

        $this->fileManager->removeFile("custom/Espo/Custom/Entities/$normalizedName.php");
        $this->fileManager->removeFile("custom/Espo/Custom/Services/$normalizedName.php");
        $this->fileManager->removeFile("custom/Espo/Custom/Controllers/$normalizedName.php");
        $this->fileManager->removeFile("custom/Espo/Custom/Repositories/$normalizedName.php");

        $this->fileManager->removeInDir("custom/Espo/Custom/Resources/layouts/$normalizedName");
        $this->fileManager->removeDir("custom/Espo/Custom/Resources/layouts/$normalizedName");

        foreach ($this->getLanguageListSafe() as $language) {
            $filePath = "custom/Espo/Custom/Resources/i18n/$language/$normalizedName.json";

            if (!$this->fileManager->exists($filePath)) {
                continue;
            }

            $this->fileManager->removeFile($filePath);
        }
    }

    /**
     * @return string[]
     */
    private function getLanguageListSafe(): array
    {
        /** @var string[] $list */
        $list = $this->metadata->get('app.language.list') ?? [];

        foreach ($list as $it) {
            $this->assertSafeName($it);
        }

        return $list;
    }

    /**
     * @throws Error
     */
    private function assertTypeValid(string $type): void
    {
        if (!$this->typeExists($type)) {
            throw new Error("Type '$type' does not exist.");
        }
    }

    private function assertSafeName(string $value): void
    {
        if (!PathSegment::isSafe($value)) {
            throw new RuntimeException();
        }
    }

    /**
     * @throws Conflict
     * @throws Error
     */
    private function assertEntityTypeNameValid(string $name): void
    {
        if ($this->nameUtil->nameIsBad($name)) {
            $message = "Entity name should contain only letters and numbers, start with an upper case letter.";

            throw new Error($message);
        }

        if ($this->nameUtil->nameIsTooShort($name)) {
            throw new Error("Entity name should not shorter than " . NameUtil::MIN_ENTITY_NAME_LENGTH . ".");
        }

        if ($this->nameUtil->nameIsTooLong($name)) {
            throw Error::createWithBody(
                "Entity type name should not be longer than " . NameUtil::MAX_ENTITY_NAME_LENGTH . ".",
                Error\Body::create()
                    ->withMessageTranslation('nameIsTooLong', 'EntityManager')
                    ->encode()
            );
        }

        if ($this->nameUtil->nameIsUsed($name)) {
            throw Conflict::createWithBody(
                "Name '$name' is already used.",
                Error\Body::create()
                    ->withMessageTranslation('nameIsAlreadyUsed', 'EntityManager', [
                        'name' => $name,
                    ])
                    ->encode()
            );
        }

        if ($this->nameUtil->nameIsNotAllowed($name)) {
            throw Conflict::createWithBody(
                "Entity type name '$name' is not allowed.",
                Error\Body::create()
                    ->withMessageTranslation('nameIsNotAllowed', 'EntityManager', [
                        'name' => $name,
                    ])
                    ->encode()
            );
        }
    }

    /**
     * @return array{
     *     isNotCreatable: bool,
     *     isNotRemovable: bool,
     *     module: ?string,
     * }|null
     */
    private function getTemplateDefs(string $type): ?array
    {
        if (!$this->typeExists($type)) {
            return null;
        }

        $defs = $this->metadata->get("app.entityTemplates.$type") ?? [];

        if (!array_key_exists('isNotCreatable', $defs)) {
            $defs['isNotCreatable'] = false;
        }

        if (!array_key_exists('isNotRemovable', $defs)) {
            $defs['isNotRemovable'] = false;
        }

        if (!array_key_exists('module', $defs)) {
            $defs['module'] = null;
        }

        return $defs;
    }

    private function getScopeType(string $scope): ?string
    {
        return $this->getScopeMetadataParam($scope, 'type');
    }

    private function typeExists(string $type): bool
    {
        $typeList = $this->metadata->get('app.entityTemplateList') ?? [];

        return in_array($type, $typeList);
    }

    private function getScopeMetadataParam(string $scope, string $param): mixed
    {
        return $this->metadata->get("scopes.$scope.$param");
    }

    private function getClientDefsMetadataParam(string $scope, string $param): mixed
    {
        return $this->metadata->get("clientDefs.$scope.$param");
    }

    /**
     * @throws Error
     * @throws BadRequest
     */
    private function assertUpdateParamsValid(string $scope, EntityTypeUpdateParams $params): void
    {
        $allAdditionalDefs = $this->getAllAdditionalParamDefs($scope);

        $additionalMap = array_fill_keys(array_keys($allAdditionalDefs), true);

        foreach (array_keys($params->toAssoc()) as $param) {
            if (EntityTypeUpdateParams::isBuiltInParam($param)) {
                continue;
            }

            if (array_key_exists($param, $additionalMap)) {
                continue;
            }

            throw new Error("Not supported parameter '$param'.");
        }

        $this->additionalParamValidator->assertValid(
            entityType: $scope,
            fieldDefsMap: array_map(fn ($defs) => $defs['fieldDefs'], $allAdditionalDefs),
            currentValues: $this->getCurrentParams($scope),
            values: $params->toAssoc(),
        );
    }

    /**
     *
     * @return array<string, AdditionalParamDefs>
     */
    private function getAllAdditionalParamDefs(string $scope): array
    {
        $templateType = $this->getScopeMetadataParam($scope, 'type');

        $map1 = $this->metadata->get(['app', 'entityManagerParams', 'Global']) ?? [];
        $map2 = $this->metadata->get(['app', 'entityManagerParams', '@' . ($templateType ?? '_')]) ?? [];
        $map3 = $this->metadata->get(['app', 'entityManagerParams', $scope]) ?? [];

        /** @var array<string, AdditionalParamDefs> */
        return [...$map1, ...$map2, ...$map3];
    }
}
