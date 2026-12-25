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
    <div class="panel panel-default">
        <div class="panel-body panel-body-form">
            <div class="row">
                <div class="cell col-sm-12 form-group" data-name="post">
                    <div class="field" data-name="post">{{{postField}}}</div>
                </div>
            </div>
            <div class="row post-control">
                <div class="col-sm-7">
                    <div class="cell floated-row form-group clearfix">
                        <div>
                            <div
                                class="field"
                                style="display: inline-block;"
                                data-name="attachments"
                            >{{{attachmentsField}}}</div>
                        </div>
                    </div>
                </div>
                <div class="col-sm-5">
                   <div class="cell form-group" data-name="targetType">
                        <label class="control-label">{{translate 'to' category='otherFields' scope='Note'}}</label>
                        <div class="field" data-name="targetType">{{{targetTypeField}}}</div>
                    </div>
                    <div class="cell form-group" data-name="users">
                        <div class="field" data-name="users">{{{usersField}}}</div>
                    </div>
                    <div class="cell form-group" data-name="teams">
                        <div class="field" data-name="teams">{{{teamsField}}}</div>
                    </div>
                    <div class="cell form-group" data-name="portals">
                        <div class="field" data-name="portals">{{{portalsField}}}</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
`;
