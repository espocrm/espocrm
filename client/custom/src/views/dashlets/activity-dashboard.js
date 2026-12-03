define('custom:views/dashlets/activity-dashboard', ['crm:views/dashlets/abstract/chart'], function (Dep) {

    return Dep.extend({

        name: 'ActivityDashboard',

        setupDefaultOptions: function () {
            this.defaultOptions['days'] = this.defaultOptions['days'] || 30;
        },

        getDays: function () {
            const days = parseInt(this.getOption('days'), 10);

            return Number.isInteger(days) && days > 0 ? days : 30;
        },

        url: function () {
            return 'ActivityDashboard/summary?days=' + encodeURIComponent(this.getDays());
        },

        isNoData: function () {
            return this.isEmpty;
        },

        prepareData: function (response) {
            const keyList = response.keyList || [];
            const dataMap = response.dataMap || {};

            this.activityList = [];
            this.isEmpty = true;

            const data = [];
            let max = 0;

            keyList.forEach((activityType, i) => {
                const value = parseInt(dataMap[activityType] || 0, 10) || 0;
                const label = this.translate(activityType, 'scopeNamesPlural') || activityType;

                if (value > 0) {
                    this.isEmpty = false;
                }

                if (value > max) {
                    max = value;
                }

                this.activityList.push({
                    type: activityType,
                    label: label,
                    value: value,
                });

                data.push({
                    data: [[i, value]],
                    label: label,
                    color: this.colorList[i % this.colorList.length],
                });
            });

            this.max = max;

            return data;
        },

        draw: function () {
            const ticks = this.activityList.map((item, i) => [i, item.label]);
            const yMax = Math.max(this.max + Math.ceil(this.max * 0.15), 1);

            this.flotr.draw(this.$container.get(0), this.chartData, {
                colors: this.colorList,
                shadowSize: false,
                bars: {
                    show: true,
                    horizontal: false,
                    shadowSize: 0,
                    lineWidth: 1 * this.fontSizeFactor,
                    fillOpacity: 0.9,
                    barWidth: 0.5,
                },
                grid: {
                    horizontalLines: true,
                    verticalLines: false,
                    outline: 'sw',
                    color: this.gridColor,
                    tickColor: this.tickColor,
                },
                yaxis: {
                    min: 0,
                    max: yMax,
                    tickDecimals: 0,
                    showLabels: true,
                    color: this.textColor,
                    tickFormatter: (value) => {
                        const num = parseFloat(value);

                        if (num < 0 || num % 1 !== 0) {
                            return '';
                        }

                        return '<span class="numeric-text">' +
                            this.formatNumber(Math.floor(num), false, true).toString() +
                            '</span>';
                    },
                },
                xaxis: {
                    min: -0.5,
                    max: Math.max(this.activityList.length - 0.5, 0.5),
                    color: this.textColor,
                    ticks: ticks,
                },
                mouse: {
                    track: true,
                    relative: true,
                    lineColor: this.hoverColor,
                    position: 's',
                    autoPositionVertical: true,
                    trackFormatter: (obj) => {
                        const label = this.getHelper().escapeString(obj.series.label || '');

                        return label + '<br><span class="numeric-text">' +
                            this.formatNumber(Math.round(obj.y), false) +
                            '</span>';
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
        },
    });
});
