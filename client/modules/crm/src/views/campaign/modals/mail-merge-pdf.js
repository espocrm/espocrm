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
import Select from 'ui/select';
import {hbs} from 'util/template';

export default class MailMergePdfModalView extends ModalView {

    // language=Handlebars
    template = hbs`
        <div class="row">
            <div class="cell col-md-6">
                <div class="field" data-name="link">
                    <select class="form-control" data-name="link">
                        {{#each linkList}}
                        <option value="{{./this}}">{{translate this category='links' scope='TargetList'}}</option>
                        {{/each}}
                    </select>
                </div>
            </div>
        </div>
    `

    data() {
        return {
            linkList: this.linkList,
        };
    }

    setup() {
        super.setup();

        this.headerText = this.translate('Generate Mail Merge PDF', 'labels', 'Campaign');

        const linkList = ['contacts', 'leads', 'accounts', 'users'];
        this.linkList = [];

        linkList.forEach(link => {
            if (!this.model.get(link + 'TemplateId')) {
                return;
            }

            let targetEntityType = this.getMetadata()
                .get(['entityDefs', 'TargetList', 'links', link, 'entity']);

            if (!this.getAcl().checkScope(targetEntityType)) {
                return;
            }

            this.linkList.push(link);
        });

        this.buttonList.push({
            name: 'proceed',
            label: 'Proceed',
            style: 'danger'
        });

        this.buttonList.push({
            name: 'cancel',
            label: 'Cancel'
        });
    }

    afterRender() {
        Select.init(this.$el.find('.field[data-name="link"] select'));
    }

    actionProceed() {
        let link = this.$el.find('.field[data-name="link"] select').val();

        this.trigger('proceed', link);
    }
}
