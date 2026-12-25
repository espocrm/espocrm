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
import moment from 'moment';

// noinspection JSUnusedGlobalSymbols
export default class OpportunitiesByLeadSourceDashletView extends ChartDashletView {

    name = 'OpportunitiesByLeadSource'

    url() {
        let url = 'Opportunity/action/reportByLeadSource?dateFilter=' + this.getDateFilter();

        if (this.getDateFilter() === 'between') {
            url += '&dateFrom=' + this.getOption('dateFrom') + '&dateTo=' + this.getOption('dateTo');
        }

        return url;
    }

    prepareData(response) {
        const data = [];

        for (const label in response) {
            const value = response[label];

            data.push({
                label: this.getLanguage().translateOption(label, 'source', 'Lead'),
                data: [[0, value]]
            });
        }

        return data;
    }

    isNoData() {
        return !this.chartData.length;
    }

    setupDefaultOptions() {
        this.defaultOptions['dateFrom'] = this.defaultOptions['dateFrom'] || moment().format('YYYY') + '-01-01';
        this.defaultOptions['dateTo'] = this.defaultOptions['dateTo'] || moment().format('YYYY') + '-12-31';
    }

    setup() {
        this.currency = this.getConfig().get('defaultCurrency');
        this.currencySymbol = this.getMetadata().get(['app', 'currency', 'symbolMap', this.currency]) || '';
    }

    draw() {
        this.flotr.draw(this.$container.get(0), this.chartData, {
            colors: this.colorList,
            shadowSize: false,
            pie: {
                show: true,
                explode: 0,
                lineWidth: this.fontSizeFactor,
                fillOpacity: 1,
                sizeRatio: 0.8,
                labelFormatter: (total, value) => {
                    const percentage = Math.round(100 * value / total);

                    if (percentage < 5) {
                        return '';
                    }

                    return '<span class="small numeric-text" style="font-size: 0.8em;color:'+this.textColor+'">' +
                        percentage.toString() +'%' + '</span>';
                },
            },
            grid: {
                horizontalLines: false,
                verticalLines: false,
                outline: '',
                tickColor: this.tickColor,
            },
            yaxis: {
                showLabels: false,
                color: this.textColor,
            },
            xaxis: {
                showLabels: false,
                color: this.textColor,
            },
            mouse: {
                track: true,
                relative: true,
                lineColor: this.hoverColor,
                trackFormatter: (obj) => {
                    const value = this.currencySymbol +
                        '<span class="numeric-text">' + this.formatNumber(obj.y, true) + '</span>';

                    const fraction = obj.fraction || 0;
                    const percentage = '<span class="numeric-text">' +
                        (100 * fraction).toFixed(2).toString() +'</span>';

                    const label = this.getHelper().escapeString(obj.series.label || this.translate('None'));

                    return label + '<br>' +  value + ' / ' + percentage + '%';
                },
            },
            legend: {
                show: true,
                noColumns: this.getLegendColumnNumber(),
                container: this.$el.find('.legend-container'),
                labelBoxMargin: 0,
                labelFormatter: this.labelFormatter.bind(this),
                labelBoxBorderColor: 'transparent',
                backgroundOpacity: 0,
            },
        });

        this.adjustLegend();
    }
}
