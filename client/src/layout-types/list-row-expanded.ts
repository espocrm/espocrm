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

import renderItem, {type ItemDefs, type RenderContext} from 'layout-types/render-item';

interface CellDefs extends ItemDefs {
    field?: string;
    align?: string | false;
    small?: boolean;
    soft?: boolean;
}

interface Layout {
    rows: CellDefs[][];
    right?: {name: string} | false;
}

/**
 * @internal
 */
export default function listRowExpanded(data: {layout: Layout}): (context: RenderContext) => string {
    return context => renderLayout(data.layout, context);
}

function renderLayout(layout: Layout, context: RenderContext): string {
    const {rows, right} = layout;

    const rightPart = right ?
        `<div class="pull-right right cell" data-name="buttons">${context[right.name] ?? ''}</div>` :
        '';

    return rightPart + rows.map(row => renderRow(row, context)).join('');
}

function renderRow(row: CellDefs[], context: RenderContext): string {
    const cells = row
        .map(defs => renderCell(defs, context))
        .join('');

    return `<div class="expanded-row">${cells}</div>`;
}

function renderCell(defs: CellDefs, context: RenderContext): string {
    const classList = ['cell'];

    if (defs.align) {
        classList.push('pull-right');
    }

    if (defs.small) {
        classList.push('small');
    }

    if (defs.soft) {
        classList.push('text-soft');
    }

    return `<span class="${classList.join(' ')}" data-name="${defs.field ?? ''}">${renderItem(defs, context)}</span>`;
}
