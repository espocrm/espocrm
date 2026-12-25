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
import Ajax from 'ajax';
import {hbs} from 'util/template';

export default class extends View {

    // language=Handlebars
    template = hbs`
        <div class="page-header"><h3><a href="#Admin">{{translate 'Administration'}}</a>
        <span class="breadcrumb-separator"><span></span></span>
        {{translate 'System Requirements' scope='Admin'}}</h3></div>

        {{#if noAccess}}
            <div class="panel panel-default">
                <div class="panel-body">
                    {{translate 'error403' category='messages'}}
                </div>
            </div>
        {{else}}
            <div class="panel panel-default">
                <table class="table table-striped table-no-overflow table-fixed">
                    <thead>
                    <tr>
                        <th><h5>{{translate 'PHP Settings' scope='Admin'}}</h5></th>
                        <th style="width: 24%"></th>
                        <th style="width: 24%"></th>
                    </tr>
                    </thead>
                    <tbody>
                    {{#each phpRequirementList}}
                        <tr class="list-row">
                            <td class="cell">
                                {{translate @key scope='Admin' category='systemRequirements'}}
                            </td>
                            <td class="cell">{{actual}}</td>
                            <td class="cell">
                                {{#if acceptable}} <span class="text-success">{{translate 'Success' scope='Admin'}}</span>
                                {{else}}
                                    <span class="text-danger">{{translate 'Fail' scope='Admin'}}
                                        {{#ifEqual type 'lib'}} ({{translate 'extension is missing' scope='Admin'}}) {{/ifEqual}}
                                        {{#ifEqual type 'param'}} ({{required}} {{translate 'is recommended' scope='Admin'}}) {{/ifEqual}}
                                </span> {{/if}}
                            </td>
                        </tr>
                    {{/each}}
                    </tbody>
                </table>
            </div>

            <div class="panel panel-default">
                <table class="table table-striped table-no-overflow table-fixed">
                    <thead>
                    <tr>
                        <th><h5>{{translate 'Database Settings' scope='Admin'}}</h5></th>
                        <th style="width: 24%"></th>
                        <th style="width: 24%"></th>
                    </tr>
                    </thead>
                    <tbody>
                    {{#each databaseRequirementList}}
                        <tr class="">
                            <td class="cell">
                                {{translate @key scope='Admin' category='systemRequirements'}}
                            </td>
                            <td class="cell" style="width: 24%">{{actual}}</td>
                            <td class="cell" style="width: 24%">
                                {{#if acceptable}}
                                    <span class="text-success">{{translate 'Success' scope='Admin'}}</span>
                                {{else}}
                                    <span class="text-danger">{{translate 'Fail' scope='Admin'}}
                                        {{#ifEqual type 'param'}} ({{required}} {{translate 'is recommended' scope='Admin'}}) {{/ifEqual}}
                                </span>
                                {{/if}}
                            </td>
                        </tr>
                    {{/each}}
                    </tbody>
                </table>
            </div>

            <div class="panel panel-default">
                <table class="table table-striped table-no-overflow table-fixed">
                    <thead>
                    <tr>
                        <th><h5>{{translate 'Permissions' scope='Admin'}}</h5></th>
                        <th style="width: 24%"></th>
                        <th style="width: 24%"></th>
                    </tr>
                    </thead>
                    <tbody>
                    {{#each permissionRequirementList}}
                        <tr>
                            <td class="cell">
                                {{translate @key scope='Admin' category='systemRequirements'}}
                            </td>
                            <td class="cell" style="width: 24%">{{translate type scope='Admin' category='systemRequirements'}}</td>
                            <td class="cell" style="width: 24%">
                                {{#if acceptable}}
                                    <span class="text-success">{{translate 'Success' scope='Admin'}}</span>
                                {{else}}
                                    <span class="text-danger">{{translate 'Fail' scope='Admin'}}</span>
                                {{/if}}
                            </td>
                        </tr>
                    {{/each}}
                    </tbody>
                </table>
            </div>

            <div class="row">
                <div class="col-md-12">
                    <div class="pull-right">
                        <a
                            target="_blank"
                            href="https://docs.espocrm.com/administration/server-configuration/"
                        ><strong>{{translate 'Configuration Instructions' scope='Admin'}}</strong></a>
                    </div>
                </div>
            </div>
        {{/if}}
    `

    /** @type {Record} */
    requirements

    /**
     * @private
     * @type {boolean}
     */
    noAccess = false

    data() {
        return {
            phpRequirementList: this.requirements.php,
            databaseRequirementList: this.requirements.database,
            permissionRequirementList: this.requirements.permission,
            noAccess: this.noAccess,
        };
    }

    setup() {
        this.requirements = {};

        this.wait(this.loadData());
    }

    async loadData() {
        Espo.Ui.notifyWait();

        try {
            this.requirements = await Espo.Ajax.getRequest('Admin/action/systemRequirementList');
        } catch(e) {
            this.noAccess = true;

            if ('errorIsHandled' in e) {
                e.errorIsHandled = true;
            }
        }

        Espo.Ui.notify();
    }
}
