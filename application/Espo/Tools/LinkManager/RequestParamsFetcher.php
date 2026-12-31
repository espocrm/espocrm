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

namespace Espo\Tools\LinkManager;

use Espo\Core\Api\Request;
use Espo\Core\Exceptions\BadRequest;
use stdClass;

/**
 * @internal
 */
class RequestParamsFetcher
{
    /**
     * @throws BadRequest
     */
    public function fetchCreate(Request $request): LinkCreateParams
    {
        $entityType = $request->getRouteParam('entityType') ?? throw new BadRequest();

        $data = $request->getParsedBody();

        $foreignLink = $this->getRequiredString($data, 'linkForeign');

        return new LinkCreateParams(
            type: $this->getType($data),
            entityType: htmlspecialchars($entityType),
            link: $this->getRequiredString($data, 'link'),
            foreignLink: $foreignLink,
            label: $this->getRequiredString($data, 'label'),
            foreignLabel: $this->getEscapedString($data, 'labelForeign') ?? $foreignLink,
            foreignEntityType: $this->getEscapedString($data, 'entityForeign'),
            relationName: $this->getEscapedString($data, 'relationName'),
            linkMultipleField: $this->getBool($data, 'linkMultipleField') ?? false,
            foreignLinkMultipleField: $this->getBool($data, 'linkMultipleFieldForeign') ?? false,
            audited: $this->getBool($data, 'audited') ?? false,
            foreignAudited: $this->getBool($data, 'auditedForeign') ?? false,
            layout: $this->getString($data, 'layout'),
            foreignLayout: $this->getString($data, 'layoutForeign'),
            selectFilter: $this->getString($data, 'selectFilter'),
            foreignSelectFilter: $this->getString($data, 'selectFilterForeign'),
            parentEntityTypeList: $this->getStringList($data, 'parentEntityTypeList'),
            foreignLinkEntityTypeList: $this->getStringList($data, 'foreignLinkEntityTypeList'),
        );
    }

    /**
     * @throws BadRequest
     */
    public function fetchUpdate(Request $request): LinkUpdateParams
    {
        $entityType = $request->getRouteParam('entityType') ?? throw new BadRequest();
        $link = $request->getRouteParam('link') ?? throw new BadRequest();

        $data = $request->getParsedBody();

        $params = LinkUpdateParams::create(
            entityType: htmlspecialchars($entityType),
            link: htmlspecialchars($link),
            foreignEntityType: $this->getEscapedString($data, 'entityForeign'),
            foreignLink: $this->getEscapedString($data, 'linkForeign'),
        );

        $params = $this->applyLabels($params, $data);
        $params = $this->applyFlags($params, $data);
        $params = $this->applyPanelParams($params, $data);

        return $this->applyEntityTypeLists($params, $data);
    }

    /**
     * @throws BadRequest
     */
    private function applyLabels(LinkUpdateParams $params, stdClass $data): LinkUpdateParams
    {
        $label = $this->getEscapedString($data, 'label');

        if ($label !== null) {
            $params = $params->withLabel($label);
        }

        $foreignLabel = $this->getEscapedString($data, 'labelForeign');

        if ($foreignLabel !== null) {
            $params = $params->withForeignLabel($foreignLabel);
        }

        return $params;
    }

    private function applyFlags(LinkUpdateParams $params, stdClass $data): LinkUpdateParams
    {
        $linkMultipleField = $this->getBool($data, 'linkMultipleField');

        if ($linkMultipleField !== null) {
            $params = $params->withLinkMultipleField($linkMultipleField);
        }

        $foreignLinkMultipleField = $this->getBool($data, 'linkMultipleFieldForeign');

        if ($foreignLinkMultipleField !== null) {
            $params = $params->withForeignLinkMultipleField($foreignLinkMultipleField);
        }

        $audited = $this->getBool($data, 'audited');

        if ($audited !== null) {
            $params = $params->withAudited($audited);
        }

        $foreignAudited = $this->getBool($data, 'auditedForeign');

        if ($foreignAudited !== null) {
            $params = $params->withForeignAudited($foreignAudited);
        }

        return $params;
    }

    /**
     * Null is a meaningful value for these parameters.
     *
     * @throws BadRequest
     */
    private function applyPanelParams(LinkUpdateParams $params, stdClass $data): LinkUpdateParams
    {
        if (property_exists($data, 'layout')) {
            $params = $params->withLayout($this->getString($data, 'layout'));
        }

        if (property_exists($data, 'layoutForeign')) {
            $params = $params->withForeignLayout($this->getString($data, 'layoutForeign'));
        }

        if (property_exists($data, 'selectFilter')) {
            $params = $params->withSelectFilter($this->getString($data, 'selectFilter'));
        }

        if (property_exists($data, 'selectFilterForeign')) {
            $params = $params->withForeignSelectFilter($this->getString($data, 'selectFilterForeign'));
        }

        return $params;
    }

    /**
     * @throws BadRequest
     */
    private function applyEntityTypeLists(LinkUpdateParams $params, stdClass $data): LinkUpdateParams
    {
        $parentEntityTypeList = $this->getStringList($data, 'parentEntityTypeList');

        if ($parentEntityTypeList !== null) {
            $params = $params->withParentEntityTypeList($parentEntityTypeList);
        }

        $foreignLinkEntityTypeList = $this->getStringList($data, 'foreignLinkEntityTypeList');

        if ($foreignLinkEntityTypeList !== null) {
            $params = $params->withForeignLinkEntityTypeList($foreignLinkEntityTypeList);
        }

        return $params;
    }

    /**
     * @throws BadRequest
     */
    private function getType(stdClass $data): RelationshipType
    {
        $value = $this->getRequiredString($data, 'linkType');

        return RelationshipType::tryFrom($value) ?? throw new BadRequest("Bad linkType.");
    }

    /**
     * @throws BadRequest
     */
    private function getRequiredString(stdClass $data, string $name): string
    {
        $value = $this->getEscapedString($data, $name);

        if (!$value) {
            throw new BadRequest("No $name.");
        }

        return $value;
    }

    /**
     * @throws BadRequest
     */
    private function getEscapedString(stdClass $data, string $name): ?string
    {
        $value = $this->getString($data, $name);

        if ($value === null) {
            return null;
        }

        return htmlspecialchars($value);
    }

    /**
     * @throws BadRequest
     */
    private function getString(stdClass $data, string $name): ?string
    {
        $value = $data->$name ?? null;

        if ($value !== null && !is_string($value)) {
            throw new BadRequest("Bad $name.");
        }

        return $value;
    }

    private function getBool(stdClass $data, string $name): ?bool
    {
        $value = $data->$name ?? null;

        if ($value === null) {
            return null;
        }

        return (bool) $value;
    }

    /**
     * @return ?string[]
     * @throws BadRequest
     */
    private function getStringList(stdClass $data, string $name): ?array
    {
        $value = $data->$name ?? null;

        if ($value !== null && !is_array($value)) {
            throw new BadRequest("Bad $name.");
        }

        return $value;
    }
}
