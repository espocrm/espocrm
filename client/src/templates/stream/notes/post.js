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
    {{#unless noEdit}}
    <div class="pull-right right-container">
    {{{right}}}
    </div>
    {{/unless}}

    <div class="stream-head-container">
        <div class="avatar-container">
            {{{avatar}}}
            {{#if isInternal}}
            <div class="internal-badge">
                <span
                    class="fas fa-lock small"
                    title="{{translate 'internalPostTitle' category='messages'}}"
                ></span>
            </div>
            {{/if}}
        </div>

        <div class="stream-head-text-container">
            <span class="message">{{{message}}}</span>
        </div>
    </div>

    {{#if showPost}}
    <div class="stream-post-container">
        <span class="cell cell-post">{{{post}}}</span>
    </div>
    {{/if}}

    {{#if showAttachments}}
    <div class="stream-attachments-container">
        <span class="cell cell-attachments">{{{attachments}}}</span>
    </div>
    {{/if}}

    <div class="stream-date-container">
        {{#if isPinned}}
            <div class="pin-icon-container">
                <span class="fas fa-map-pin fa-sm" title="{{translate 'Pinned' scope='Note'}}"></span>
            </div>
        {{/if}}
        <a class="text-muted small" href="#Note/view/{{model.id}}">{{{createdAt}}}</a>
        <div class="reactions-container">{{{reactions}}}</div>
    </div>
`;
