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

namespace Espo\Tools\FieldManager;

use Espo\Core\Binding\Attributes\Qualify;
use Espo\Core\ORM\Type\FieldType;
use Espo\Core\Utils\Metadata;
use Espo\Core\Utils\Language;
use Espo\Core\InjectableFactory;
use Espo\Core\Utils\Json;
use Espo\Core\Exceptions\BadRequest;
use Espo\Core\Exceptions\Conflict;
use Espo\Core\Exceptions\Error;
use Espo\Core\FieldValidation\Exceptions\ValidationError;
use Espo\Core\Utils\Metadata\Helper as MetadataHelper;
use Espo\Core\Utils\Util;
use Espo\ORM\Defs\Params\FieldParam;
use Espo\Tools\EntityManager\NameUtil;
use Espo\Tools\FieldManager\ParamValidators\DefaultAttributesValid;
use RuntimeException;
use stdClass;

/**
 * Field Manager tool. Administration > Entity Manager > fields.
 */
class FieldManager
{
    private bool $isChanged = false;

    // 64 - margin (for attribute name suffixes and prefixes)
    private const int MAX_NAME_LENGTH = 50;

    /** @var array<string, array<string, mixed>> */
    private array $defaultParams = [
        FieldType::ENUM => [
            FieldParam::MAX_LENGTH => 100,
        ],
    ];

    /**
     * @var array<string, array<string, mixed>>
     */
    private array $additionalParamList = [
        'type' => [
            FieldParam::TYPE => FieldType::VARCHAR,
        ],
        'isCustom' => [
            FieldParam::TYPE => FieldType::BOOL,
            FieldParam::DEFAULT => false,
        ],
        'isPersonalData' => [
            FieldParam::TYPE => FieldType::BOOL,
            FieldParam::DEFAULT => false,
        ],
        'tooltip' => [
            FieldParam::TYPE => FieldType::BOOL,
            FieldParam::DEFAULT => false,
        ],
        'inlineEditDisabled' => [
            FieldParam::TYPE => FieldType::BOOL,
            FieldParam::DEFAULT => false,
        ],
        'defaultAttributes' => [
            FieldParam::TYPE => FieldType::JSON_OBJECT,
            'mandatoryValidationList' => [
                'object',
                'valid',
            ],
            'validatorClassNameMap' => [
                'valid' => DefaultAttributesValid::class,
            ],
        ],
    ];

    /**
     * @var array<string, string[]>
     */
    private array $paramMapping = [
        'default' => ['defaultAttributes'],
        'options' => [
            FieldParams::TRANSLATED_OPTIONS,
            'style',
        ],
    ];

    /**
     * @var string[]
     */
    private array $filterIgnoreParamList = [
        FieldParams::LABEL,
        FieldParams::TOOLTIP_TEXT,
        FieldParams::DYNAMIC_LOGIC_VISIBLE,
        FieldParams::DYNAMIC_LOGIC_READ_ONLY,
        FieldParams::DYNAMIC_LOGIC_REQUIRED,
        FieldParams::DYNAMIC_LOGIC_INVALID,
        FieldParams::DYNAMIC_LOGIC_READ_ONLY_SAVED,
        FieldParams::DYNAMIC_LOGIC_CASCADING,
    ];

    public function __construct(
        private InjectableFactory $injectableFactory,
        private Metadata $metadata,
        private Language $language,
        #[Qualify(Language::QUALIFIER_BASE)]
        private Language $baseLanguage,
        private MetadataHelper $metadataHelper,
        private NameUtil $nameUtil,
        private FieldParamsValidator $paramsValidator,
    ) {}

    /**
     * @return array<string, mixed>
     * @throws Error
     */
    public function read(string $scope, string $name): array
    {
        $fieldDefs = $this->getFieldDefs($scope, $name);

        if ($fieldDefs === null) {
            throw new Error("Can't read field defs $scope.$name.");
        }

        $fieldDefs[FieldParams::LABEL] = $this->language->translate($name, 'fields', $scope);

        $type = $this->metadata->get(['entityDefs', $scope, 'fields', $name, 'type']);

        $this->processHook(
            methodName: 'onRead',
            type: $type,
            scope: $scope,
            name: $name,
            defs: $fieldDefs,
        );

        return $fieldDefs;
    }

    /**
     * @return string An actual name.
     * @throws BadRequest
     * @throws Conflict
     * @throws Error
     */
    public function create(string $scope, string $name, FieldParams $params): string
    {
        if (strlen($name) === 0) {
            throw new BadRequest("Empty field name.");
        }

        if (!$this->isScopeCustom($scope)) {
            $name = $this->nameUtil->addCustomPrefix($name);
        }

        if (!$this->isScopeCustomizable($scope)) {
            throw new Error("Entity type $scope is not customizable.");
        }

        if (strlen(Util::camelCaseToUnderscore($name)) > self::MAX_NAME_LENGTH) {
            throw Error::createWithBody(
                "Field name should not be longer than " . self::MAX_NAME_LENGTH . ".",
                Error\Body::create()
                    ->withMessageTranslation('nameIsTooLong', 'EntityManager')
                    ->encode()
            );
        }

        if ($this->nameUtil->fieldExists($scope, $name)) {
            throw Conflict::createWithBody(
                "Field '$name' already exists in '$scope'.",
                Error\Body::create()
                    ->withMessageTranslation('fieldAlreadyExists', 'FieldManager', [
                        'field' => $name,
                        'entityType' => $scope,
                    ])
                    ->encode()
            );
        }

        if ($this->nameUtil->linkExists($scope, $name)) {
            throw Conflict::createWithBody(
                "Link with name '$name' already exists in '$scope'.",
                Error\Body::create()
                    ->withMessageTranslation('linkWithSameNameAlreadyExists', 'FieldManager', [
                        'field' => $name,
                        'entityType' => $scope,
                    ])
                    ->encode()
            );
        }

        if ($this->checkLinkAttributeConflict($scope, $name)) {
            throw Conflict::createWithBody(
                "namingFieldLinkConflict",
                Error\Body::create()
                    ->withMessageTranslation('namingFieldLinkConflict', 'FieldManager', [
                        'field' => $name,
                    ])
                    ->encode()
            );
        }

        if (
            in_array($name, NameUtil::FIELD_FORBIDDEN_NAME_LIST) ||
            in_array(strtolower($name), NameUtil::FIELD_FORBIDDEN_NAME_LIST)
        ) {
            throw Conflict::createWithBody(
                "Field '$name' is not allowed.",
                Error\Body::create()
                    ->withMessageTranslation('fieldNameIsNotAllowed', 'FieldManager', [
                        'field' => $name,
                    ])
                    ->encode()
            );
        }

        $firstLatter = $name[0];

        if (is_numeric($firstLatter)) {
            throw new Error('Field name should start with a letter.');
        }

        if (preg_match('/[^a-z]/', $firstLatter)) {
            throw new Error("Field name should start with a lower case letter.");
        }

        if (preg_match('/[^a-zA-Z\d]/', $name)) {
            throw new Error("Field name should contain only letters and numbers.");
        }

        $type = $params->get(FieldParam::TYPE);

        if (!$type) {
            throw new BadRequest("No type.");
        }

        foreach (($this->defaultParams[$type] ?? []) as $param => $value) {
            if (!$params->has($param)) {
                $params = $params->with($param, $value);
            }
        }

        $this->write(
            scope: $scope,
            name: $name,
            fieldDefs: $params->toAssoc(),
            isNew: true,
        );

        return $name;
    }

    /**
     * @throws BadRequest
     * @throws Error
     */
    public function update(string $scope, string $name, FieldParams $params): void
    {
        $this->assertTypeNotChanged($scope, $name, $params);

        $this->write($scope, $name, $params->toAssoc());
    }

    /**
     * @throws BadRequest
     */
    private function assertTypeNotChanged(string $scope, string $name, FieldParams $params): void
    {
        if (!$params->has(FieldParam::TYPE)) {
            return;
        }

        $type = $this->metadata->get("entityDefs.$scope.fields.$name.type");

        if ($params->get(FieldParam::TYPE) !== $type) {
            throw new BadRequest("Field type cannot be changed.");
        }
    }

    /**
     * @param array<string, mixed> $fieldDefs
     * @throws BadRequest
     * @throws Error
     */
    private function write(string $scope, string $name, array $fieldDefs, bool $isNew = false): void
    {
        $name = trim($name);

        $this->isChanged = false;

        if ($this->isCore($scope, $name)) {
            unset($fieldDefs['isCustom']);

            if (!$isNew) {
                $this->filterFieldDefs($scope, $name, $fieldDefs);
            }

            $isCustom = false;
        } else {
            $fieldDefs['isCustom'] = true;

            $isCustom = true;
        }

        if (!$this->isScopeCustomizable($scope)) {
            throw new Error("Entity type $scope is not customizable.");
        }

        if (!$this->isCustomizable($scope, $name)) {
            throw new Error("Field '$name' is not customizable.");
        }

        $type = $fieldDefs[FieldParam::TYPE] ?? $this->metadata->get("entityDefs.$scope.fields.$name.type");

        $fieldDefs[FieldParam::TYPE] ??= $type;

        $this->assertParamsValid(
            scope: $scope,
            name: $name,
            fieldDefs: $fieldDefs,
            isNew: $isNew,
        );

        $isLabelChanged = false;

        if (isset($fieldDefs[FieldParams::LABEL])) {
            $this->setLabel(
                scope: $scope,
                name: $name,
                value: $fieldDefs[FieldParams::LABEL],
                isNew: $isNew,
                isCustom: $isCustom,
            );

            $isLabelChanged = true;
        }

        if (isset($fieldDefs[FieldParams::TOOLTIP_TEXT])) {
            $this->setTooltipText($scope, $name, $fieldDefs[FieldParams::TOOLTIP_TEXT]);

            $isLabelChanged = true;
        }

        $this->processHook(
            methodName: 'beforeSave',
            type: $type,
            scope: $scope,
            name: $name,
            defs: $fieldDefs,
            options: ['isNew' => $isNew],
        );

        if (
            $this->metadata->get(['fields', $type, 'translatedOptions']) &&
            isset($fieldDefs[FieldParams::TRANSLATED_OPTIONS])
        ) {
            $translatedOptions = json_decode(Json::encode($fieldDefs[FieldParams::TRANSLATED_OPTIONS]), true);

            if (isset($translatedOptions['_empty_'])) {
                $translatedOptions[''] = $translatedOptions['_empty_'];

                unset($translatedOptions['_empty_']);
            }

            $this->setTranslatedOptions($scope, $name, $translatedOptions, $isNew, $isCustom);

            $isLabelChanged = true;
        }

        if ($isNew) {
            $subFieldsDefs = $this->metadata->get(['fields', $type, 'fields']);

            if ($subFieldsDefs) {
                foreach ($subFieldsDefs as $partField => $partFieldData) {
                    $partLabel = $this->language->get("FieldManager.fieldParts.$type.$partField");

                    if ($partLabel) {
                        if ($this->metadata->get(['fields', $type, 'fields', 'naming']) === 'prefix') {
                            $subFieldName = $partField . ucfirst($name);
                            $subFieldLabel = $partLabel . ' ' . $fieldDefs[FieldParams::LABEL];
                        } else {
                            $subFieldName = $name . ucfirst($partField);
                            $subFieldLabel = $fieldDefs[FieldParams::LABEL] . ' ' . $partLabel;
                        }

                        $this->setLabel($scope, $subFieldName, $subFieldLabel, $isNew, $isCustom);

                        $isLabelChanged = true;
                    }
                }
            }
        }

        if ($isLabelChanged) {
            $this->language->save();

            if (($isNew || $isCustom) && $this->baseLanguage->getLanguage() !== $this->language->getLanguage()) {
                $this->baseLanguage->save();
            }
        }

        $metadataToBeSaved = false;
        $logicDefsToBeSet = false;

        $logicDefs = [];

        if (array_key_exists(FieldParams::DYNAMIC_LOGIC_VISIBLE, $fieldDefs)) {
            if (!is_null($fieldDefs[FieldParams::DYNAMIC_LOGIC_VISIBLE])) {
                $this->prepareLogicDefsFields($logicDefs, $name);

                $logicDefs['fields'][$name]['visible'] = $fieldDefs[FieldParams::DYNAMIC_LOGIC_VISIBLE];

                $logicDefsToBeSet = true;
            } else if ($this->metadata->get(['logicDefs', $scope, 'fields', $name, 'visible'])) {
                $this->prepareLogicDefsFields($logicDefs, $name);

                $logicDefs['fields'][$name]['visible'] = null;
                $logicDefsToBeSet = true;
            }
        }

        if (array_key_exists(FieldParams::DYNAMIC_LOGIC_READ_ONLY, $fieldDefs)) {
            if (!is_null($fieldDefs[FieldParams::DYNAMIC_LOGIC_READ_ONLY])) {
                $this->prepareLogicDefsFields($logicDefs, $name);

                $logicDefs['fields'][$name]['readOnly'] = $fieldDefs[FieldParams::DYNAMIC_LOGIC_READ_ONLY];
                $logicDefsToBeSet = true;
            } else if ($this->metadata->get(['logicDefs', $scope, 'fields', $name, 'readOnly'])) {
                $this->prepareLogicDefsFields($logicDefs, $name);

                $logicDefs['fields'][$name]['readOnly'] = null;

                $logicDefsToBeSet = true;
            }
        }

        if (array_key_exists(FieldParams::DYNAMIC_LOGIC_REQUIRED, $fieldDefs)) {
            if (!is_null($fieldDefs[FieldParams::DYNAMIC_LOGIC_REQUIRED])) {
                $this->prepareLogicDefsFields($logicDefs, $name);

                $logicDefs['fields'][$name]['required'] = $fieldDefs[FieldParams::DYNAMIC_LOGIC_REQUIRED];
                $logicDefsToBeSet = true;
            } else if ($this->metadata->get(['logicDefs', $scope, 'fields', $name, 'required'])) {
                $this->prepareLogicDefsFields($logicDefs, $name);

                $logicDefs['fields'][$name]['required'] = null;

                $logicDefsToBeSet = true;
            }
        }

        if (array_key_exists(FieldParams::DYNAMIC_LOGIC_OPTIONS, $fieldDefs)) {
            if (!is_null($fieldDefs[FieldParams::DYNAMIC_LOGIC_OPTIONS])) {
                $this->prepareLogicDefsOptions($logicDefs, $name);

                $logicDefs['options'][$name] = $fieldDefs[FieldParams::DYNAMIC_LOGIC_OPTIONS];

                $logicDefsToBeSet = true;
            } else if ($this->metadata->get(['logicDefs', $scope, 'options', $name])) {
                $this->prepareLogicDefsOptions($logicDefs, $name);

                $logicDefs['options'][$name] = null;

                $logicDefsToBeSet = true;
            }
        }

        if (array_key_exists(FieldParams::DYNAMIC_LOGIC_INVALID, $fieldDefs)) {
            if (!is_null($fieldDefs[FieldParams::DYNAMIC_LOGIC_INVALID])) {
                $this->prepareLogicDefsFields($logicDefs, $name);

                $logicDefs['fields'][$name]['invalid'] = $fieldDefs[FieldParams::DYNAMIC_LOGIC_INVALID];

                $logicDefsToBeSet = true;
            } else if ($this->metadata->get(['logicDefs', $scope, 'fields', $name, 'invalid'])) {
                $this->prepareLogicDefsFields($logicDefs, $name);

                $logicDefs['fields'][$name]['invalid'] = null;

                $logicDefsToBeSet = true;
            }
        }

        if (array_key_exists(FieldParams::DYNAMIC_LOGIC_READ_ONLY_SAVED, $fieldDefs)) {
            if (!is_null($fieldDefs[FieldParams::DYNAMIC_LOGIC_READ_ONLY_SAVED])) {
                $this->prepareLogicDefsFields($logicDefs, $name);

                $logicDefs['fields'][$name]['readOnlySaved'] = $fieldDefs[FieldParams::DYNAMIC_LOGIC_READ_ONLY_SAVED];

                $logicDefsToBeSet = true;
            } else if ($this->metadata->get(['logicDefs', $scope, 'fields', $name, 'readOnlySaved'])) {
                $this->prepareLogicDefsFields($logicDefs, $name);

                $logicDefs['fields'][$name]['readOnlySaved'] = null;

                $logicDefsToBeSet = true;
            }
        }

        if (array_key_exists(FieldParams::DYNAMIC_LOGIC_CASCADING, $fieldDefs)) {
            if (!is_null($fieldDefs[FieldParams::DYNAMIC_LOGIC_CASCADING])) {
                $logicDefs['cascadingFields'] ??= [];
                $logicDefs['cascadingFields'][$name] = $fieldDefs[FieldParams::DYNAMIC_LOGIC_CASCADING];

                $logicDefsToBeSet = true;
            } else if ($this->metadata->get(['logicDefs', $scope, 'cascadingFields', $name])) {
                $this->prepareLogicDefsFields($logicDefs, $name);

                $logicDefs['cascadingFields'][$name] = null;

                $logicDefsToBeSet = true;
            }
        }

        if ($logicDefsToBeSet) {
            $this->metadata->set('logicDefs', $scope, $logicDefs);

            $metadataToBeSaved = true;
        }

        $entityDefs = $this->normalizeDefs($scope, $name, $fieldDefs);

        if ((array) $entityDefs) {
            $this->saveCustomEntityDefs($scope, $entityDefs);

            $this->isChanged = true;
        }

        if ($metadataToBeSaved) {
            $this->metadata->save();

            $this->isChanged = true;
        }

        if ($this->isChanged) {
            $this->processHook(
                methodName: 'afterSave',
                type: $type,
                scope: $scope,
                name: $name,
                defs: $fieldDefs,
                options: ['isNew' => $isNew],
            );
        }
    }

    /**
     * @param array<string, mixed> $logicDefs
     */
    private function prepareLogicDefsFields(array &$logicDefs, string $name): void
    {
        $logicDefs['fields'] ??= [];
        $logicDefs['fields'][$name] ??= [];
    }

    /**
     * @param array<string, mixed> $logicDefs
     */
    private function prepareLogicDefsOptions(array &$logicDefs, string $name): void
    {
        $logicDefs['options'] ??= [];
        $logicDefs['options'][$name] ??= [];
    }

    /**
     * @throws Error
     */
    public function delete(string $scope, string $name): void
    {
        if ($this->isCore($scope, $name)) {
            throw new Error("Cannot delete core field '$name' in '$scope'.");
        }

        if (!$this->isScopeCustomizable($scope)) {
            throw new Error("Entity type $scope is not customizable.");
        }

        $type = $this->metadata->get(['entityDefs', $scope, 'fields', $name, 'type']);

        if (
            in_array($type, [
                FieldType::LINK_MULTIPLE,
                FieldType::LINK,
                FieldType::LINK_ONE,
                FieldType::LINK_PARENT,
            ])
        ) {
            throw new Error("Field type $type cannot be removed.");
        }

        $this->processHook(
            methodName: 'beforeRemove',
            type: $type,
            scope: $scope,
            name: $name,
        );

        $unsets = [
            "fields.$name",
            "links.$name",
        ];

        if ($this->metadata->get("entityDefs.$scope.collection.orderBy") === $name) {
            $unsets[] = "entityDefs.$scope.collection.orderBy";
            $unsets[] = "entityDefs.$scope.collection.order";
        }

        $textFilterFields = $this->metadata->get("entityDefs.$scope.collection.textFilterFields");

        if (is_array($textFilterFields) && in_array($name, $textFilterFields)) {
            $textFilterFields = array_values(array_diff($textFilterFields, [$name]));

            $this->metadata->set('entityDefs', $scope, [
                'collection' => ['textFilterFields' => $textFilterFields]
            ]);
        }

        $this->metadata->delete('entityDefs', $scope, $unsets);

        $this->metadata->delete('logicDefs', $scope, [
            "fields.$name",
            "options.$name",
        ]);

        $this->metadata->save();

        $this->deleteLabel($scope, $name);

        $subFieldsDefs = $this->metadata->get(['fields', $type, 'fields']);

        if ($subFieldsDefs) {
            foreach ($subFieldsDefs as $partField => $partFieldData) {
                if ($this->metadata->get(['fields', $type, 'fields', 'naming']) === 'prefix') {
                    $subFieldName = $partField . ucfirst($name);
                } else {
                    $subFieldName = $name . ucfirst($partField);
                }

                $this->deleteLabel($scope, $subFieldName);
            }
        }

        $this->language->save();

        if ($this->baseLanguage->getLanguage() !== $this->language->getLanguage()) {
            $this->baseLanguage->save();
        }

        $this->processHook(
            methodName: 'afterRemove',
            type: $type,
            scope: $scope,
            name: $name,
        );
    }

    /**
     * @throws Error
     */
    public function resetToDefault(string $scope, string $name): void
    {
        if (!$this->isCore($scope, $name)) {
            throw new Error("Cannot reset to default custom field '$name' in '$scope'.");
        }

        if (!$this->metadata->get(['entityDefs', $scope, 'fields', $name])) {
            throw new Error("Not found field  field '$name' in '$scope'.");
        }

        $this->metadata->delete('entityDefs', $scope, ['fields.' . $name]);

        $this->metadata->delete('logicDefs', $scope, [
            "fields.$name",
            "options.$name",
            "cascadingFields.$name",
        ]);

        $this->metadata->save();

        $this->language->delete($scope, 'fields', $name);
        $this->language->delete($scope, 'options', $name);
        $this->language->delete($scope, 'tooltips', $name);

        $this->language->save();
    }

    /**
     * @param array<string, string> $value
     */
    private function setTranslatedOptions(
        string $scope,
        string $name,
        $value,
        bool $isNew,
        bool $isCustom
    ): void {

        if ($isNew || $isCustom) {
            $this->baseLanguage->set($scope, 'options', $name, $value);
        }

        $this->language->set($scope, 'options', $name, $value);
    }

    private function setLabel(
        string $scope,
        string $name,
        string $value,
        bool $isNew,
        bool $isCustom
    ): void {

        if ($isNew || $isCustom) {
            $this->baseLanguage->set($scope, 'fields', $name, $value);
        }

        $this->language->set($scope, 'fields', $name, $value);
    }

    private function setTooltipText(string $scope, string $name, string $value): void
    {
        if ($value !== '' && $value) {
            $this->language->set($scope, 'tooltips', $name, $value);
            $this->baseLanguage->set($scope, 'tooltips', $name, $value);
        } else {
            $this->language->delete($scope, 'tooltips', $name);
            $this->baseLanguage->delete($scope, 'tooltips', $name);
        }
    }

    private function deleteLabel(string $scope, string $name): void
    {
        $this->language->delete($scope, 'fields', $name);
        $this->language->delete($scope, 'tooltips', $name);
        $this->language->delete($scope, 'options', $name);

        $this->baseLanguage->delete($scope, 'fields', $name);
        $this->baseLanguage->delete($scope, 'tooltips', $name);
        $this->baseLanguage->delete($scope, 'options', $name);
    }

    /**
     * @return ?array<string, mixed>
     */
    private function getFieldDefs(string $scope, string $name)
    {
        $defs = $this->metadata->getObjects(['entityDefs', $scope, 'fields', $name]);

        if (is_object($defs)) {
            return get_object_vars($defs);
        }

        return $defs;
    }

    /**
     * @return ?array<string, mixed>
     */
    private function getCustomFieldDefs(string $scope, string $name)
    {
        $customDefs = $this->metadata->getCustom('entityDefs', $scope, (object) []);

        if (isset($customDefs->fields->$name)) {
            return (array) $customDefs->fields->$name;
        }

        return null;
    }

    private function saveCustomEntityDefs(string $scope, stdClass $newDefs): void
    {
        $customDefs = $this->metadata->getCustom('entityDefs', $scope, (object) []);

        if (isset($newDefs->fields)) {
            foreach ($newDefs->fields as $name => $defs) {
                if (!isset($customDefs->fields)) {
                    $customDefs->fields = (object) [];
                }

                $customDefs->fields->$name = $defs;
            }
        }

        if (isset($newDefs->links)) {
            foreach ($newDefs->links as $name => $defs) {
                if (!isset($customDefs->links)) {
                    $customDefs->links = (object) [];
                }

                $customDefs->links->$name = $defs;
            }
        }

        $this->metadata->saveCustom('entityDefs', $scope, $customDefs);
    }

    /**
     * @param array<string, mixed> $fieldDefs
     * @return array<string, mixed>
     */
    private function prepareFieldDefs(string $scope, string $name, array $fieldDefs): array
    {
        $type = $fieldDefs[FieldParam::TYPE] ?? throw new RuntimeException("No type.");

        $params = $this->prepareFieldParams($scope, $name, $type);

        $currentCustomFieldDefs = $this->getCustomFieldDefs($scope, $name) ?? [];
        $currentFieldDefs = $this->getFieldDefs($scope, $name) ?? [];

        $filteredFieldDefs = !empty($currentCustomFieldDefs) ? $currentCustomFieldDefs : [];

        $permittedParamList = $this->obtainPermittedParamList($params, $type);

        foreach ($fieldDefs as $param => $paramValue) {
            if (!in_array($param, $permittedParamList)) {
                continue;
            }

            $defaultParamValue = null;

            $paramType = $params[$param][FieldParam::TYPE] ?? null;

            if ($paramType === FieldType::BOOL) {
                $defaultParamValue = false;
            }

            $actualValue = array_key_exists($param, $currentFieldDefs) ?
                $currentFieldDefs[$param] :
                $defaultParamValue;

            if (
                !array_key_exists($param, $currentCustomFieldDefs) &&
                !Util::areValuesEqual($actualValue, $paramValue)
            ) {
                $filteredFieldDefs[$param] = $paramValue;

                continue;
            }

            if (array_key_exists($param, $currentCustomFieldDefs)) {
                $filteredFieldDefs[$param] = $paramValue;
            }
        }

        $filteredFieldDefs = $this->mergeWithFieldTypeFieldDefs($filteredFieldDefs);

        if ($currentCustomFieldDefs) {
            $currentCustomFieldDefs = array_diff_key($currentCustomFieldDefs, array_flip($permittedParamList));

            foreach ($currentCustomFieldDefs as $param => $value) {
                if (array_key_exists($param, $filteredFieldDefs)) {
                    continue;
                }

                $filteredFieldDefs[$param] = $value;
            }
        }

        return $filteredFieldDefs;
    }

    /**
     * @param array<string, mixed> $fieldDefs
     */
    private function normalizeDefs(string $scope, string $fieldName, array $fieldDefs): stdClass
    {
        $defs = (object) [];

        $normalizedFieldDefs = $this->prepareFieldDefs($scope, $fieldName, $fieldDefs);

        if ($normalizedFieldDefs) {
            $defs->fields = (object) [
                $fieldName => (object) $normalizedFieldDefs,
            ];
        }

        $metaLinkDefs = $this->metadataHelper->getLinkDefsInFieldMeta($scope, $fieldDefs);

        // @todo Revise. Should be field type defs, not field defs. Fix and test.
        /** Save links for the field. */
        $linkDefs = $fieldDefs['linkDefs'] ?? null;

        if (isset($linkDefs) || isset($metaLinkDefs)) {
            $metaLinkDefs = $metaLinkDefs ?? [];
            $linkDefs = $linkDefs ?? [];

            $normalizedLinkedDefs = Util::merge($metaLinkDefs, $linkDefs);

            if (!empty($normalizedLinkedDefs)) {
                $defs->links = (object) [
                    $fieldName => (object) $normalizedLinkedDefs,
                ];
            }
        }

        return $defs;
    }

    public function isChanged(): bool
    {
        return $this->isChanged;
    }

    private function isCore(string $scope, string $name): bool
    {
        $fieldDefs = $this->getFieldDefs($scope, $name);

        if ($fieldDefs === null) {
            return false;
        }

        $isCustom = $fieldDefs['isCustom'] ?? false;

        return !$isCustom;
    }

    private function isScopeCustom(string $scope): bool
    {
        return (bool) $this->metadata->get("scopes.$scope.isCustom");
    }

    /**
     * @todo Add interfaces for hooks.
     *
     * @param string $name
     * @param array<string, mixed> $defs
     * @param array<string, mixed> $options
     */
    private function processHook(
        string $methodName,
        ?string $type,
        string $scope,
        string $name,
        &$defs = [],
        $options = [],
    ): void {

        if (!$type) {
            return;
        }

        $hook = $this->getHook($type);

        if (!$hook) {
            return;
        }

        if (!method_exists($hook, $methodName)) {
            return;
        }

        $hook->$methodName($scope, $name, $defs, $options);
    }

    private function getHook(string $type): ?object
    {
        /** @var ?class-string $className */
        $className = $this->metadata->get(['fields', $type, 'hookClassName']);

        if (!$className) {
            return null;
        }

        return $this->injectableFactory->create($className);
    }

    private function isScopeCustomizable(string $scope): bool
    {
        if (!$this->metadata->get("scopes.$scope.customizable")) {
            return false;
        }

        if ($this->metadata->get("scopes.$scope.entityManager.fields") === false) {
            return false;
        }

        return true;
    }

    private function isCustomizable(string $scope, string $name): bool
    {
        if (!$this->isScopeCustomizable($scope)) {
            return false;
        }

        $defs = $this->metadata->get("entityDefs.$scope.fields.$name") ?? [];

        $utility = $defs['utility'] ?? false;
        $customizationDisabled = $defs['customizationDisabled'] ?? false;

        if ($utility || $customizationDisabled) {
            return false;
        }

        return true;
    }


    private function checkLinkAttributeConflict(string $scope, string $name): bool
    {
        return
            str_ends_with($name, 'Id') && $this->nameUtil->linkExists($scope, substr($name, 0, - 2)) ||
            str_ends_with($name, 'Name') && $this->nameUtil->linkExists($scope, substr($name, 0, - 4)) ||
            str_ends_with($name, 'Ids') && $this->nameUtil->linkExists($scope, substr($name, 0, - 3)) ||
            str_ends_with($name, 'Names') && $this->nameUtil->linkExists($scope, substr($name, 0, - 5)) ||
            str_ends_with($name, 'Type') && $this->nameUtil->linkExists($scope, substr($name, 0, - 4));
    }

    /**
     * @param array{name: string, type: string}[] $defsList
     * @return array<string, mixed>
     */
    private function getAdditionalParams(string $scope, string $type, array $defsList): array
    {
        $output = $this->additionalParamList;

        if ($this->metadata->get("scopes.$scope.lockable") === true) {
            $output['notLockable'] = [
                FieldParam::TYPE => FieldType::BOOL,
            ];
        }

        foreach ($defsList as $it) {
            $output[$it['name']] = [
                FieldParam::TYPE => $it['type'] ?? $type,
            ];
        }

        return $output;
    }

    /**
     * @return array<string, mixed>[]
     */
    private function getFieldTypeParamList(string $type): mixed
    {
        $fieldTypeDefs = $this->metadata->get("fields.$type") ?? [];

        return $fieldTypeDefs['params'] ?? [];
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function prepareFieldParams(string $scope, string $field, string $type): array
    {
        $additionalParamDefsList =
            $this->metadata->get("entityDefs.$scope.fields.$field.fieldManagerAdditionalParamList") ?? [];

        $additionalParamDefs = $this->getAdditionalParams(
            scope: $scope,
            type: $type,
            defsList: $additionalParamDefsList,
        );

        $paramDataList = $this->getFieldTypeParamList($type);

        $params = [];

        foreach ($paramDataList as $paramData) {
            $params[$paramData['name']] = $paramData;
        }

        foreach ($additionalParamDefs as $paramName => $paramValue) {
            if (isset($params[$paramName])) {
                continue;
            }

            $params[$paramName] = array_merge(['name' => $paramName], $paramValue);
        }

        return $params;
    }

    /**
     * @param array<string, mixed> $params
     * @return string[]
     */
    private function obtainPermittedParamList(array $params, string $type): array
    {
        $permittedParamList = array_merge(
            array_keys($params),
            array_keys($this->defaultParams[$type] ?? []),
        );

        return array_unique($permittedParamList);
    }

    /**
     * @param array<string, mixed> $filteredFieldDefs
     * @return array<string, mixed>
     */
    private function mergeWithFieldTypeFieldDefs(array $filteredFieldDefs): array
    {
        $metaFieldDefs = $this->metadataHelper->getFieldDefsInFieldMetadata($filteredFieldDefs);

        if ($metaFieldDefs !== null) {
            $filteredFieldDefs = Util::merge($metaFieldDefs, $filteredFieldDefs);
        }

        return $filteredFieldDefs;
    }

    /**
     * @param array<string, mixed> $fieldDefs
     */
    private function filterFieldDefs(string $scope, string $name, array &$fieldDefs): void
    {
        /** @var ?string[] $fieldManagerParamList */
        $fieldManagerParamList = $this->metadata->get("entityDefs.$scope.fields.$name.fieldManagerParamList");

        if ($fieldManagerParamList === null) {
            return;
        }

        $allowedList = [...$fieldManagerParamList, ...$this->filterIgnoreParamList];

        foreach ($fieldManagerParamList as $param) {
            $mappedList = $this->paramMapping[$param] ?? [];

            $allowedList = [...$allowedList, ...$mappedList];
        }

        $fieldDefs = array_intersect_key($fieldDefs, array_fill_keys($allowedList, true));
    }

    /**
     * @param array<string, mixed> $fieldDefs
     * @throws ValidationError
     */
    private function assertParamsValid(string $scope, string $name, array $fieldDefs, bool $isNew): void
    {
        $type = $fieldDefs[FieldParam::TYPE] ?? throw new RuntimeException("No type.");

        $currentValues = $isNew ? null : $this->getFieldDefs($scope, $name);

        $this->paramsValidator->assertValid(
            entityType: $scope,
            field: $name,
            paramDefsMap: $this->getTypedParamDefs($scope, $name, $type),
            currentValues: $currentValues,
            values: $fieldDefs,
        );
    }

    /**
     * @return array<string, array{type: string, ...<string, mixed>}>
     */
    private function getTypedParamDefs(string $scope, string $name, string $type): array
    {
        $params = $this->prepareFieldParams($scope, $name, $type);

        /** @var array{name: string, type?: string}[] $additionalList */
        $additionalList = $this->metadata->get("entityDefs.$scope.fields.$name.fieldManagerAdditionalParamList") ?? [];

        foreach ($additionalList as $item) {
            if (!isset($item['type'])) {
                unset($params[$item['name']]);
            }
        }

        /** @var array<string, array{type: string, ...<string, mixed>}> */
        return array_filter($params, fn ($defs) => isset($defs[FieldParam::TYPE]));
    }
}
