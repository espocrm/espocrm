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

import IntegrationsEditView from 'views/admin/integrations/edit';
import {hbs} from 'util/template';

/**
 * @deprecated As of v9.2.
 * @todo Remove in v9.3.
 */
export default class IntegrationsOauth2EditView extends IntegrationsEditView {

    // language=Handlebars
    template = hbs`
        <div class="button-container">
            <div class="btn-group">
                <button class="btn btn-primary btn-xs-wide" data-action="save">{{translate 'Save'}}</button>
                <button class="btn btn-default btn-xs-wide" data-action="cancel">{{translate 'Cancel'}}</button>
            </div>
        </div>

        <div class="row">
            <div class="col-sm-6">
                <div class="panel panel-default">
                    <div class="panel-body panel-body-form">
                        <div class="cell form-group" data-name="enabled">
                            <label
                                class="control-label"
                                data-name="enabled"
                            >{{translate 'enabled' scope='Integration' category='fields'}}</label>
                            <div class="field" data-name="enabled">{{{enabled}}}</div>
                        </div>
                        {{#each dataFieldList}}
                            <div class="cell form-group" data-name="{{./this}}">
                                <label
                                    class="control-label"
                                    data-name="{{./this}}"
                                >{{translate this scope='Integration' category='fields'}}</label>
                                <div class="field" data-name="{{./this}}">{{{var this ../this}}}</div>
                            </div>
                        {{/each}}
                        <div class="cell form-group" data-name="redirectUri">
                            <label
                                class="control-label"
                                data-name="redirectUri"
                            >{{translate 'redirectUri' scope='Integration' category='fields'}}</label>
                            <div class="field" data-name="redirectUri">
                                <input type="text" class="form-control" readonly value="{{redirectUri}}">
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-sm-6">
                {{#if helpText}}
                <div class="well">
                    {{{helpText}}}
                </div>
                {{/if}}
            </div>
        </div>
    `

    data() {
        const redirectUri = this.redirectUri || (this.getConfig().get('siteUrl') + '?entryPoint=oauthCallback');

        return {
            ...super.data(),
            redirectUri: redirectUri,
        };
    }
}
