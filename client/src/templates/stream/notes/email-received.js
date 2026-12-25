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
    <div class="pull-right right-container cell-buttons">
    {{{right}}}
    </div>
    {{/unless}}

    <div class="stream-head-container">
        <div class="avatar-container">
            {{{avatar}}}
        </div>
        <div class="stream-head-text-container">
            <span
                class="{{emailIconClassName}} text-muted action icon"
                style="cursor: pointer;"
                title="{{translate 'View'}}"
                data-action="quickView"
                data-id="{{emailId}}"
                data-scope="Email"
            ></span><span class="message">{{{message}}}</span>
            {{#if hasExpand}}
                <a
                    role="button"
                    tabindex="0"
                    data-action="expandDetails"
                ><span class="fas {{#if detailsIsShown}} fa-chevron-up {{else}} fa-chevron-down {{/if}} "></span></a>
            {{/if}}
        </div>
    </div>

    <div class="stream-subject-container">
        <span class="cell cell-name"><a
            href="#Email/view/{{emailId}}"
            data-id="{{emailId}}"
            data-scope="Email"
            class="text-record"
        >{{emailName}}</a></span>
    </div>

    {{#if detailsIsShown}}
        {{#if bodyField}}
            <div class="details stream-details-container">
                <div class="cell" data-name="body">{{{bodyField}}}</div>
                {{#if attachmentsField}}
                    <div
                        data-name="attachments"
                        class="cell margin-top"
                    >{{{attachmentsField}}}</div>
                {{/if}}
            </div>
        {{/if}}
    {{/if}}

    {{#if hasPost}}
    <div class="stream-post-container">
        <span class="cell cell-post {{#if mutedPost}} text-muted {{/if}}">{{{post}}}</span>
    </div>
    {{/if}}

    {{#if hasAttachments}}
    <div class="stream-attachments-container">
        <span class="cell cell-attachments">{{{attachments}}}</span>
    </div>
    {{/if}}

    <div class="stream-date-container">
        {{#if isPinned}}
            <div class="pin-icon-container">
                <span
                    class="fas fa-map-pin fa-sm"
                    title="{{translate 'Pinned' scope='Note'}}"
                ></span>
            </div>
        {{/if}}
        <a class="small" href="#Note/view/{{model.id}}">{{{createdAt}}}</a>
    </div>
`;
