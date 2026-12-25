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
    <div class="form-group post-container{{#if postDisabled}} hidden{{/if}}">
        <div class="textarea-container">{{{postField}}}</div>
        <div class="buttons-panel margin hide floated-row clearfix">
            <div>
                <button class="btn btn-primary btn-xs-wide post">{{translate 'Post'}}</button>
                {{~#if allowInternalNotes~}}
                    <span
                        style="cursor: pointer;"
                        class="internal-mode-switcher{{#if isInternalNoteMode}} enabled{{/if}} action"
                        data-action="switchInternalMode"
                        title="{{translate 'internalPost' category='messages'}}"
                    >
                        <span class="fas fa-lock"></span>
                    </span>
                {{~/if~}}
            </div>
            <div class="attachments-container">
                {{{attachments}}}
            </div>
            <a role="button" tabindex="-1" class="text-muted pull-right stream-post-info">
                <span class="fas fa-info-circle"></span>
            </a>
            <a
                role="button"
                tabindex="0"
                class="text-muted pull-right stream-post-preview hidden action"
                title="{{translate 'Preview'}}"
                data-action="preview"
            >
                <span class="fas fa-eye"></span>
            </a>
        </div>
    </div>
    {{#if hasPinned}}
        <div class="list-container" data-role="pinned">{{{pinnedList}}}</div>
    {{/if}}
    <div class="list-container" data-role="stream">{{{list}}}</div>
`;
