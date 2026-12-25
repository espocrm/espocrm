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

import View from 'view';
import Utils from 'utils';
import {hbs} from 'util/template';

/** @module modules/crm/views/calendar/mode-buttons */

class CalendarModeButtons extends View {

    // language=Handlebars
    template = hbs`
        <div class="btn-group" role="group">
            <button
                type="button"
                class="btn btn-text dropdown-toggle"
                data-toggle="dropdown"
            >{{modeLabel}}&nbsp;<span class="caret"></span></button>
            <ul class="dropdown-menu pull-right">
                {{#each modeDataList}}
                    <li>
                        <a
                            role="button"
                            tabindex="0"
                            class="{{#ifEqual mode ../mode}} active{{/ifEqual}}"
                            data-action="mode"
                            data-mode="{{mode}}"
                        ><span class="item-text">{{label}}</span></a>
                    </li>
                {{/each}}
                {{#if modeDataList.length}}
                    <li class="divider"></li>
                {{/if}}
                {{#each scopeFilterDataList}}
                    <li>
                        <a
                            role="button"
                            tabindex="0"
                            data-action="toggleScopeFilter"
                            data-name="{{scope}}"
                        >
                            <span class="fas fa-check filter-check-icon check-icon pull-right{{#if disabled}} hidden {{/if}}"></span>
                            <div>
                                {{~#if iconClass~}}
                                    <span class="item-icon {{iconClass}}"></span>
                                {{~/if~}}
                                <span class="item-text">{{translate scope category='scopeNamesPlural'}}</span>
                            </div>
                        </a>
                    </li>
                {{/each}}
                {{#if hasMoreItems}}
                    <li class="divider"></li>
                {{/if}}
                {{#if isCustomViewAvailable}}
                    <li>
                        <a
                            role="button"
                            tabindex="0"
                            data-action="createCustomView"
                        >
                            <span class="item-icon fas fa-plus"></span>
                            {{~null~}}
                            <span class="item-text">{{translate 'Create Shared View' scope='Calendar'}}</span>
                        </a>
                    </li>
                {{/if}}
                {{#if hasWorkingTimeCalendarLink}}
                    <li>
                        <a href="#WorkingTimeCalendar">
                            <span class="item-text">{{translate 'WorkingTimeCalendar' category='scopeNamesPlural'}}</span>
                        </a>
                    </li>
                {{/if}}
            </ul>
        </div>
    `

    data() {
        const scopeFilterList = Utils.clone(this.scopeList);
        scopeFilterList.unshift('all');

        const scopeFilterDataList = [];

        this.scopeList.forEach(scope => {
            scopeFilterDataList.push({
                scope,
                disabled: !this.getCalendarParentView().enabledScopeList.includes(scope),
                iconClass: this.getMetadata().get(`clientDefs.${scope}.iconClass`),
            });
        });

        const modeData = this.getModeDataList().find(it => it.mode === this.mode);
        const modeLabel = modeData?.label;

        return {
            mode: this.mode,
            modeLabel,
            modeDataList: this.getModeDataList(),
            scopeFilterDataList: scopeFilterDataList,
            isCustomViewAvailable: this.isCustomViewAvailable,
            hasMoreItems: this.isCustomViewAvailable,
            hasWorkingTimeCalendarLink: this.getAcl().checkScope('WorkingTimeCalendar'),
        };
    }

    /**
     * @return {
     *     import('modules/crm/views/calendar/calendar').default|
     *     import('modules/crm/views/calendar/timeline').default
     * }
     */
    getCalendarParentView() {
        // noinspection JSValidateTypes
        return this.getParentView();
    }

    setup() {
        this.isCustomViewAvailable = this.options.isCustomViewAvailable;
        this.modeList = this.options.modeList;
        this.scopeList = this.options.scopeList;
        this.mode = this.options.mode;
    }

    /**
     * @param {boolean} [originalOrder]
     * @return {{mode: string, label: string, labelShort: string}[]}
     */
    getModeDataList(originalOrder) {
        const list = [];

        this.modeList.forEach(name => {
            const o = {
                mode: name,
                label: this.translate(name, 'modes', 'Calendar'),
                labelShort: this.translate(name, 'modes', 'Calendar').substring(0, 2),
            };

            list.push(o);
        });

        if (this.isCustomViewAvailable) {
            (this.getPreferences().get('calendarViewDataList') || []).forEach(item => {
                item = Utils.clone(item);

                item.mode = 'view-' + item.id;
                item.label = item.name;
                item.labelShort = (item.name || '').substring(0, 2);

                list.push(item);
            });
        }

        if (originalOrder) {
            return list;
        }

        let currentIndex = -1;

        list.forEach((item, i) => {
            if (item.mode === this.mode) {
                currentIndex = i;
            }
        });

        return list;
    }
}

export default CalendarModeButtons;
