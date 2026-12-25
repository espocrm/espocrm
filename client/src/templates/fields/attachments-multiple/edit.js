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
    <div class="attachment-upload">
        <div class="clearfix attachment-control">
            {{#unless uploadFromFileSystemDisabled}}
            <div class="pull-left">
                <label
                    class="attach-file-label"
                    title="{{translate 'Attach File'}}"
                    tabindex="0"
                >
                    <span class="btn btn-default btn-icon"><span class="fas fa-paperclip"></span></span>
                    <input
                        type="file"
                        class="file pull-right"
                        multiple
                        {{#if acceptAttribute}}accept="{{acceptAttribute}}"{{/if}}
                        tabindex="-1"
                    >
                </label>
            </div>
            {{/unless}}

            {{#if sourceList.length}}
            <div class="pull-left dropdown">
                <button
                    class="btn btn-default btn-icon dropdown-toggle"
                    type="button"
                    data-toggle="dropdown"
                >
                    <span class="fas fa-file"></span>
                </button>
                <ul class="dropdown-menu" role="menu">
                {{#each sourceList}}
                    <li><a
                            role="button"
                            tabindex="0"
                            class="action"
                            data-action="insertFromSource"
                            data-name="{{./this}}"
                        >{{translate this category='insertFromSourceLabels' scope='Attachment'}}</a></li>
                {{/each}}
                </ul>
            </div>
            {{/if}}
        </div>
        <div class="attachments"></div>
    </div>
`;
