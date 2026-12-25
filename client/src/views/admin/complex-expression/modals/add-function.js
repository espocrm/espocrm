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

import ModalView from 'views/modal';
import {hbs} from 'util/template';

export default class ComplexExpressionAddFunctionModalView extends ModalView {

    // language=Handlebars
    template = hbs`
        <div class="complex-text margin-bottom-2x">{{{text}}}</div>

        <ul class="list-group no-side-margin array-add-list-group">
            {{#each functionDataList}}
                <li class="list-group-item clearfix">
                    <button class="btn btn-default pull-right btn-sm btn-icon" data-action="add" data-value="{{insertText}}">
                        <span class="fas fa-plus"></span>
                    </button>
                    {{insertText}}
                </li>
            {{/each}}
        </ul>
    `
    backdrop = true

    data() {
        let text = this.translate('formulaFunctions', 'messages', 'Admin')
            .replace('{documentationUrl}', this.documentationUrl);

        text = this.getHelper().transformMarkdownText(text, {linksInNewTab: true}).toString();

        return {
            functionDataList: this.functionDataList,
            text: text,
        };
    }

    setup() {
        this.addActionHandler('add', (e, target) => {
            this.trigger('add', target.dataset.value);
        });

        this.headerText = this.translate('Function');
        this.documentationUrl = 'https://docs.espocrm.com/user-guide/complex-expressions/';

        this.functionDataList = this.options.functionDataList ||
            this.getMetadata().get('app.complexExpression.functionList') || [];
    }
}
