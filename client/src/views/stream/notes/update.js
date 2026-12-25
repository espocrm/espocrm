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

import NoteStreamView from 'views/stream/note';
import {hbs} from 'util/template';

class UpdateNoteStreamView extends NoteStreamView {

    // language=Handlebars
    template = hbs`
        {{#unless noEdit}}
        <div class="pull-right right-container">
        {{{right}}}
        </div>
        {{/unless}}

        <div class="stream-head-container">
            <div class="avatar-container">
                {{{avatar}}}
            </div>
            <div class="stream-head-text-container">
                {{#if iconHtml}}{{{iconHtml}}}{{/if}}<span class="message">{{{message}}}</span>
            </div>
        </div>

        {{#if statusText}}
            <div class="stream-post-container">
                <span class="label label-state label-{{statusStyle}}">{{statusText}}</span>
            </div>
        {{/if}}

        {{#if fieldDataList.length}}
            <div class="stream-details-container">
                <a
                    role="button"
                    tabindex="0"
                    data-action="expandDetails"
                    class="text-muted no-underline"
                ><span class="fas fa-chevron-down text-soft" data-role="icon"></span>
                    <span style="user-select: none"> </span>
                    <span class="fields small">{{fieldsString}}</span>
                </a>
            </div>
        {{/if}}

        <div class="hidden details stream-details-container">
            <table class="table audited-summary-table">
                <tbody>
                {{#each fieldDataList}}
                    <tr class="row" data-name="{{field}}">
                        <td style="width: 30%">
                            <span class="">{{label}}</span>
                        </td>
                        <td style="width: 30%" class="cell-was">
                            {{#unless noValues}}
                                {{{var was ../this}}}
                            {{/unless}}
                        </td>
                        <td style="width: 10%; text-align: center;">
                            {{#unless noValues}}
                                <span class="text-muted small fas fa-arrow-right"></span>
                            {{/unless}}
                        </td>
                        <td style="width: 30%" class="cell-became">
                            {{#unless noValues}}
                                {{{var became ../this}}}
                            {{/unless}}
                        </td>
                    </tr>
                {{/each}}
                </tbody>
            </table>
        </div>

        <div class="stream-date-container">
            <a class="small" href="#Note/view/{{model.id}}">{{{createdAt}}}</a>
        </div>
    `

    messageName = 'update'
    rowActionsView = 'views/stream/record/row-actions/update'

    statusText
    statusStyle

    /**
     * @private
     * @type {boolean}
     */
    isExpanded = false

    data() {
        const fieldsString = this.fieldDataList
            .map(it => it.label)
            .join(', ');

        return {
            ...super.data(),
            fieldDataList: this.fieldDataList,
            parentType: this.model.get('parentType'),
            iconHtml: this.getIconHtml(),
            fieldsString: fieldsString,
            statusText: this.statusText,
            statusStyle: this.statusStyle,
        };
    }

    init() {
        if (this.getUser().isAdmin()) {
            this.isRemovable = true;
        }

        super.init();
    }

    afterRender() {
        super.afterRender();

        if (this.isExpanded) {
            this.isExpanded = false;

            this.toggleDetails()
        }
    }

    setup() {
        this.addActionHandler('expandDetails', () => this.toggleDetails());

        this.createMessage();

        /** @type {Record} */
        const data = this.model.attributes.data;

        const parentType = this.model.attributes.parentType;

        if (data.value != null) {
            const statusField = this.statusField = this.getMetadata().get(`scopes.${parentType}.statusField`) ?? '';
            const statusValue = data.value;

            this.statusStyle = this.getMetadata()
                    .get(`entityDefs.${parentType}.fields.${statusField}.style.${statusValue}`) ||
                'default';

            this.statusText = this.getLanguage()
                .translateOption(statusValue, statusField, this.model.attributes.parentType);
        }

        this.wait(true);

        this.getModelFactory().create(parentType).then(model => {
            const modelWas = model;
            const modelBecame = model.clone();

            data.attributes = data.attributes || {};

            modelWas.set(data.attributes.was);
            modelBecame.set(data.attributes.became);

            this.fieldDataList = [];

            const fields = this.fieldList = data.fields ?? [];

            fields.forEach(field => {
                const type = model.getFieldType(field) || 'base';

                const viewName = model.getFieldParam(field, 'auditView') ??
                    model.getFieldParam(field, 'view') ??
                    this.getFieldManager().getViewName(type);

                const attributeList = this.getFieldManager().getEntityTypeFieldAttributeList(model.entityType, field);

                let hasValue = false;

                for (const attribute of attributeList) {
                    if (attribute in data.attributes.was) {
                        hasValue = true;

                        break;
                    }
                }

                if (!hasValue) {
                    this.fieldDataList.push({
                        field: field,
                        noValues: true,
                        label: this.translate(field, 'fields',  this.model.attributes.parentType),
                    });

                    return;
                }

                this.createView(field + 'Was', viewName, {
                    model: modelWas,
                    name: field,
                    readOnly: true,
                    mode: 'detail',
                    inlineEditDisabled: true,
                    selector: `.row[data-name="${field}"] .cell-was`,
                    auditData: {
                        type: 'was',
                    },
                });

                this.createView(field + 'Became', viewName, {
                    model: modelBecame,
                    name: field,
                    readOnly: true,
                    mode: 'detail',
                    inlineEditDisabled: true,
                    selector: `.row[data-name="${field}"] .cell-became`,
                    auditData: {
                        type: 'became',
                    },
                });

                this.fieldDataList.push({
                    field: field,
                    was: field + 'Was',
                    became: field + 'Became',
                    label: this.translate(field, 'fields',  this.model.attributes.parentType),
                });
            });

            this.wait(false);
        });
    }

    toggleDetails() {
        const target = this.element.querySelector('[data-action="expandDetails"]');

        const detailsElement = this.element.querySelector(':scope > .details');
        const fieldElement = this.element.querySelector(':scope > .stream-details-container > .fields');

        const iconElement = target.querySelector('[data-role="icon"]');

        if (!this.isExpanded) {
            detailsElement.classList.remove('hidden');
            fieldElement?.classList.add('hidden');

            this.fieldList.forEach(field => {
                const wasField = this.getView(field + 'Was');
                const becomeField = this.getView(field + 'Became');

                if (wasField && becomeField) {
                    wasField.trigger('panel-show-propagated');
                    becomeField.trigger('panel-show-propagated');
                }
            });

            iconElement.classList.remove('fa-chevron-down');
            iconElement.classList.add('fa-chevron-up');

            this.isExpanded = true;

            return;
        }

        detailsElement.classList.add('hidden');
        fieldElement?.classList.remove('hidden');

        iconElement.classList.remove('fa-chevron-up');
        iconElement.classList.add('fa-chevron-down');

        this.isExpanded = false;
    }
}

export default UpdateNoteStreamView;
