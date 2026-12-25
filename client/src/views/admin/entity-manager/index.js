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
import EntityManagerExportModalView from 'views/admin/entity-manager/modals/export';
import {hbs} from 'util/template';

class EntityManagerIndexView extends View {

    // language=Handlebars
    template = hbs`
        <div class="page-header"><h3><a href="#Admin">{{translate 'Administration'}}</a>
        <span class="breadcrumb-separator"><span></span></span>
        {{translate 'Entity Manager' scope='Admin'}}</h3></div>

        <div class="button-container">
            <div class="btn-group">
                <button class="btn btn-default" data-action="createEntity">
                    <span class="fas fa-plus fa-sm"></span><span>{{translate 'Create Entity' scope='Admin'}}</span>
                </button>
                <button
                    class="btn btn-default dropdown-toggle"
                    data-toggle="dropdown"
                ><span class="fas fa-ellipsis-h"></span></button>
                <ul class="dropdown-menu pull-right">
                    <li>
                        <a
                            role="button"
                            data-action="export"
                            tabindex="0"
                        >{{translate 'Export'}}</a>
                    </li>
                </ul>
            </div>
        </div>

        <div class="row">
        <div class="col-md-11">

        <div class="margin-bottom-2x margin-top">
            <input
                type="text"
                maxlength="64"
                placeholder="{{translate 'Search'}}"
                data-name="quick-search"
                class="form-control"
                spellcheck="false"
            >
        </div>
        <table class="table table-hover table-panel scopes-table">
            <thead>
                <tr>
                    <th>{{translate 'label' scope='EntityManager' category='fields'}}</th>
                    <th style="width: 27%">{{translate 'name' scope='EntityManager' category='fields'}}</th>
                    <th style="width: 19%">{{translate 'type' scope='EntityManager' category='fields'}}</th>
                    <th style="width: 19%">{{translate 'module' scope='EntityManager' category='fields'}}</th>
                </tr>
            </thead>
            <tbody>
            {{#each scopeDataList}}
                <tr data-scope="{{name}}" class="scope-row">
                    <td>
                        {{#if hasView}}
                        <a href="#Admin/entityManager/scope={{name}}">{{label}}</a>
                        {{else}}
                        {{label}}
                        {{/if}}
                    </td>
                    <td>
                        {{name}}
                    </td>
                    <td>
                        {{#if type}}
                        {{translateOption type field='type' scope='EntityManager'}}
                        {{/if}}
                    </td>
                    <td>
                        {{#if module}}
                            {{translateOption module field='module' scope='EntityManager'}}
                        {{/if}}
                    </td>
                </tr>
            {{/each}}
            </tbody>
        </table>
        <div class="no-data hidden">{{translate 'No Data'}}</div>
        </div>
        </div>
    `
    scopeDataList = null
    scope = null

    data() {
        return {
            scopeDataList: this.scopeDataList,
        };
    }

    events = {
        /** @this EntityManagerIndexView */
        'click button[data-action="createEntity"]': function () {
            this.getRouter().navigate('#Admin/entityManager/create&', {trigger: true});
        },
        /** @this EntityManagerIndexView */
        'keyup input[data-name="quick-search"]': function (e) {
            this.processQuickSearch(e.currentTarget.value);
        },
    }

    setupScopeData() {
        this.scopeDataList = [];

        let scopeList = Object.keys(this.getMetadata().get('scopes'))
            .sort((v1, v2) => {
                return v1.localeCompare(v2);
            });

        const scopeListSorted = [];

        scopeList.forEach(scope => {
            const d = this.getMetadata().get('scopes.' + scope);

            if (d.entity && d.customizable) {
                scopeListSorted.push(scope);
            }
        });

        scopeList.forEach(scope => {
            const d = this.getMetadata().get('scopes.' + scope);

            if (d.entity && !d.customizable) {
                scopeListSorted.push(scope);
            }
        });

        scopeList = scopeListSorted;

        scopeList.forEach(scope => {
            const defs = /** @type {Record} */this.getMetadata().get('scopes.' + scope);

            let isRemovable = !!defs.isCustom;

            if (defs.isNotRemovable) {
                isRemovable = false;
            }

            this.scopeDataList.push({
                name: scope,
                isCustom: defs.isCustom,
                isRemovable: isRemovable,
                hasView: defs.customizable,
                type: defs.type,
                label: this.getLanguage().translate(scope, 'scopeNames'),
                layouts: defs.layouts,
                module: defs.module !== 'Crm' ? defs.module : null,
            });
        });
    }

    setup() {
        this.setupScopeData();

        this.addActionHandler('export', () => this.actionExport());
    }

    afterRender() {
        this.$noData = this.$el.find('.no-data');

        this.$el.find('input[data-name="quick-search"]').focus();
    }

    updatePageTitle() {
        this.setPageTitle(this.getLanguage().translate('Entity Manager', 'labels', 'Admin'));
    }

    processQuickSearch(text) {
        text = text.trim();

        const $noData = this.$noData;

        $noData.addClass('hidden');

        if (!text) {
            this.$el.find('table tr.scope-row').removeClass('hidden');

            return;
        }

        const matchedList = [];

        const lowerCaseText = text.toLowerCase();

        this.scopeDataList.forEach(item => {
            let matched = false;

            if (
                item.label.toLowerCase().indexOf(lowerCaseText) === 0 ||
                item.name.toLowerCase().indexOf(lowerCaseText) === 0
            ) {
                matched = true;
            }

            if (!matched) {
                const wordList = item.label.split(' ')
                    .concat(
                        item.label.split(' ')
                    );

                wordList.forEach((word) => {
                    if (word.toLowerCase().indexOf(lowerCaseText) === 0) {
                        matched = true;
                    }
                });
            }

            if (matched) {
                matchedList.push(item.name);
            }
        });

        if (matchedList.length === 0) {
            this.$el.find('table tr.scope-row').addClass('hidden');

            $noData.removeClass('hidden');

            return;
        }

        this.scopeDataList
            .map(item => item.name)
            .forEach(scope => {
                if (!~matchedList.indexOf(scope)) {
                    this.$el.find('table tr.scope-row[data-scope="'+scope+'"]').addClass('hidden');

                    return;
                }

                this.$el.find('table tr.scope-row[data-scope="'+scope+'"]').removeClass('hidden');
            });
    }

    actionExport() {
        const view = new EntityManagerExportModalView();

        this.assignView('dialog', view)
            .then(() => {
                view.render();
            })
    }
}

export default EntityManagerIndexView;
