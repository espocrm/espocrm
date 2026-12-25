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
import OptionsProvider from 'helpers/field/options-provider';
import PipelinesHelper from 'helpers/misc/pipelines';
import {hbs} from 'util/template';

class KanbanMoveOverModalView extends ModalView {

    // language=Handlebars
    template = hbs`
        <ul class="list-group no-side-margin">
        {{#each optionDataList}}
            <li class="list-group-item">
                <a
                    role="button"
                    tabindex="0"
                    data-action="move"
                    data-value="{{value}}"
                >{{label}}</a>
            </li>
        {{/each}}
        </ul>
    `

    /** @inheritDoc */
    backdrop = true

    data() {
        return {
            optionDataList: this.optionDataList,
        };
    }

    events = {
        /** @this KanbanMoveOverModalView */
        'click [data-action="move"]': function (e) {
            const value = $(e.currentTarget).data('value');

            this.moveTo(value);
        },
    }

    setup() {
        this.scope = this.model.entityType;

        const iconHtml = this.getHelper().getScopeColorIconHtml(this.scope);

        this.statusField = this.options.statusField;

        this.$header = $('<span>');

        this.$header.append(
            $('<span>').text(this.getLanguage().translate(this.scope, 'scopeNames'))
        );

        if (this.model.get('name')) {
            this.$header.append(' <span class="chevron-right"></span> ');
            this.$header.append(
                $('<span>').text(this.model.get('name'))
            )
        }

        this.$header.prepend(iconHtml);

        this.buttonList = [
            {
                name: 'cancel',
                label: 'Cancel',
            },
        ];
        this.setupGroupDataList();
    }

    /**
     * @private
     */
    setupGroupDataList() {
        if (this.options.pipelineId) {
            const pipeline = new PipelinesHelper().get(this.scope)
                .find(it => it.id === this.options.pipelineId);

            const stages = pipeline?.stages


            this.optionDataList = stages.map(it => {
                return {
                    value: it.id,
                    label: it.name,
                };
            });

            return;
        }

        const options = new OptionsProvider().get(this.scope, this.statusField)
            .filter(it => it.name);

        this.optionDataList = options.map(it => {
            return {
                value: it.name,
                label: it.label,
            };
        });
    }

    /**
     * @private
     * @param {string} status
     */
    moveTo(status) {
        const previousStatus = this.model.attributes[this.statusField];

        this.model
            .save({[this.statusField]: status}, {
                patch: true,
                isMoveTo: true,
            })
            .then(() => {
                Espo.Ui.success(this.translate('Done'));
            })
            .catch(() => {
                this.model.setMultiple({[this.statusField]: previousStatus}, {
                    isMoveTo: true,
                });
            });

        this.close();
    }
}

// noinspection JSUnusedGlobalSymbols
export default KanbanMoveOverModalView;
