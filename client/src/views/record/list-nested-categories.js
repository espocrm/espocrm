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

/** @module views/record/list-nested-categories */

import View from 'view';
import RecordModalHelper from 'helpers/record-modal';
import {hbs} from 'util/template';

class ListNestedCategoriesRecordView extends View {

    // language=Handlebars
    template = hbs`
        {{~#unless isLoading}}
        <div class="list-nested-categories">
            <div class="clearfix">
                <div class="btn-group pull-right">
                    <a
                        role="button"
                        tabindex="0"
                        class="dropdown-toggle btn btn-text"
                        data-toggle="dropdown"
                    >
                        <span class="fas fa-ellipsis-h"></span>
                    </a>

                    <ul class="dropdown-menu dropdown-menu-with-icons">
                        {{#if showCreate}}
                            <li>
                                <a
                                    href="{{createLink}}"
                                    class="action"
                                    data-action="createCategory"
                                >
                                    <span class="fas fa-folder-plus fa-sm"></span><span class="item-text">{{createCategoryLabel}}</span>
                                </a>
                            </li>
                        {{/if}}
                        {{#if showEditLink}}
                        <li>
                            <a
                                href="#{{scope}}"
                                class="action manage-categories-link"
                                data-action="manageCategories"
                            >
                                <span class="fas fa-folder-tree fa-sm"></span><span class="item-text">{{translate 'Manage Categories' scope=scope}}</span>
                            </a>
                        </li>
                        <li class="divider"></li>
                        {{/if}}

                        {{#if hasExpandedToggler}}
                            {{#if isExpanded}}
                                <li>
                                    <a
                                        role="button"
                                        tabindex="0"
                                        class="category-expanded-toggle-link action"
                                        data-action="collapse"
                                    ><span class="fas fa-level-up-alt fa-sm fa-flip-horizontal"></span><span class="item-text">{{translate 'Collapse'}}</span></a>
                                </li>
                            {{else}}
                                <li>
                                    <a
                                        role="button"
                                        tabindex="0"
                                        class="category-expanded-toggle-link action"
                                        data-action="expand"
                                    ><span class="fas fa-level-down-alt fa-sm"></span><span class="item-text">{{translate 'Expand'}}</span></a>
                                </li>
                            {{/if}}
                        {{/if}}
                        {{#unless isExpanded}}
                            <li>
                                <a
                                    role="button"
                                    tabindex="0"
                                    class="navigation-toggle-link action"
                                    data-action="toggleNavigationPanel"
                                >
                                    <span class="fas fa-check check-icon pull-right {{#unless hasNavigationPanel}} hidden {{/unless}}"></span>
                                    <div>
                                        <span class="fas"></span><span class="item-text">{{translate 'Navigation Panel'}}</span>
                                    </div>
                                </a>
                            </li>
                        {{/unless}}
                    </ul>
                </div>
                {{#if isExpandedResult}}
                    <div class="input-text-block pull-right" style="user-select: none;">
                        <span class="label label-default">{{translate 'Expanded'}}</span>
                    </div>
                {{/if}}
                {{#if currentId}}
                <div class="category-item category-item-move-up">
                    <a
                        href="{{upperLink}}"
                        class="action folder-icon btn-text"
                        data-action="openCategory"
                        data-id="{{categoryData.upperId}}"
                        data-name="{{categoryData.upperName}}"
                        title="{{translate 'Up'}}"
                    ><span class="fas fa-arrow-up text-soft transform-flip-x"></span></a>
                </div>
                {{/if}}
            </div>

            {{#if showFolders}}
                <div class="grid-auto-fill-xs">
                    {{#each list}}
                        <div class="category-cell">
                            <div class="category-item" data-id="{{id}}">
                                <a
                                    href="{{link}}"
                                    class="action text-default"
                                    data-action="openCategory"
                                    data-id="{{id}}"
                                    data-name="{{name}}"
                                    title="{{name}}"
                                ><span class="folder-icon far fa-folder text-soft"></span> <span class="category-item-name">{{name}}</span></a>
                            </div>
                        </div>
                    {{/each}}

                    {{#if showMoreIsActive}}
                        <div class="category-cell">
                            <div
                                class="category-item show-more"
                                data-owner-cid="{{viewObject.cid}}"
                            >
                                <span class="category-item-name">
                                    <a
                                        role="button"
                                        tabindex="0"
                                        class="action"
                                        data-action="showMore"
                                        data-owner-cid="{{viewObject.cid}}"
                                        title="{{translate 'Show more'}}"
                                    >...</a>
                            </span>
                            </div>
                        </div>
                    {{/if}}
                </div>
            {{/if}}

        </div>
        {{/unless~}}
    `

    isLoading = false

    events = {
        'click .action': function (e) {
            Espo.Utils.handleAction(this, e.originalEvent, e.currentTarget);
        },
    }

    /**
     * @type {import('collections/tree').default}
     */
    collection

    constructor(options) {
        super(options);

        this.collection = options.collection;
    }

    /**
     * @type {import('collection').default}
     */
    itemCollection

    /**
     * @type {boolean}
     */
    hasNavigationPanel

    /**
     * @type {boolean}
     */
    isExpanded

    /**
     * @protected
     * @type {string}
     */
    subjectEntityType

    /**
     * @protected
     * @type {string}
     */
    categoryEntityType

    /**
     * @private
     */
    showCreate

    data() {
        const data = {};

        if (!this.isLoading) {
            data.list = this.getDataList();
        }

        data.scope = this.collection.entityType;
        data.isExpanded = this.isExpanded;
        data.isLoading = this.isLoading;
        data.currentId = this.collection.currentCategoryId;
        data.currentName = this.collection.currentCategoryName;
        data.categoryData = this.collection.categoryData;
        data.showFolders = !this.isExpanded;
        data.hasExpandedToggler = this.options.hasExpandedToggler;
        data.showEditLink = this.options.showEditLink;
        data.showCreate = this.showCreate;
        data.hasNavigationPanel = this.hasNavigationPanel;

        data.createCategoryLabel =
            this.translate(`Create ${this.categoryEntityType}`, 'labels', this.categoryEntityType);

        const categoryData = this.collection.categoryData || {};

        if (this.showCreate) {
            data.createLink = `#${this.categoryEntityType}/create`;

            let createReturnUrl = `#${this.subjectEntityType}`;

            if (categoryData.id) {
                createReturnUrl += `/list/categoryId=${categoryData.id}`;
            }

            data.createLink +=  `?returnUrl=${encodeURIComponent(createReturnUrl)}`;

            if (categoryData.id) {
                data.createLink += `&parentId=${categoryData.id}&parentName=${categoryData.name}`;
            }
        }

        data.upperLink = categoryData.upperId ?
            '#' + this.subjectEntityType + '/list/categoryId=' + categoryData.upperId:
            '#' + this.subjectEntityType;

        if (this.options.primaryFilter) {
            const part = 'primaryFilter=' + this.getHelper().escapeString(this.options.primaryFilter);

            if (categoryData.upperId) {
                data.upperLink += '&' + part;
            } else {
                data.upperLink += '/list/' + part;
            }
        }

        data.isExpandedResult = data.isExpanded ||
            this.itemCollection.data.textFilter ||
            (
                this.itemCollection.where &&
                this.itemCollection.where.find(it => it.type === 'textFilter')
            );

        return data;
    }

    /**
     * @private
     * @return {{
     *     id: string,
     *     name: string,
     *     recordCount: number,
     *     isEmpty: boolean,
     *     link: string,
     * }[]}
     */
    getDataList() {
        const list = [];

        this.collection.forEach(model => {
            let url = `#${this.subjectEntityType}/list/categoryId=${model.id}`;

            if (this.options.primaryFilter) {
                url += '&primaryFilter=' + this.getHelper().escapeString(this.options.primaryFilter);
            }

            const o = {
                id: model.id,
                name: model.get('name'),
                recordCount: model.get('recordCount'),
                isEmpty: model.get('isEmpty'),
                link: url,
            };

            list.push(o);
        });

        return list;
    }

    setup() {
        this.isExpanded = this.options.isExpanded;
        this.subjectEntityType = this.options.subjectEntityType;
        this.hasNavigationPanel = this.options.hasNavigationPanel;
        this.itemCollection = this.options.itemCollection;

        this.categoryEntityType = this.collection.entityType;

        this.showCreate = this.getAcl().check(this.categoryEntityType, 'create');

        this.listenTo(this.collection, 'sync', () => this.reRender());
        this.listenTo(this.itemCollection, 'sync', () => this.reRender());

        this.addActionHandler('createCategory', event => this.handleCreateCategory(event));
    }

    // noinspection JSUnusedGlobalSymbols
    actionShowMore() {
        this.$el.find('.category-item.show-more').addClass('hidden');

        this.collection.fetch({
            remove: false,
            more: true,
        });
    }

    /**
     * @param {MouseEvent} event
     * @private
     */
    async handleCreateCategory(event) {
        event.preventDefault();

        const categoryData = this.collection.categoryData || {};

        const view = await new RecordModalHelper().showCreate(this, {
            entityType: this.categoryEntityType,
            attributes: {
                parentId: categoryData.id ?? null,
                parentName: categoryData.name ?? null,
            },
            rootUrl: this.getRouter().getCurrentUrl(),
            afterSave: () => {
                this.collection.fetch();
            },
        });

        await view.render();
    }
}

// noinspection JSUnusedGlobalSymbols
export default ListNestedCategoriesRecordView;
