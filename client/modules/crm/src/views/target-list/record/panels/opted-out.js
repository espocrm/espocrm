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

import RelationshipPanelView from 'views/record/panels/relationship';
import MultiCollection from 'multi-collection';
import {hbs} from 'util/template';

export default class TargetListOptedOutPanelView extends RelationshipPanelView {

    name = 'optedOut'

    // language=Handlebars
    template = hbs`
        <div class="list-container">
            {{{list}}}
        </div>
    `

    scopeList = ['Contact', 'Lead', 'User', 'Account']

    data() {
        return {
            currentTab: this.currentTab,
            scopeList: this.scopeList,
        };
    }

    getStorageKey() {
        return 'target-list-opted-out-' + this.model.entityType + '-' + this.name;
    }

    setup() {
        this.seeds = {};

        let linkList = this.getMetadata().get(['scopes', 'TargetList', 'targetLinkList']) || [];

        this.scopeList = [];

        linkList.forEach(link => {
            let entityType = this.getMetadata().get(['entityDefs', 'TargetList', 'links', link, 'entity']);

            if (entityType) {
                this.scopeList.push(entityType);
            }
        });

        this.listLayout = {};

        this.scopeList.forEach(scope => {
            this.listLayout[scope] = {
                rows: [
                    [
                        {
                            name: 'name',
                            link: true,
                        }
                    ]
                ]
            };
        });

        if (this.scopeList.length) {
            this.wait(true);

            let i = 0;

            this.scopeList.forEach(scope => {
                this.getModelFactory().create(scope, seed => {
                    this.seeds[scope] = seed;

                    i++;

                    if (i === this.scopeList.length) {
                        this.wait(false);
                    }
                });
            });
        }

        this.listenTo(this.model, 'opt-out', () => {
            this.actionRefresh();
        });

        this.listenTo(this.model, 'cancel-opt-out', () => {
            this.actionRefresh();
        });
    }

    afterRender() {
        const url = 'TargetList/' + this.model.id + '/' + this.name;

        this.collection = new MultiCollection();
        this.collection.seeds = this.seeds;
        this.collection.url = url;

        this.collection.maxSize = this.getConfig().get('recordsPerPageSmall') || 5;

        this.listenToOnce(this.collection, 'sync', () => {
            this.createView('list', 'views/record/list-expanded', {
                selector: '> .list-container',
                pagination: false,
                type: 'listRelationship',
                rowActionsView: 'crm:views/target-list/record/row-actions/opted-out',
                checkboxes: false,
                collection: this.collection,
                multiListLayout: this.listLayout,
            }, view => {
                view.render();
            });
        });

        this.collection.fetch();
    }

    actionRefresh() {
        this.collection.fetch();
    }

    actionCancelOptOut(data) {
        this.confirm(this.translate('confirmation', 'messages'), () => {
            Espo.Ajax.deleteRequest(`TargetList/${this.model.id}/optedOut/${data.type}/${data.id}`).then(() => {
                this.collection.fetch();
            });
        });
    }
}
