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
import {hbs} from 'util/template';

class AboutView extends View {

    // language=Handlebars
    template = hbs`
        <div class="page-header">
            <h3>{{translate 'About'}}</h3>
        </div>

        <div class="row">
            <div class="col-md-8">
                <div class="panel panel-default">
                    <div class="panel-body">
                        <p>
                            <span class="text-bold text-soft">Version {{version}}</span>
                        </p>
                    </div>

                </div>
                <div class="panel panel-default">
                    <div class="panel-body">
                        <div class="complex-text">
                            {{text}}
                        </div>
                    </div>
                </div>

            </div>
        </div>
    `

    data() {
        return {
            version: this.version,
            text: this.getHelper().transformMarkdownText(this.text)
        };
    }

    setup() {
        this.wait(
            Espo.Ajax.getRequest('App/about')
                .then(data => {
                    this.text = data.text;
                    this.version = data.version;
                })
        );
    }
}

export default AboutView;
