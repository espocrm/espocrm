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

interface CellParams {
    width?: number | string;
    widthPx?: number | string;
    align?: string | false;
}

interface CellDefs extends ItemDefs {
    columnName?: string;
    options?: {
        defs?: CellParams;
    };
}

/**
 * @internal
 */
export default function listRow(data: {layout: CellDefs[]}): (context: RenderContext) => string {
    return context => data.layout
        .map(defs => renderCell(defs, context))
        .join('');
}

function renderCell(defs: CellDefs, context: RenderContext): string {
    const style = composeStyle(defs.options?.defs ?? {});
    const stylePart = style ? ` style="${style}"` : '';

    return `<td class="cell" data-name="${defs.columnName ?? ''}"${stylePart}>${renderItem(defs, context)}</td>`;
}

function composeStyle(params: CellParams): string {
    const list: string[] = [];

    const width = getWidth(params);

    if (width) {
        list.push(`width: ${width}`);
    }

    if (params.align) {
        list.push(`text-align: ${params.align}`);
    }

    return list.join('; ');
}

function getWidth(params: CellParams): string | number | null {
    if (params.widthPx !== undefined) {
        return params.widthPx || null;
    }

    if (params.width !== undefined) {
        return `${params.width}%`;
    }

    return null;
}
