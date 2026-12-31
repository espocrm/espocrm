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

import LayoutBaseView from 'views/admin/layouts/base';
import View from 'view';
import {hbs} from 'util/template';

/**
 * @abstract
 */
class LayoutGridView extends LayoutBaseView {

    // language=Handlebars
    template = hbs`
        <div class="button-container">
            <div class="btn-group">
            {{#each buttonList}}
                {{button name label=label scope='Admin' style=style className='btn-xs-wide'}}
            {{/each}}
            </div>
        </div>

        <div id="layout" class="row">
            <div class="col-md-8">
                <div class="well enabled-well" tabindex="-1">
                    <header>{{translate 'Layout' scope='LayoutManager'}}</header>
                    <ul class="panels">
                        {{#each panelDataList}}
                            <li data-number="{{number}}" class="panel-layout" data-tab-break="{{tabBreak}}">
                                {{{var viewKey ../this}}}
                            </li>
                        {{/each}}
                    </ul>

                    <div><a role="button" tabindex="0" data-action="addPanel">{{translate 'Add Panel' scope='Admin'}}</a></div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="well">
                    <header>{{translate 'Available Fields' scope='Admin'}}</header>
                    <ul class="disabled cells clearfix">
                        {{#each disabledFields}}
                        <li class="cell" data-name="{{./this}}" title="{{translate this scope=../scope category='fields'}}">
                            <div class="left" style="width: calc(100% - 14px);">
                                {{translate this scope=../scope category='fields'}}
                            </div>
                            <div class="right" style="width: 14px;">
                                <a
                                    role="button"
                                    tabindex="0"
                                    data-action="removeField"
                                    class="remove-field"
                                ><i class="fas fa-times"></i></a>
                            </div>
                        </li>
                        {{/each}}
                    </ul>
                </div>
            </div>
        </div>

        <div id="layout-row-tpl" style="display: none;">
            <li data-cell-count="{{columnCount}}">
                <div class="row-actions clear-fix">
                    <a role="button" tabindex="0" data-action="removeRow" class="remove-row"><i class="fas fa-times"></i></a>
                    <a role="button" tabindex="0" data-action="plusCell" class="add-cell"><i class="fas fa-plus"></i></a>
                </div>
                <ul class="cells" data-cell-count="{{columnCount}}">
                    <li class="empty cell">
                        <div class="right" style="width: 14px;">
                            <a
                                role="button"
                                tabindex="0"
                                data-action="minusCell"
                                class="remove-field"
                            ><i class="fas fa-minus"></i></a>
                        </div>
                    </li>
                </ul>
            </li>
        </div>

        <div id="empty-cell-tpl" style="display: none;">
            <li class="empty cell disabled">
                <div class="right" style="width: 14px;">
                    <a
                        role="button"
                        tabindex="0"
                        data-action="minusCell"
                        class="remove-field"
                    ><i class="fas fa-minus"></i></a>
                </div>
            </li>
        </div>
    `

    dataAttributeList = null
    panels = null
    columnCount = 2
    panelDataAttributeList = ['panelName', 'style']
    panelDataAttributesDefs = {}
    panelDynamicLogicDefs = null

    data() {
        return {
            scope: this.scope,
            type: this.type,
            buttonList: this.buttonList,
            enabledFields: this.enabledFields,
            disabledFields: this.disabledFields,
            panels: this.panels,
            columnCount: this.columnCount,
            panelDataList: this.getPanelDataList(),
        };
    }

    additionalEvents = {
        /** @this LayoutGridView */
        'click #layout a[data-action="addPanel"]': async function () {
            await this.addPanel();
            this.setIsChanged();
            this.makeDraggable();
        },
        /** @this LayoutGridView */
        'click #layout a[data-action="removePanel"]': function (e) {
            $(e.target).closest('ul.panels > li').find('ul.cells > li').each((i, li) => {
                if ($(li).attr('data-name')) {
                    $(li).appendTo($('#layout ul.disabled'));
                }
            });

            $(e.target).closest('ul.panels > li').remove();

            const number = $(e.currentTarget).data('number');
            this.clearView('panels-' + number);

            let index = -1;

            this.panels.forEach((item, i) => {
                if (item.number === number) {
                    index = i;
                }
            });

            if (~index) {
                this.panels.splice(index, 1);
            }

            this.normalizeDisabledItemList();

            this.setIsChanged();
        },
        /** @this LayoutGridView */
        'click #layout a[data-action="addRow"]': function (e) {
            const row = this.element.querySelector('#layout-row-tpl > li').cloneNode(true);
            const cells = row.querySelector('ul.cells');
            const cell = cells.querySelector('li');

            for (let i = 1; i < this.columnCount; i++) {
                cells.append(cell.cloneNode(true));
            }

            e.target.closest('ul.panels > li').querySelector('ul.rows').append(row);

            this.setIsChanged();
            this.makeDraggable();
        },
        /** @this LayoutGridView */
        'click #layout a[data-action="removeRow"]': function (e) {
            $(e.target).closest('ul.rows > li').find('ul.cells > li').each((i, li) => {
                if ($(li).attr('data-name')) {
                    $(li).appendTo($('#layout ul.disabled'));
                }
            });

            $(e.target).closest('ul.rows > li').remove();

            this.normalizeDisabledItemList();

            this.setIsChanged();
        },
        /** @this LayoutGridView */
        'click #layout a[data-action="removeField"]': function (e) {
            const $li = $(e.target).closest('li');
            const index = $li.index();
            const $ul = $li.parent();

            $li.appendTo($('ul.disabled'));

            const $empty = $($('#empty-cell-tpl').html());

            if (parseInt($ul.attr('data-cell-count')) === 1) {
                for (let i = 0; i < this.columnCount; i++) {
                    $ul.append($empty.clone());
                }
            } else {
                if (index === 0) {
                    $ul.prepend($empty);
                } else {
                    $empty.insertAfter($ul.children(':nth-child(' + index + ')'));
                }
            }

            const cellCount = $ul.children().length;
            $ul.attr('data-cell-count', cellCount.toString());
            $ul.closest('li').attr('data-cell-count', cellCount.toString());

            this.setIsChanged();

            this.makeDraggable();
        },
        /** @this LayoutGridView */
        'click #layout a[data-action="minusCell"]': function (e) {
            if (this.columnCount < 2) {
                return;
            }

            const $li = $(e.currentTarget).closest('li');
            const $ul = $li.parent();

            $li.remove();

            const cellCount = $ul.children().length || 2;

            this.setIsChanged();

            this.makeDraggable();

            $ul.attr('data-cell-count', cellCount.toString());
            $ul.closest('li').attr('data-cell-count', cellCount.toString());
        },
        /** @this LayoutGridView */
        'click #layout a[data-action="plusCell"]': function (e) {
            const $li = $(e.currentTarget).closest('li');
            const $ul = $li.find('ul');

            const $empty = $($('#empty-cell-tpl').html());

            $ul.append($empty);

            const cellCount = $ul.children().length;

            $ul.attr('data-cell-count', cellCount.toString());
            $ul.closest('li').attr('data-cell-count', cellCount.toString());

            this.setIsChanged();

            this.makeDraggable();
        },
        /** @this LayoutGridView */
        'click #layout a[data-action="edit-panel-label"]': function (e) {
            const $header = $(e.target).closest('header');
            const $label = $header.children('label');
            const panelName = $label.text();

            const $panel = $header.closest('li');

            const id = $panel.data('number').toString();

            const attributes = {
                panelName: panelName,
            };

            this.panelDataAttributeList.forEach((item) => {
                if (item === 'panelName') {
                    return;
                }

                attributes[item] = this.panelsData[id][item];
            });

            const attributeList = this.panelDataAttributeList;
            const attributeDefs = this.panelDataAttributesDefs;

            this.createView('dialog', 'views/admin/layouts/modals/panel-attributes', {
                attributeList: attributeList,
                attributeDefs: attributeDefs,
                attributes: attributes,
                dynamicLogicDefs: this.panelDynamicLogicDefs,
            }, view => {
                view.render();

                this.listenTo(view, 'after:save', attributes => {
                    $label.text(attributes.panelName);
                    $label.attr('data-is-custom', 'true');

                    this.panelDataAttributeList.forEach(item => {
                        if (item === 'panelName') {
                            return;
                        }

                        this.panelsData[id][item] = attributes[item];
                    });

                    $panel.attr('data-tab-break', attributes.tabBreak ? 'true' : false);

                    view.close();

                    this.$el.find('.well').focus();

                    this.setIsChanged();
                });
            });
        }
    }

    normalizeDisabledItemList() {
        //$('#layout ul.cells.disabled > li').each((i, el) => {});
    }

    setup() {
        super.setup();

        this.events = {
            ...this.additionalEvents,
            ...this.events,
        };

        this.panelsData = {};

        Espo.loader.require('res!client/css/misc/layout-manager-grid.css', styleCss => {
            this.$style = $('<style>').html(styleCss).appendTo($('body'));
        });
    }

    onRemove() {
        if (this.$style) this.$style.remove();
    }

    /**
     * @private
     */
    async addPanel() {
        this.lastPanelNumber ++;

        const number = this.lastPanelNumber;

        const data = {
            customLabel: null,
            rows: [[]],
            number: number,
        };

        this.panels.push(data);

        const attributes = {};

        for (const attribute in this.panelDataAttributesDefs) {
            const item = this.panelDataAttributesDefs[attribute];

            if ('default' in item) {
                attributes[attribute] = item.default;
            }
        }

        this.panelsData[number.toString()] = attributes;

        const $li = $('<li class="panel-layout"></li>');

        $li.attr('data-number', number);

        this.$el.find('ul.panels').append($li);

        return new Promise(resolve => {
            this.createPanelView(data, true, view => {
                view.render();

                resolve();
            });
        });
    }

    getPanelDataList() {
        const panelDataList = [];

        this.panels.forEach(item => {
            const o = {};

            o.viewKey = 'panel-' + item.number;
            o.number = item.number;

            o.tabBreak = !!item.tabBreak;

            panelDataList.push(o);
        });

        return panelDataList;
    }

    prepareLayout() {
        return new Promise(resolve => {
            let countLoaded = 0;

            this.setupPanels(() => {
                countLoaded ++;

                if (countLoaded === this.panels.length) {
                    resolve();
                }
            });
        });
    }

    setupPanels(callback) {
        this.lastPanelNumber = -1;

        this.panels = Espo.Utils.cloneDeep(this.panels);

        this.panels.forEach((panel, i) => {
            panel.number = i;
            this.lastPanelNumber ++;
            this.createPanelView(panel, false, callback);
            this.panelsData[i.toString()] = panel;
        });
    }

    /**
     *
     * @param {Record<string, any>} data
     * @param {boolean} empty
     * @param {(View) => void} [callback]
     */
    async createPanelView(data, empty, callback) {
        data.label = data.label || '';

        data.isCustomLabel = false;

        if (data.customLabel) {
            data.labelTranslated = data.customLabel;
            data.isCustomLabel = true;
        } else {
            data.labelTranslated = this.translate(data.label, 'labels', this.scope);
        }

        data.style = data.style || null;

        data.rows.forEach(row => {
            const rest = this.columnCount - row.length;

            if (empty) {
                for (let i = 0; i < rest; i++) {
                    row.push(false);
                }
            }

            for (const i in row) {
                if (row[i] !== false) {
                    row[i].label = this.getLanguage().translate(row[i].name, 'fields', this.scope);

                    if ('customLabel' in row[i]) {
                        row[i].hasCustomLabel = true;
                    }
                }
            }
        });

        const view = new PanelView({
            data: data,
            panelDataAttributeList: this.panelDataAttributeList,
        });

        await this.assignView(`panel-${data.number}`, view, `li.panel-layout[data-number="${data.number}"]`);

        if (!callback) {
            return;
        }

        callback(view);
    }

    makeDraggable() {
        const self = this;

        const $panels = $('#layout ul.panels');
        const $rows = $('#layout ul.rows');

        $panels.sortable({
            distance: 4,
            update: () => {
                this.setIsChanged();
            },
            cursor: 'grabbing',
        });

        // noinspection JSUnresolvedReference
        $panels.disableSelection();

        $rows.sortable({
            distance: 4,
            connectWith: '.rows',
            update: () => {
                this.setIsChanged();
            },
            cursor: 'grabbing',
        });

        // noinspection JSUnresolvedReference
        $rows.disableSelection();

        const $li = $('#layout ul.cells > li');

        // noinspection JSValidateTypes
        $li.draggable({
            revert: 'invalid',
            revertDuration: 200,
            zIndex: 10,
            cursor: 'grabbing',
        })
            .css('cursor', '');

        $li.droppable().droppable('destroy');

        $('#layout ul.cells:not(.disabled) > li').droppable({
            accept: '.cell',
            zIndex: 10,
            hoverClass: 'ui-state-hover',
            drop: function (e, ui) {
                const index = ui.draggable.index();
                const parent = ui.draggable.parent();

                if (parent.get(0) === $(this).parent().get(0)) {
                    if ($(this).index() < ui.draggable.index()) {
                        $(this).before(ui.draggable);
                    } else {
                        $(this).after(ui.draggable);
                    }
                } else {
                    ui.draggable.insertAfter($(this));

                    if (index === 0) {
                        $(this).prependTo(parent);
                    } else {
                        $(this).insertAfter(parent.children(':nth-child(' + (index) + ')'));
                    }
                }

                ui.draggable.css({
                    top: 0,
                    left: 0,
                });

                if ($(this).parent().hasClass('disabled') && !$(this).data('name')) {
                    $(this).remove();
                }

                self.makeDraggable();

                self.setIsChanged();
            }
        });
    }

    afterRender() {
        this.makeDraggable();

        const wellElement = /** @type {HTMLElement} */this.$el.find('.enabled-well').get(0);

        wellElement.focus({preventScroll: true});
    }

    fetch() {
        const layout = [];

        $("#layout ul.panels > li").each((i, el) => {
            const $label = $(el).find('header label');

            const id = $(el).data('number').toString();

            const o = {
                rows: []
            };

            this.panelDataAttributeList.forEach((item) => {
                if (item === 'panelName') {
                    return;
                }

                o[item] = this.panelsData[id][item];
            });

            o.style = o.style || 'default';

            const name = $(el).find('header').attr('data-name');

            if (name) {
                o.name = name;
            }

            if ($label.attr('data-is-custom')) {
                o.customLabel = $label.text();
            } else {
                o.label = $label.attr('data-label');
            }

            $(el).find('ul.rows > li').each((i, li) => {
                const row = [];

                $(li).find('ul.cells > li').each((i, li) => {
                    let cell = false;

                    if (!$(li).hasClass('empty')) {
                        cell = {};

                        this.dataAttributeList.forEach(attr => {
                            const defs = this.dataAttributesDefs[attr] || {};

                            if (defs.notStorable) {
                                return;
                            }

                            if (attr === 'customLabel') {
                                if ($(li).get(0).hasAttribute('data-custom-label')) {
                                    cell[attr] = $(li).attr('data-custom-label');
                                }

                                return;
                            }

                            const value = $(li).data(Espo.Utils.toDom(attr)) || null;

                            if (value) {
                                cell[attr] = value;
                            }
                        });
                    }

                    row.push(cell);
                });

                o.rows.push(row);
            });

            layout.push(o);
        });

        return layout;
    }

    validate(layout) {
        let fieldCount = 0;

        layout.forEach(panel => {
            panel.rows.forEach(row => {
                row.forEach(cell => {
                    if (cell !== false && cell !== null) {
                        fieldCount++;
                    }
                });
            });
        });

        if (fieldCount === 0) {
            Espo.Ui.error(
                this.translate('cantBeEmpty', 'messages', 'LayoutManager')
            );

            return false;
        }

        return true;
    }
}

export default LayoutGridView;

class PanelView extends View {

    // language=Handlebars
    template = hbs`
        <header data-name="{{name}}">
            <a
                role="button"
                tabindex="0"
                data-action="edit-panel-label"
                class="edit-panel-label"
            ><i class="fas fa-pencil-alt fa-sm"></i></a>
            <label
                data-is-custom="{{#if isCustomLabel}}true{{/if}}"
                data-label="{{label}}"
                class="panel-label"
            >{{labelTranslated}}</label>&nbsp;
            <a
                role="button"
                tabindex="0"
                style="float: right;"
                data-action="removePanel"
                class="remove-panel"
                data-number="{{number}}"
            ><i class="fas fa-times"></i></a>
        </header>
        <ul class="rows">
        {{#each rows}}
            <li data-cell-count="{{./this.length}}">
                <div class="row-actions clear-fix">
                    <a
                        role="button"
                        tabindex="0"
                        data-action="removeRow"
                        class="remove-row"
                    ><i class="fas fa-times"></i></a>
                    <a
                        role="button"
                        tabindex="0"
                        data-action="plusCell"
                        class="add-cell"
                    ><i class="fas fa-plus"></i></a>
                </div>
                <ul class="cells" data-cell-count="{{./this.length}}">
                {{#each this}}
                    {{#if this}}
                    <li
                        class="cell"
                        data-name="{{name}}"
                        {{#if hasCustomLabel}}
                        data-custom-label="{{customLabel}}"
                        {{/if}}
                        data-no-label="{{noLabel}}"
                        title="{{label}}"
                    >
                        <div class="left" style="width: calc(100% - var(--14px));">{{label}}</div>
                        <div class="right" style="width: var(--14px);">
                            <a
                                role="button"
                                tabindex="0"
                                data-action="removeField"
                                class="remove-field"
                            ><i class="fas fa-times"></i></a>
                        </div>
                    </li>
                    {{else}}
                    <li class="empty cell">
                        <div class="right" style="width: var(--14px);">
                            <a
                                role="button"
                                tabindex="0"
                                data-action="minusCell"
                                class="remove-field"
                            ><i class="fas fa-minus"></i></a>
                        </div>
                    </li>
                    {{/if}}
                {{/each}}
                </ul>
            </li>
        {{/each}}
        </ul>
        <div>
            <a
                role="button"
                tabindex="0"
                data-action="addRow"
            ><i class="fas fa-plus"></i></a>
        </div>
    `

    data() {
        const o = Espo.Utils.clone(this.options.data);

        o.dataAttributeList = [];

        this.options.panelDataAttributeList.forEach(item => {
            if (item === 'panelName') {
                return;
            }

            o.dataAttributeList.push(item);
        });

        return o;
    }
}
