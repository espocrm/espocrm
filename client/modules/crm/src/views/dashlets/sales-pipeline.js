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

import ChartDashletView from 'crm:views/dashlets/abstract/chart';
import EspoFunnel from 'lib!espo-funnel-chart';
import moment from 'moment';

// noinspection JSUnusedGlobalSymbols
export default class SalesPipelineDashletView extends ChartDashletView {

    name = 'SalesPipeline'

    setupDefaultOptions() {
        this.defaultOptions['dateFrom'] = this.defaultOptions['dateFrom'] || moment().format('YYYY') + '-01-01';
        this.defaultOptions['dateTo'] = this.defaultOptions['dateTo'] || moment().format('YYYY') + '-12-31';
    }

    url() {
        let url = 'Opportunity/action/reportSalesPipeline?dateFilter='+ this.getDateFilter();

        if (this.getDateFilter() === 'between') {
            url += '&dateFrom=' + this.getOption('dateFrom') + '&dateTo=' + this.getOption('dateTo');
        }

        if (this.getOption('useLastStage')) {
            url += '&useLastStage=true';
        }

        if (this.getOption('teamId')) {
            url += '&teamId=' + this.getOption('teamId');
        }

        return url;
    }

    isNoData() {
        return this.isEmpty;
    }

    prepareData(response) {
        const list = [];

        this.isEmpty = true;

        response.dataList.forEach(item => {
            if (item.value) {
                this.isEmpty = false;
            }

            list.push({
                stageTranslated: this.getLanguage().translateOption(item.stage, 'stage', 'Opportunity'),
                value: item.value,
                stage: item.stage,
            });
        });

        return list;
    }

    setup() {
        this.currency = this.getConfig().get('defaultCurrency');
        this.currencySymbol = this.getMetadata().get(['app', 'currency', 'symbolMap', this.currency]) || '';

        this.chartData = [];
    }

    draw() {
        const colors = Espo.Utils.clone(this.colorList);

        this.chartData.forEach((item, i) => {
            if (i + 1 > colors.length) {
                colors.push('#164');
            }

            if (this.chartData.length === i + 1 && item.stage === 'Closed Won') {
                colors[i] = this.successColor;
            }

            this.chartData[i].color = colors[i];
        });

        this.$container.empty();

        const tooltipStyleString =
            'opacity:0.7;background-color:#000;color:#fff;position:absolute;' +
            'padding:2px 8px;-moz-border-radius:4px;border-radius:4px;white-space:nowrap;';

        // noinspection JSUnusedGlobalSymbols
        new EspoFunnel.Funnel(
            this.$container.get(0),
            {
                colors: colors,
                outlineColor: this.hoverColor,
                callbacks: {
                    tooltipHtml: (i) => {
                        const value = this.chartData[i].value;
                        const stageTranslated = this.getHelper().escapeString(this.chartData[i].stageTranslated);

                        return stageTranslated +
                            '<br>' + this.currencySymbol +
                            '<span class="numeric-text">' +
                            this.formatNumber(value, true) +
                            '</span>';
                    },
                },
                tooltipClassName: 'flotr-mouse-value',
                tooltipStyleString: tooltipStyleString,
            },
            this.chartData
        );

        this.drawLegend();
        this.adjustLegend();
    }

    drawLegend() {
        const number = this.getLegendColumnNumber();
        const $container = this.$el.find('.legend-container');

        let html = '<table style="font-size: smaller; color:' + this.textColor + '">';

        this.chartData.forEach((item, i) => {
            if (i % number === 0) {
                if (i > 0) {
                    html += '</tr>';
                }

                html += '<tr>';
            }

            const stageTranslated = this.getHelper().escapeString(item.stageTranslated);

            const box = '<div style="border: var(--1px) solid transparent; padding: var(--1px)">' +
                '<div style="width: var(--13px); height: var(--9px); border: var(--1px) solid ' + item.color + '">' +
                '<div style="width: var(--14px); height: var(--10px); background-color:' + item.color + ';"></div></div></div>';

            html += '<td class="flotr-legend-color-box">' + box + '</td>';

            html += '<td class="flotr-legend-label"><span title="' + stageTranslated + '">'+
                stageTranslated + '</span></td>';
        });

        html += '</tr>';
        html += '</table>';

        $container.html(html);
    }
}
