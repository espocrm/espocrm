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

import NoteStreamView from 'views/stream/note';
import EmailBodyFieldView from 'views/email/fields/body';
import AttachmentMultipleFieldView from 'views/fields/attachment-multiple';
import {hbs} from 'util/template';

class EmailReceivedNoteStreamView extends NoteStreamView {

    // language=Handlebars
    template = hbs`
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
    `

    /**
     * @protected
     * @type {boolean}
     */
    isRemovable = false

    /**
     * @protected
     * @type {boolean}
     */
    isSystemAvatar = true

    /**
     * @private
     * @type {boolean}
     */
    detailsIsShown = false

    /**
     * @private
     * @type {import('views/fields/base').default}
     */
    bodyFieldView

    /**
     * @private
     * @type {import('views/fields/attachment-multiple').default}
     */
    attachmentsFieldView

    /**
     * @private
     * @type {import('model').default}
     */
    formModel

    /**
     * @private
     * @type {string}
     */
    emailId

    /**
     * @private
     * @type {boolean}
     */
    emailNotLoaded = false

    data() {
        return {
            ...super.data(),
            emailId: this.emailId,
            emailName: this.emailName,
            hasPost: this.hasPost && (!this.detailsIsShown || !this.bodyFieldView),
            mutedPost: this.hasPost && this.detailsIsShown && !this.bodyFieldView && !this.emailNotLoaded,
            hasAttachments: this.hasAttachments,
            emailIconClassName: this.getMetadata().get(['clientDefs', 'Email', 'iconClass']) || '',
            isPinned: this.isThis && this.model.get('isPinned') && this.model.collection &&
                !this.model.collection.pinnedList,
            detailsIsShown: this.detailsIsShown,
            hasExpand: !this.options.isNotification,
        };
    }

    setup() {
        this.addActionHandler('expandDetails', () => this.toggleDetails());

        const data =
            /**
             * @type {{
             *      emailId: string,
             *      emailName: string,
             *      personEntityType?: string,
             *      personEntityId?: string,
             *      personEntityName?: string,
             *      isInitial?: boolean,
             * }} */
            this.model.get('data') || {};

        this.emailId = data.emailId;
        this.emailName = data.emailName;

        if (
            this.parentModel &&
            (
                this.model.attributes.parentType === this.parentModel.entityType &&
                this.model.attributes.parentId === this.parentModel.id
            )
        ) {
            if (this.model.attributes.post) {
                this.createField('post', null, null, 'views/stream/fields/post');
                this.hasPost = true;
            }

            if ((this.model.attributes.attachmentsIds || []).length) {
                this.createField(
                    'attachments',
                    'attachmentMultiple',
                    {},
                    'views/stream/fields/attachment-multiple',
                    {
                        previewSize: this.options.isNotification || this.options.isUserStream ?
                            'small' : 'medium',
                    }
                );

                this.hasAttachments = true;
            }
        }

        this.messageData['email'] =
            $('<a>')
                .attr('href', `#Email/view/${data.emailId}`)
                .text(data.emailName)
                .attr('data-scope', 'Email')
                .attr('data-id', data.emailId);

        this.setupEmailMessage(data);

        if (this.isThis) {
            this.messageName += 'This';
        }

        this.createMessage();
    }

    /**
     * @return {import('views/fields/text').default}
     */
    getPostView() {
        return this.getView('post');
    }

    /**
     * @protected
     * @param {Record} data
     */
    setupEmailMessage(data) {
        this.messageName = 'emailReceived';

        if (data.isInitial) {
            this.messageName += 'Initial';
        }

        if (data.personEntityId) {
            this.messageName += 'From';

            this.messageData['from'] =
                $('<a>')
                    .attr('href', `#${data.personEntityType}/view/${data.personEntityId}`)
                    .text(data.personEntityName)
                    .attr('data-scope', data.personEntityType)
                    .attr('data-id', data.personEntityId);
        }

        if (
            this.model.attributes.parentType === data.personEntityType &&
            this.model.attributes.parentId === data.personEntityId
        ) {
            this.isThis = true;
        }
    }

    /**
     * @private
     */
    async toggleDetails() {
        this.detailsIsShown = !this.detailsIsShown;

        if (!this.detailsIsShown && this.formModel) {
            this.formModel.abortLastFetch();

            Espo.Ui.notify();
        }

        const postView = this.getPostView();

        await this.reRender();

        if (!this.detailsIsShown || !this.emailId) {
            return;
        }

        if (postView) {
            postView.seeMoreText = false;
        }

        if (this.bodyFieldView) {
            this.bodyFieldView.toShowQuotePart = false;

            await this.bodyFieldView.reRender();

            return;
        }

        this.formModel = await this.getModelFactory().create('Email');

        this.formModel.id = this.emailId;

        Espo.Ui.notifyWait();

        try {
            await this.formModel.fetch();
        } catch (e) {
            this.emailNotLoaded = true;

            await this.reRender();

            return;
        }

        this.bodyFieldView = new EmailBodyFieldView({
            name: 'body',
            model: this.formModel,
            mode: 'detail',
            readOnly: true,
        });

        await this.assignView('bodyField', this.bodyFieldView, '[data-name="body"]');

        if (
            !this.hasAttachments &&
            this.formModel.attributes.attachmentsIds &&
            this.formModel.attributes.attachmentsIds.length
        ) {
            this.attachmentsFieldView = new AttachmentMultipleFieldView({
                name: 'attachments',
                model: this.formModel,
                mode: 'detail',
                readOnly: true,
            });

            await this.assignView('attachmentsField', this.attachmentsFieldView, '[data-name="attachments"]');
        }

        Espo.Ui.notify();

        const minHeight = postView && postView.element ? postView.element.offsetHeight : null;

        await this.reRender();

        if (minHeight) {
            const bodyContainer = this.bodyFieldView.element;

            if (bodyContainer) {
                bodyContainer.style.minHeight = minHeight + 'px';

                setTimeout(() => bodyContainer.style.minHeight = '', 200);
            }
        }
    }
}

export default EmailReceivedNoteStreamView;
