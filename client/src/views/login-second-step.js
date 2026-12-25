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
import Ui from 'ui';
import Ajax from 'ajax';
import {hbs} from 'util/template';

class LoginSecondStepView extends View {

    /** @inheritDoc */
    // language=Handlebars
    template = hbs`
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
    `

    /** @inheritDoc */
    views =  {
        footer: {
            fullSelector: 'body > footer',
            view: 'views/site/footer',
        },
    }

    /**
     * @type {string|null}
     * @private
     */
    anotherUser = null

    /**
     * Headers composed in the first step.
     *
     * @type {Object.<string, string>}
     * @private
     */
    headers =  null

    /** @private */
    isPopoverDestroyed = false

    /**
     * @private
     * @type {HTMLInputElement}
     */
    codeElement

    /**
     * @private
     * @type {HTMLButtonElement}
     */
    submitElement

    /**
     * @private
     * @type {number}
     */
    static CODE_LENGTH = 7

    /**
     * @private
     * @type {number}
     */
    codeLength

    data() {
        return {
            message: this.message,
            codeLength: this.codeLength,
        };
    }

    setup() {
        /**
         * @type {{
         *     message?: string,
         *     data?: {
         *         codeLength?: number,
         *     },
         * }}
         */
        const loginData = this.options.loginData ?? {};

        this.message = this.translate(loginData.message, 'messages', 'User');
        this.anotherUser = this.options.anotherUser || null;
        this.headers = this.options.headers || {};

        this.codeLength = loginData.data?.codeLength ?? LoginSecondStepView.CODE_LENGTH;

        this.addHandler('submit', '#login-form', e => {
            e.preventDefault();

            this.send();
        });

        this.addHandler('input', 'input[data-name="field-code"]', (_, /** HTMLInputElement */target) => {
            target.value = target.value.replace(/[^0-9]/g, '');
        });

        this.addHandler('keydown', '', e => {
            if (Utils.getKeyFromKeyEvent(e) === 'Control+Enter') {
                e.preventDefault();

                this.send();
            }
        });

        this.addActionHandler('backToLogin', () => this.trigger('back'));

    }

    afterRender() {
        this.codeElement = this.element.querySelector('[data-name="field-code"]');
        this.submitElement = this.element.querySelector('#btn-send');

        this.codeElement.focus();
    }

    /**
     * @private */
    send() {
        const code = this.codeElement.value.trim().replace(/\s/g, '');

        const userName = this.options.userName;
        const headers = Utils.clone(this.headers);

        if (code === '') {
            this.processEmptyCode();

            return;
        }

        this.disableForm();

        headers['Espo-Authorization-Code'] = code;
        headers['Espo-Authorization-Create-Token-Secret'] = 'true';

        if (this.anotherUser !== null) {
            headers['X-Another-User'] = this.anotherUser;
        }

        this.notifyLoading();

        Ajax
            .getRequest('App/user', null, {
                login: true,
                headers: headers,
            })
            .then(data => {
                Ui.notify(false);

                this.triggerLogin(userName, data);
            })
            .catch(xhr => {
                this.enableForm();


                if (xhr.status === 401) {
                    const statusReason = xhr.getResponseHeader('X-Status-Reason');

                    if (statusReason === 'error') {
                        this.onError();

                        return;
                    }

                    this.onWrongCredentials();
                }
            });
    }

    /**
     * Trigger login to proceed to the application.
     *
     * @private
     * @param {string} userName A username.
     * @param {Object.<string, *>} data Data returned from the `App/user` request.
     */
    triggerLogin(userName, data) {
        if (this.anotherUser) {
            data.anotherUser = this.anotherUser;
        }

        if (!userName) {
            userName = (data.user || {}).userName;
        }

        this.trigger('login', userName, data);
    }

    /**
     * @private
     */
    processEmptyCode() {
        this.isPopoverDestroyed = false;

        const message = this.getLanguage().translate('codeIsRequired', 'messages', 'User');

        const popover = Ui.popover(this.codeElement, {
            placement: 'bottom',
            container: 'body',
            content: message,
            trigger: 'manual',
            noToggleInit: true,
        }, this);

        popover.show();

        const cellElement = this.codeElement.closest('.form-group');

        cellElement.classList.add('has-error');

        cellElement.addEventListener('mousedown', () => {
            cellElement.classList.remove('has-error');

            if (this.isPopoverDestroyed) {
                return;
            }

            popover.destroy();

            this.isPopoverDestroyed = true;
        }, {once: true});
    }

    /**
     * @private
     */
    onFail(message) {
        const cellElement = this.element.querySelector('#login .form-group');

        cellElement.classList.add('has-error');

        cellElement.addEventListener('mousedown', () => {
            cellElement.classList.remove('has-error');
        }, {once: true});

        Ui.error(this.translate(message, 'messages', 'User'));
    }

    /**
     * @private
     */
    onError() {
        this.onFail('loginError');
    }

    /**
     * @private
     */
    onWrongCredentials() {
        this.onFail('wrongCode');
    }

    /**
     * @private
     */
    notifyLoading() {
        Ui.notifyWait();
    }

    /**
     * @private
     */
    disableForm() {
        this.submitElement.classList.add('disabled');
        this.submitElement.setAttribute('disabled', 'disabled');
    }

    /**
     * @private
     */
    enableForm() {
        this.submitElement.classList.remove('disabled');
        this.submitElement.removeAttribute('disabled');
    }
}

// noinspection JSUnusedGlobalSymbols
export default LoginSecondStepView;
