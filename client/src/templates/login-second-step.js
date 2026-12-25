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

import {hbs} from 'util/template';

// language=Handlebars
export default hbs`
    <div class="container content">
        <div class="container-centering">
        <div id="login" class="panel panel-default block-center-sm">
            <div class="panel-body">
                <div>
                    {{#if message}}
                        <div
                            class="complex-text margin-bottom-2x center-align small text-soft"
                        >{{complexText message}}</div>
                    {{/if}}

                    <form id="login-form">
                        <div class="form-group cell">
                            <label for="field-code">{{translate 'Code' scope='User'}}</label>
                            <input
                                type="text"
                                data-name="field-code"
                                id="field-code"
                                class="form-control"
                                autocapitalize="off"
                                spellcheck="false"
                                tabindex="1"
                                autocomplete="one-time-code"
                                maxlength="{{codeLength}}"
                                inputmode="numeric"
                                pattern="[0-9]*"
                            >
                        </div>
                        <div class="margin-top-2x">
                            <a
                                role="button"
                                class="btn btn-link pull-right"
                                data-action="backToLogin"
                                tabindex="4"
                            >{{translate 'Back to login form' scope='User'}}</a>
                            <button
                                type="submit"
                                class="btn btn-primary btn-s-wide"
                                id="btn-send"
                                tabindex="2"
                            >{{translate 'Submit'}}</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        </div>
    </div>
    <footer>{{{footer}}}</footer>
`;
