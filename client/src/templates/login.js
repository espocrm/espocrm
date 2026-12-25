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
                <div class="panel-heading">
                    <div class="logo-container">
                        <img
                            src="{{logoSrc}}"
                            class="logo"
                        >
                    </div>
                </div>

                <div class="panel-body{{#if anotherUser}} another-user {{/if}}">
                    <div>
                        <form id="login-form">
                            {{#if hasSignIn}}
                                <div class="cell" data-name="sign-in">
                                    {{#if hasFallback}}
                                        <div class="pull-right">
                                            <a
                                                role="button"
                                                tabindex="0"
                                                class="btn btn-link btn-icon"
                                                data-action="showFallback"
                                            ><span class="fas fa-chevron-down"></span></a>
                                        </div>
                                    {{/if}}
                                    <button
                                        class="btn btn-default btn-x-wide"
                                        id="sign-in"
                                        type="button"
                                    >{{signInText}}</button>
                                </div>
                            {{/if}}

                            <div class="form-group cell" data-name="username">
                                <label for="field-userName">{{translate 'Username'}}</label>
                                <input
                                    type="text"
                                    name="username"
                                    id="field-userName"
                                    class="form-control"
                                    autocapitalize="off"
                                    spellcheck="false"
                                    tabindex="1"
                                    autocomplete="username"
                                    maxlength="255"
                                >
                            </div>

                            <div class="form-group cell" data-name="password">
                                <label for="field-password">{{translate 'Password'}}</label>
                                <div data-role="password-input-container">
                                    <input
                                        type="password"
                                        name="password"
                                        id="field-password"
                                        class="form-control"
                                        tabindex="2"
                                        autocomplete="current-password"
                                        maxlength="255"
                                    >
                                    <a
                                        role="button"
                                        data-action="toggleShowPassword"
                                        class="text-soft"
                                        title="{{translate 'View'}}"
                                    ><span class="far fa-eye"></span></a>
                                </div>
                            </div>

                            {{#if anotherUser}}
                                <div class="form-group cell">
                                    <label>{{translate 'Log in as'}}</label>
                                    <div>{{anotherUser}}</div>
                                </div>
                            {{/if}}

                            <div class="margin-top-2x cell" data-name="submit">
                                {{#if showForgotPassword ~}}
                                    <a
                                        role="button"
                                        class="btn btn-link btn-text btn-text-hoverable btn-sm pull-right margin-top-sm"
                                        data-action="passwordChangeRequest"
                                        tabindex="4"
                                    >{{translate 'Forgot Password?' scope='User'}}</a>
                                {{~/if}}
                                    <button
                                        type="submit"
                                        class="btn btn-primary btn-s-wide"
                                        id="btn-login"
                                        tabindex="3"
                                    >{{logInText}}</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <footer>{{{footer}}}</footer>
`;
