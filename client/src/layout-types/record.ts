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

import Handlebars from 'handlebars';
import type Model from 'model';

interface CellDefs {
    name: string;
    field?: string;
    label?: string;
    customLabel?: string | null;
    customCode?: string | null;
    noLabel?: boolean;
    span?: number;
    fullWidth?: boolean;
}

type Cell = CellDefs | false;

type Column = CellDefs[] & {
    span?: number;
    fullWidth?: boolean;
};

interface PanelDefs {
    name?: string;
    style?: string;
    label?: string | null;
    hidden?: boolean;
    tabNumber?: number;
    noteText?: string | Handlebars.SafeString | null;
    noteStyle?: string;
    rows?: Cell[][];
    columns?: Column[];
}

/**
 * @internal
 */
export default function record(data: {layout: PanelDefs[], model: Model}): string {
    const {layout, model} = data;

    const panels = layout
        .map(panel => renderPanel(panel, model))
        .join('');

    const hasHiddenPanel = layout.some(panel => panel.hidden);

    return panels + (hasHiddenPanel ? renderShowMoreDelimiter() : '');
}

function renderPanel(panel: PanelDefs, model: Model): string {
    const {name, style, label} = panel;

    const headingPart = label ?
        `<div class="panel-heading"><h4 class="panel-title">${escapeText(label)}</h4></div>` :
        '';

    return `
        <div
            class="${composePanelClass(panel)}"
            ${name ? `data-name="${name}"` : ''}
            ${style ? `data-style="${style}"` : ''}
            data-tab="${panel.tabNumber ?? ''}"
        >
            ${headingPart}
            <div class="panel-body panel-body-form">
                ${renderNote(panel)}
                ${renderRows(panel.rows ?? [], model)}
                ${renderColumns(panel.columns ?? [], model)}
            </div>
        </div>
    `;
}

function composePanelClass(panel: PanelDefs): string {
    let output = `panel panel-${panel.style ?? ''}`;

    if (panel.label) {
        output += ' headered';
    }

    if (panel.tabNumber) {
        output += ' tab-hidden';
    }

    if (panel.name) {
        output += `{{#if hiddenPanels.${panel.name}}} hidden{{/if}}`;
    }

    return output;
}

function renderNote(panel: PanelDefs): string {
    if (!panel.noteText) {
        return '';
    }

    // Already sanitized HTML.
    const html = neutralizeDoubleBraces(panel.noteText.toString());

    return `<div class="alert alert-${panel.noteStyle ?? ''}">${html}</div>`;
}

function renderRows(rows: Cell[][], model: Model): string {
    return rows
        .map(row => `<div class="row">${renderRow(row, model)}</div>`)
        .join('');
}

function renderRow(row: Cell[], model: Model): string {
    return row
        .map(cell => renderRowCell(cell, row.length, model))
        .join('');
}

function renderRowCell(
    cell: Cell,
    count: number,
    model: Model,
): string {

    if (!cell) {
        return `<div class="${getSpanClass(count)}"></div>`;
    }

    const spanClass = getSpanClass(count, cell);
    const label = cell.label || cell.field;

    return `
        <div
            class="cell ${spanClass} form-group${composeHiddenPart(cell, 'hidden-cell')}"
            data-name="${cell.field ?? ''}"
            tabindex="-1"
        >${renderCellContent(cell, label, model)}</div>
    `;
}

function renderColumns(columns: Column[], model: Model): string {
    if (!columns.length) {
        return '';
    }

    const content = columns
        .map(column => renderColumn(column, columns.length, model))
        .join('');

    return `<div class="row">${content}</div>`;
}

function renderColumn(column: Column, count: number, model: Model): string {
    const cells = column
        .map(cell => renderColumnCell(cell, model))
        .join('');

    return `<div class="column ${getSpanClass(count, column)}">${cells}</div>`;
}

function renderColumnCell(cell: CellDefs, model: Model): string {
    return `
        <div
            class="cell form-group${composeHiddenPart(cell, 'hidden-cell')}"
            data-name="${cell.field ?? ''}"
        >${renderCellContent(cell, cell.field, model)}</div>
    `;
}

function renderCellContent(
    cell: CellDefs,
    label: string | undefined,
    model: Model,
): string {

    const name = cell.field ?? '';
    const hiddenPart = composeHiddenPart(cell, 'hidden');

    const labelPart = cell.noLabel ?
        '' :
        `<label class="control-label${hiddenPart}" data-name="${name}">` +
            `<span class="label-text">${renderLabelText(cell, label, model)}</span>` +
        `</label>`;

    const content = 'customCode' in cell ?
        cell.customCode ?? '' :
        `{{{this.${cell.name}}}}`;

    return `
        ${labelPart}
        <div class="field${hiddenPart}" data-name="${name}">${content}</div>
    `;
}

function renderLabelText(
    cell: CellDefs,
    label: string | undefined,
    model: Model,
): string {

    if ('customLabel' in cell) {
        return escapeText(cell.customLabel ?? '');
    }

    const escaped = (label ?? '')
        .replace(/\\+$/, '')
        .replace(/"/g, '\\"');

    return `{{translate "${escaped}" scope="${model.name}" category='fields'}}`;
}

function escapeText(text: string): string {
    return neutralizeDoubleBraces(Handlebars.Utils.escapeExpression(text));
}

function neutralizeDoubleBraces(html: string): string {
    return html.replace(/\{\{/g, '&#123;&#123;');
}

function composeHiddenPart(cell: CellDefs, className: string): string {
    if (!cell.field) {
        return '';
    }

    return `{{#if hiddenFields.${cell.field}}} ${className}{{/if}}`;
}

function getSpanClass(
    count: number,
    item: {
        span?: number,
        fullWidth?: boolean,
    } = {},
): string {

    const {span, fullWidth} = item;

    if (count === 1 || fullWidth) {
        return 'col-sm-12';
    }

    if (count === 2) {
        return span === 2 ? 'col-sm-12' : 'col-sm-6';
    }

    if (count === 3) {
        if (span === 2) {
            return 'col-sm-8';
        }

        return span === 3 ? 'col-sm-12' : 'col-sm-4';
    }

    if (count === 4) {
        if (span === 2) {
            return 'col-sm-6';
        }

        if (span === 3) {
            return 'col-sm-9';
        }

        return span === 4 ? 'col-sm-12' : 'col-md-3 col-sm-6';
    }

    return 'col-sm-12';
}

function renderShowMoreDelimiter(): string {
    return `
        <div
            class="panel panel-default panels-show-more-delimiter"
            data-name="showMoreDelimiter"
            data-tab="0"
        >
            <a
                role="button"
                tabindex="0"
                data-action="showMoreDetailPanels"
                title="{{translate 'Show more'}}"
            ><span class="fas fa-ellipsis-h fa-lg"></span></a>
        </div>
    `;
}
