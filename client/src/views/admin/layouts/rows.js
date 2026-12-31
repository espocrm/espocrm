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
import {hbs} from 'util/template';

/**
 * @abstract
 */
class LayoutRowsView extends LayoutBaseView {

    // language=Handlebars
    template = hbs`
        <div class="button-container">
            <div class="btn-group">
            {{#each buttonList}}
                {{button name label=label scope='Admin' style=style className='btn-xs-wide'}}
            {{/each}}
            </div>
        </div>

        <style>
            ul.enabled {
                li {
                    &[data-hidden="true"] {
                        .left {
                            color: var(--text-muted-color);
                        }
                    }
                }
            }


        </style>

        <div id="layout" class="row">
            <div class="col-sm-5">
                <div class="well enabled-well" tabindex="-1">
                    <header>{{translate 'Enabled' scope='Admin'}}</header>
                    <ul class="enabled connected">
                        {{#each layout}}
                            <li
                                class="cell"
                                draggable="true"
                                {{#each ../dataAttributeList}}data-{{toDom this}}="{{prop ../this this}}" {{/each}}
                                title="{{labelText}}"
                            >
                                <div class="left" style="width: calc(100% - var(--17px));">
                                    <span>{{labelText}}</span>
                                </div>
                                {{#if ../editable}}
                                {{#unless notEditable}}
                                <div class="right" style="width: 17px;"><a
                                    role="button"
                                    tabindex="0"
                                    data-action="editItem"
                                    class="edit-field"
                                ><i class="fas fa-pencil-alt fa-sm"></i></a></div>
                                {{/unless}}
                                {{/if}}
                            </li>
                        {{/each}}
                    </ul>
                </div>
            </div>
            <div class="col-sm-5">
                <div class="well">
                    <header>{{translate 'Disabled' scope='Admin'}}</header>
                    <ul class="disabled connected">
                        {{#each disabledFields}}
                            <li
                                class="cell"
                                draggable="true"
                                {{#each ../dataAttributeList}}data-{{toDom this}}="{{prop ../this this}}" {{/each}}
                                title="{{labelText}}"
                            >
                                <div class="left" style="width: calc(100% - var(--17px));">
                                    <span>{{labelText}}</span>
                                </div>
                                {{#if ../editable}}
                                {{#unless notEditable}}
                                <div class="right" style="width: 17px;"><a
                                    role="button"
                                    tabindex="0"
                                    data-action="editItem"
                                    class="edit-field"
                                ><i class="fas fa-pencil-alt fa-sm"></i></a></div>
                                {{/unless}}
                                {{/if}}
                            </li>
                        {{/each}}
                    </ul>
                </div>
            </div>
        </div>
    `

    dataAttributeList = null
    dataAttributesDefs = {}
    editable = false

    data() {
        return {
            scope: this.scope,
            type: this.type,
            buttonList: this.buttonList,
            enabledFields: this.enabledFields,
            disabledFields: this.disabledFields,
            layout: this.rowLayout,
            dataAttributeList: this.dataAttributeList,
            dataAttributesDefs: this.dataAttributesDefs,
            editable: this.editable,
        };
    }

    setup() {
        this.itemsData = {};

        super.setup();

        this.events['click a[data-action="editItem"]'] = e => {
            const name = $(e.target).closest('li').data('name');

            this.editRow(name);
        };

        this.on('update-item', (name, attributes) => {
            this.itemsData[name] = Espo.Utils.cloneDeep(attributes);
        });

        Espo.loader.require('res!client/css/misc/layout-manager-rows.css', styleCss => {
            this.$style = $('<style>').html(styleCss).appendTo($('body'));
        });
    }

    onRemove() {
        if (this.$style) {
            this.$style.remove();
        }
    }

    editRow(name) {
        const attributes = Espo.Utils.cloneDeep(this.itemsData[name] || {});
        attributes.name = name;

        this.openEditDialog(attributes)
    }

    afterRender() {
        $('#layout ul.enabled, #layout ul.disabled').sortable({
            cursor: 'grabbing',
            connectWith: '#layout ul.connected',
            update: e => {
                if (!$(e.target).hasClass('disabled')) {
                    this.onDrop(e);
                    this.setIsChanged();
                }
            },
        });

        this.$el.find('.enabled-well').focus();
    }

    onDrop(e) {}

    fetch() {
        const layout = [];

        $("#layout ul.enabled > li").each((i, el) => {
            const o = {};

            const name = $(el).data('name');

            const attributes = this.itemsData[name] || {};
            attributes.name = name;

            this.dataAttributeList.forEach(attribute => {
                const defs = this.dataAttributesDefs[attribute] || {};

                if (defs.notStorable) {
                    return;
                }

                let value = attributes[attribute] || null;

                // Layouts saved before may have it as a string.
                if (defs.type === 'bool' && value === 'true') {
                    value = true;
                }

                if (value) {
                    o[attribute] = value;
                }
            });

            layout.push(o);
        });

        return layout;
    }

    /**
     * @protected
     * @param {Object|Array} layout
     * @return {boolean}
     */
    validate(layout) {
        if (layout.length === 0) {
            Espo.Ui.error(this.translate('cantBeEmpty', 'messages', 'LayoutManager'));

            return false;
        }

        return true;
    }
}

export default LayoutRowsView;
