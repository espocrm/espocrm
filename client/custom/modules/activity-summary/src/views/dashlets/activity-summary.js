define('activity-summary:views/dashlets/activity-summary', ['crm:views/dashlets/abstract/chart'], function (Dep) {

    return Dep.extend({

        name: 'ActivitySummary',

        url: function () {
            return 'ActivitySummary/action/report';
        },

        prepareData: function (response) {
            const rows = response.data || [];

            this.isEmpty = rows.length === 0;

            let max = 0;

            const data = rows.map((item, index) => {
                const value = Number(item.total) || 0;

                if (value > max) {
                    max = value;
                }

                return {
                    data: [[value, rows.length - index]],
                    label: item.account || 'Unknown Account',
                };
            });

            this.max = max;

            return data;
        },

        isNoData: function () {
            return this.isEmpty;
        },

        draw: function () {
            this.flotr.draw(this.$container.get(0), this.chartData, {
                colors: this.colorList,
                shadowSize: false,
                bars: {
                    show: true,
                    horizontal: true,
                    shadowSize: 0,
                    lineWidth: 1 * this.fontSizeFactor,
                    fillOpacity: 1,
                    barWidth: 0.5,
                },
                grid: {
                    horizontalLines: false,
                    outline: 'sw',
                    color: this.gridColor,
                    tickColor: this.tickColor,
                },
                yaxis: {
                    min: 0,
                    showLabels: false,
                    color: this.textColor,
                },
                xaxis: {
                    min: 0,
                    max: this.max + 1,
                    color: this.textColor,
                    tickDecimals: 0,
                },
                mouse: {
                    track: true,
                    relative: true,
                    position: 'w',
                    lineColor: this.hoverColor,
                    trackFormatter: obj => {
                        const label = this.getHelper().escapeString(
                            obj.series.label || this.translate('None')
                        );

                        return label + '<br>' + this.formatNumber(obj.x, false);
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