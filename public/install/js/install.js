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

const InstallScript = function(opt) {
    this.reChecking = false;

    if (typeof(opt.action) !== 'undefined') {
        this.action = opt.action;

        this[this.action]();
    }

    if (typeof(opt.langs) !== 'undefined') {
        this.langs = opt.langs;
    }

    if (typeof(opt.modRewriteUrl) !== 'undefined') {
        this.modRewriteUrl = opt.modRewriteUrl;
    }

    if (typeof(opt.apiPath) !== 'undefined') {
        this.apiPath = opt.apiPath.slice(1) + '/';
    }

    if (typeof(opt.serverType) !== 'undefined') {
        this.serverType = opt.serverType;
    }

    if (typeof(opt.OS) !== 'undefined') {
        this.OS = opt.OS;
    }

    this.connectionSettings = {};
    this.userSettings = {};
    this.systemSettings = {};

    this.checkActions = [
        {
            'action': 'checkPermission',
            'break': true
        },
        {
            'action': 'saveSettings',
            'break': true
        },
        {
            'action': 'checkModRewrite',
            'break': true
        },
        {
            'action': 'buildDatabase',
            'break': true
        },
    ];

    this.checkIndex = 0;

    this.initSanitizeHtml();
}

InstallScript.prototype.main = function() {
    const nextAction = 'step1';

    this.addListener('#start', 'click', e => {
        e.currentTarget.setAttribute('disabled', 'disabled');

        this.goTo(nextAction);
    });

    this.addListener('[name="user-lang"]', 'change', () => {
        this.goTo(this.action);
    });

    this.addListener('[name="theme"]', 'change', () => {
        this.goTo(this.action);
    });
}

InstallScript.prototype.step1 = function() {
    const backAction = 'main';
    const nextAction = 'step2';

    this.addListener('#back', 'click', e => {
        e.currentTarget.setAttribute('disabled', 'disabled');
        this.goTo(backAction);
    });

    this.addListener('#next', 'click', e => {
        e.currentTarget.setAttribute('disabled', 'disabled');

        const licenseAgree = document.getElementById('license-agree');

        if (licenseAgree && !licenseAgree.checked) {
            e.currentTarget.removeAttribute('disabled');

            this.showMsg({msg: this.getLang('You must agree to the license agreement', 'messages'), error: true});
        } else {
            this.goTo(nextAction);
        }
    });
}

InstallScript.prototype.step2 = function() {
    const backAction = 'step1';
    const nextAction = 'setupConfirmation';

    this.addListener('#back', 'click', e => {
        e.currentTarget.setAttribute('disabled', 'disabled');

        this.goTo(backAction);
    });

    this.addListener('#test-connection, #next', 'click', e => {
        e.currentTarget.setAttribute('disabled', 'disabled');

        this.setConnSettings();

        if (!this.validate()) {
            e.currentTarget.removeAttribute('disabled');

            return;
        }

        this.showLoading();

        const btn = e.currentTarget;

        this.checkSettings({
            success: data => {
                if (data.success) {
                    if (btn.id === 'next') {
                        this.goTo(nextAction);
                    } else {
                        this.showMsg({msg: this.getLang('All Settings correct', 'messages')});
                    }
                } else {
                    document.getElementById('next').removeAttribute('disabled');
                }

                document.getElementById('test-connection').removeAttribute('disabled');

                this.hideLoading();
            },
            error: () => {
                document.getElementById('next').removeAttribute('disabled');
                document.getElementById('test-connection').removeAttribute('disabled');

                this.hideLoading();
            },
        });
    });
}

InstallScript.prototype.setupConfirmation = function() {
    const backAction = 'step2';

    this.addListener('#back', 'click', e => {
        e.currentTarget.setAttribute('disabled', 'disabled');

        this.goTo(backAction);
    })

    this.addListener('#next', 'click', e => {
        e.currentTarget.setAttribute('disabled', 'disabled');

        this.showLoading();
        this.actionsChecking();
    })
}

InstallScript.prototype.step3 = function() {
    const backAction = '';
    const nextAction = 'step4';

    this.addListener('input[name="user-name"]', 'blur', e => {
        const input = e.currentTarget;

        input.value = input.value.replace(/[^a-z0-9_\s]/gi, '').replace(/\s/g, '_').toLowerCase();
    });

    this.addListener('#back', 'click', e => {
        e.currentTarget.setAttribute('disabled', 'disabled');

        this.goTo(backAction);
    });

    this.addListener('#next', 'click', e => {
        e.currentTarget.setAttribute('disabled', 'disabled');

        this.setUserSettings();

        if (!this.validate()) {
            e.currentTarget.removeAttribute('disabled');

            return;
        }

        this.checkPassword({
            success: async () => {
                const data = this.userSettings;

                data['user-name'] = this.userSettings.name;
                data['user-pass'] = this.userSettings.pass;

                data.action = 'createUser';

                const ajaxData = await this.post(data);

                if (typeof(ajaxData) !== 'undefined' && ajaxData.success) {
                    this.goTo(nextAction);
                } else {
                    document.getElementById('next').removeAttribute('disabled');
                    this.showMsg({msg: this.getLang(ajaxData.errorMsg, 'messages'), error: true});
                }
            },
            error: msg => {
                document.getElementById('next').removeAttribute('disabled');

                this.showMsg({msg: this.getLang(msg, 'messages'), error: true});
            },
        });
    })
}

InstallScript.prototype.step4 = function() {
    const backAction = 'step3';
    const nextAction = 'finish';

    this.addListener('#back', 'click', e => {
        e.currentTarget.setAttribute('disabled', 'disabled');
        this.goTo(backAction);
    })

    this.addListener('#next', 'click', async e => {
        e.currentTarget.setAttribute('disabled', 'disabled');

        this.setSystemSettings();

        if (!this.validate()) {
            e.currentTarget.removeAttribute('disabled');

            return;
        }

        const data = this.systemSettings;

        data.action = 'savePreferences';

        const ajaxData = await this.post(data);

        if (typeof(ajaxData) !== 'undefined' && ajaxData.success) {
            this.goTo(nextAction);
        }
    })
}

InstallScript.prototype.errors = function() {
    this.reChecking = true;

    this.addListener('#re-check', 'click', e => {
        e.currentTarget.setAttribute('disabled', 'disabled');

        this.showLoading();
        this.actionsChecking();
    })
}

InstallScript.prototype.finish = function() {
    this.addListener('#start', 'click', () => {
        this.goToEspo();
    })
}

InstallScript.prototype.setConnSettings = function() {
    this.connectionSettings.dbPlatform = this.getFieldValue('db-platform');
    this.connectionSettings.dbName = this.getFieldValue('db-name');
    this.connectionSettings.hostName = this.getFieldValue('host-name');
    this.connectionSettings.dbUserName = this.getFieldValue('db-user-name');
    this.connectionSettings.dbUserPass = this.getFieldValue('db-user-password');
    this.connectionSettings.dbDriver = this.getFieldValue('db-driver');
}

InstallScript.prototype.setUserSettings = function() {
    this.userSettings.name = this.getFieldValue('user-name');
    this.userSettings.pass = this.getFieldValue('user-pass');
    this.userSettings.confPass = this.getFieldValue('user-confirm-pass');
}

InstallScript.prototype.setSystemSettings = function() {
    this.systemSettings.dateFormat = this.getFieldValue('dateFormat');
    this.systemSettings.timeFormat = this.getFieldValue('timeFormat');
    this.systemSettings.timeZone = this.getFieldValue('timeZone');
    this.systemSettings.weekStart = this.getFieldValue('weekStart');
    this.systemSettings.defaultCurrency = this.getFieldValue('defaultCurrency');
    this.systemSettings.thousandSeparator = this.getFieldValue('thousandSeparator');
    this.systemSettings.decimalMark = this.getFieldValue('decimalMark');
    this.systemSettings.language = this.getFieldValue('language');
}

InstallScript.prototype.checkSettings = async function(opt) {
    this.hideMsg();

    const requestData = this.connectionSettings;
    requestData.action = 'settingsTest';

    let data;

    try {
        data = await this.post(requestData);
    } catch {
        const msg = this.getLang('Ajax failed', 'messages');

        this.showMsg({msg: msg, error: true});

        opt.error();

        return;
    }

    if (typeof(data.success) !== 'undefined' && data.success) {
        data.success = true;
    } else {
        let msg = '';
        const rowDelim = '<br>';

        if (typeof(data.errors)) {
            const errors = data.errors;

            Object.keys(errors).forEach(errorName => {
                const errorData = errors[errorName];

                switch(errorName) {
                    case 'phpRequires':
                        const len = errorData.length;

                        for (let index = 0; index < len; index++) {
                            let temp = this.getLang('The PHP extension was not found...', 'messages');

                            temp = temp.replace('{extName}', errorData[index]);

                            msg += temp + rowDelim;
                        }

                        break;

                    case 'modRewrite':
                        msg += errorData + rowDelim;

                        break;

                    case 'dbConnect':
                        let temp;

                        if (typeof(errorData.errorCode) !== 'undefined') {
                            temp = this.getLang(errorData.errorCode, 'messages');

                            if (temp === errorData.errorCode && typeof(errorData.errorMsg) !== 'undefined') {
                                temp = errorData.errorMsg;
                            }
                        } else if (typeof(errorData.errorMsg) !== 'undefined') {
                            temp = errorData.errorMsg;
                        }

                        msg += temp + rowDelim;

                        break;

                    default:
                        msg += this.getLang(errorName, 'messages').replace('{minVersion}', errorData) + rowDelim;
                }
            });
        }

        if (msg === '') {
            msg = this.getLang('Some errors occurred!', 'messages');
        }

        this.showMsg({msg: msg, error: true});
    }

    opt.success(data);
}

InstallScript.prototype.validate = function() {
    this.hideMsg();

    let valid = true;
    let elem = null;
    let fieldRequired = [];

    switch (this.action) {
        case 'step2':
            fieldRequired = ['db-name', 'host-name', 'db-user-name', 'db-driver'];
            break;

        case 'step3':
            fieldRequired = ['user-name', 'user-pass', 'user-confirm-pass'];
            break;

        case 'step4':
            fieldRequired = ['decimalMark'];
            break;
    }

    const len = fieldRequired.length;

    for (let index = 0; index < len; index++) {
        elem = document.querySelector('[name="' + fieldRequired[index] + '"]');

        if (elem && elem.getClientRects().length > 0) {
            if (elem.value === '') {
                this.getFieldCell(fieldRequired[index]).classList.add('has-error');
                valid = false;
            } else {
                this.getFieldCell(fieldRequired[index]).classList.remove('has-error');
            }
        }
    }

    // decimal and group sep
    this.getFieldCell('thousandSeparator')?.classList.remove('has-error');

    if (
        typeof(this.systemSettings.thousandSeparator) !== 'undefined' &&
        typeof(this.systemSettings.decimalMark) !== 'undefined' &&
        this.systemSettings.thousandSeparator === this.systemSettings.decimalMark &&
        valid
    ) {

        this.getFieldCell('thousandSeparator')?.classList.add('has-error');
        this.getFieldCell('decimalMark')?.classList.add('has-error');

        const msg = this.getLang('Thousand Separator and Decimal Mark equal', 'messages');
        this.showMsg({msg: msg, error: true});
        valid = false;
    }

    return valid;
}

InstallScript.prototype.setForm = function(opt) {
    const formId = opt.formId || 'nav';
    const action = opt.action || 'main';

    const actionField = document.createElement('input');

    actionField.name = 'action';
    actionField.value = action;
    actionField.type = 'hidden';

    const form = document.getElementById(formId);

    form.append(actionField);
    form.setAttribute('method', 'POST');
}

InstallScript.prototype.goTo = function(action) {
    this.setForm({action: action});

    document.getElementById('nav').submit();
}

InstallScript.prototype.getLang = function(key, type) {
    return (
        typeof(this.langs) !== 'undefined' &&
        typeof(this.langs[type]) !== 'undefined' &&
        typeof(this.langs[type][key]) !== 'undefined'
    ) ? this.langs[type][key] : key;
}

InstallScript.prototype.showMsg = function(opt) {
    this.hideMsg();

    let message = opt.msg || '';
    const error = opt.error || false;

    const msgBox = document.getElementById('msg-box');

    if (!msgBox) {
        return;
    }

    if (message) {
        message = this.sanitizeHtml(message);

        msgBox.innerHTML = message;
        msgBox.classList.remove('hide', 'alert-success', 'alert-danger');
    }

    if (error) {
        msgBox.classList.add('alert-danger');
    } else {
        msgBox.classList.add('alert-success');
    }
}

InstallScript.prototype.initSanitizeHtml = function() {
    DOMPurify.addHook('afterSanitizeAttributes', function(node) {
        if ('target' in node) {
            node.setAttribute('target','_blank');
        }
    });
}

InstallScript.prototype.sanitizeHtml = function(html) {
    return DOMPurify.sanitize(html);
}

InstallScript.prototype.hideMsg = function() {
    const msgBox = document.getElementById('msg-box');

    if (!msgBox) {
        return;
    }

    msgBox.innerHTML = '';
    msgBox.classList.add('hide');
}

InstallScript.prototype.showLoading = function() {
    Espo.Ui.notifyWait();
}

InstallScript.prototype.hideLoading = function() {
    Espo.Ui.notify(false);
}

InstallScript.prototype.checkPassword = function(opt) {
    const successHand = opt.success || (() => {});
    const errorHand = opt.error || (() => {});

    if (this.userSettings.pass !== this.userSettings.confPass) {
        errorHand('Passwords do not match');

        return;
    }

    successHand();
}

InstallScript.prototype.actionsChecking = async function() {
    this.checkIndex = 0;

    await this.checkAction({
        'success': true,
    });
}

InstallScript.prototype.checkAction = async function(dataMain) {
    const data = {};

    if (this.checkIndex === this.checkActions.length) {
        this.callbackChecking(dataMain);

        return;
    }

    const currIndex = this.checkIndex;
    const checkAction = this.checkActions[currIndex].action;

    this.checkIndex++;

    if (checkAction === 'checkModRewrite') {
        await this.checkModRewrite();

        return;
    }

    if (checkAction === 'saveSettings') {
        data['user-name'] = this.userSettings.name;
        data['user-pass'] = this.userSettings.pass;
    }

    data.action = checkAction;

    let ajaxData;

    try {
        ajaxData = await this.post(data);
    } catch {
        if (
            typeof(this.checkActions[currIndex]) !== 'undefined' &&
            typeof(this.checkActions[currIndex].break) !== 'undefined' &&
            this.checkActions[currIndex].break
        ) {
            // break next checking
            this.callbackChecking({
                'success': false,
                'errorMsg': [this.getLang('Ajax failed', 'messages')],
            });
        } else {
            await this.checkAction({});
        }

        return;
    }

    if (typeof(ajaxData) !== 'undefined' && ajaxData.success) {
        await this.checkAction(ajaxData);
    } else if (
        typeof (this.checkActions[currIndex]) !== 'undefined' &&
        typeof (this.checkActions[currIndex].break) !== 'undefined' &&
        this.checkActions[currIndex].break
    ) {
        // break next checking
        this.callbackChecking(ajaxData);
    }
}

InstallScript.prototype.checkModRewrite = async function() {
    const urlAjax = '..' + this.modRewriteUrl;

    let status;

    try {
        status = (await fetch(urlAjax)).status || 404;
    } catch {
        status = 404;
    }

    let data = {'success': 0};

    if (status === 200 || status === 401) {
        data = {'success': 1};
    }

    await this.callbackModRewrite(data);
}

InstallScript.prototype.callbackModRewrite = async function(data) {
    const ajaxData = {
        'success': true,
    }

    if (typeof(data.success) !== 'undefined' && data.success) {
        await this.checkAction(ajaxData);
        return;
    }

    ajaxData.success = false;
    ajaxData.errorMsg = this.getModRewriteErrorMessage();

    const realCheckIndex = this.checkIndex - 1;

    if (
        typeof(this.checkActions[realCheckIndex]) !== 'undefined' &&
        typeof(this.checkActions[realCheckIndex].break) !== 'undefined'
    ) {
        if (this.checkActions[realCheckIndex].break) {
            // break next checking
            this.callbackChecking(ajaxData);
        } else {
            await this.checkAction(ajaxData);
        }
    }
}

InstallScript.prototype.callbackChecking = function(data) {
    this.hideLoading();

    if (typeof(data) !== 'undefined' && data.success) {
        this.goTo('step3');
    } else {
        let errorMsg = (typeof (data.errorMsg)) ? data.errorMsg : '';

        errorMsg += (typeof(data.errorFixInstruction) !== 'undefined')? data.errorFixInstruction : '';

        if (this.reChecking) {
            this.showMsg({msg: errorMsg, error: true});

            document.getElementById('re-check').removeAttribute('disabled');
        } else {
            this.setForm({action: 'errors'});

            document.getElementById('nav').submit();
        }
    }
}

InstallScript.prototype.getEspoPath = function(onlyPath) {
    onlyPath = typeof onlyPath !== 'undefined' ? onlyPath : false;

    let location = window.location.href;

    if (onlyPath) {
        location = window.location.pathname;
    }

    location = location.replace(/install\/?/, '');

    return location;
}

InstallScript.prototype.getModRewriteErrorMessage = function() {
    let message = '';

    if (typeof(this.langs) !== 'undefined') {
        message = (typeof(this.langs['options']['modRewriteTitle'][this.serverType]) !== 'undefined') ?
            this.langs['options']['modRewriteTitle'][this.serverType] :
            this.langs['options']['modRewriteTitle']['default'];

        message += (
            typeof(this.langs['options']['modRewriteInstruction'][this.serverType]) !== 'undefined' &&
            typeof(this.langs['options']['modRewriteInstruction'][this.serverType][this.OS]) !== 'undefined'
        ) ? this.langs['options']['modRewriteInstruction'][this.serverType][this.OS] : '';

        message = message
            .replace("{ESPO_PATH}", this.getEspoPath(true))
            .replace("{API_PATH}", this.apiPath).replace("{API_PATH}", this.apiPath);
    }

    return message;
}

InstallScript.prototype.goToEspo = function() {
    const location = this.getEspoPath();

    window.location.replace(location);
}

/**
 * Add an event listener to all elements matching a selector. Missing elements are skipped.
 *
 * @param {string} selector
 * @param {string} type
 * @param {function(Event): void} handler
 */
InstallScript.prototype.addListener = function (selector, type, handler) {
    document.querySelectorAll(selector).forEach(element => element.addEventListener(type, handler));
}

/**
 * @param {string} name
 * @return {string|undefined}
 */
InstallScript.prototype.getFieldValue = function (name) {
    return document.querySelector(`[name="${name}"]`)?.value;
}

/**
 * @param {string} name
 * @return {HTMLElement|null}
 */
InstallScript.prototype.getFieldCell = function (name) {
    return document.querySelector(`[name="${name}"]`)?.parentElement?.parentElement ?? null;
}

/**
 * POST form data to the installer and parse a JSON response.
 *
 * @param {Object.<string, *>} data
 * @return {Promise<Object>}
 */
InstallScript.prototype.post = async function (data) {
    const body = new URLSearchParams();

    Object.keys(data).forEach(key => body.append(key, data[key] ?? ''));

    const response = await fetch('index.php', {method: 'POST', body: body});

    if (!response.ok) {
        throw new Error(`HTTP ${response.status}`);
    }

    return response.json();
}
