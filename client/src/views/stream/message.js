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

export default class MessageStreamView extends View {

    setup() {
        const template = this.options.messageTemplate;

        /**
         * @type {Object.<string, Element | string | JQuery>}
         */
        const data = Utils.clone(this.options.messageData || {});

        /** @type {Map<string, string>} */
        const htmlMap = new Map();
        /** @type {Set<string>} */
        const fieldSet = new Set();

        for (let key in data) {
            const value = data[key] ?? '';

            if (key.indexOf('html:') === 0) {
                key = key.substring(5);

                htmlMap.set(key, value);

                continue;
            }

            if (value instanceof jQuery) {
                htmlMap.set(key, value.get(0).outerHTML);

                continue;
            }

            if (value instanceof Element) {
                htmlMap.set(key, value.outerHTML);

                continue;
            }

            if (typeof value === 'string' && value.startsWith('field:')) {
                const field = value.substring(6);

                this.createField(key, field);

                fieldSet.add(key);

                continue;
            }

            const preparedValue = this.getHelper().escapeString(value);

            htmlMap.set(key, preparedValue);
        }

        /**
         * @param {Record<string, any>} context
         */
        this.templateContent = (context) => {
            return template.replace(/\{([^{}]+)}/g, (match, key) => {
                if (fieldSet.has(key)) {
                    const keyEscaped = this.getHelper().escapeString(key);
                    const html = context[key] ?? '';

                    return `<span data-key="${keyEscaped}">${html}</span>`;
                }

                return htmlMap.get(key) ?? match;
            });
        };
    }

    /**
     * @private
     * @param {string} key
     * @param {string} name
     * @param {string} type
     * @param {Object} params
     */
    createField(key, name, type, params) {
        type = type || this.model.getFieldType(name) || 'base';

        this.createView(key, this.getFieldManager().getViewName(type), {
            model: this.model,
            name: name,
            params: params ?? {},
            mode: 'detail',
            readOnly: true,
            selector: `[data-key="${key}"]`,
        });
    }
}
