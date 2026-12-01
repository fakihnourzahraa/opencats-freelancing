/*
 * Recruitment Analytics: bold value labels on bar charts.
 * Added for IBC.
 *
 * The shared js/charts.js builds every chart's options itself, so this
 * file does not touch it. It registers a Chart.js plugin that only acts
 * on charts whose JSON (from Charts::render) has "valueLabels": true.
 *
 * Optional JSON keys it reads:
 *   valueDecimals  number of decimals to show (default 0)
 *   percentages    if present, the label becomes "value (percent%)"
 *
 * Load it after js/chartjs/chart.umd.min.js and js/charts.js.
 */
(function () {
    'use strict';
    if (!window.Chart) return;

    var GAP = 4;
    var FONT_SIZE = 12;

    function chartData(chart) {
        var container = chart.canvas && chart.canvas.closest('.oc-chart');
        if (!container) return null;
        var element = container.querySelector('.oc-chart-data');
        if (!element) return null;
        try {
            var data = JSON.parse(element.textContent);
            return data.valueLabels ? {data: data, container: container} : null;
        } catch (error) {
            return null;
        }
    }

    function labelText(data, value, index) {
        var decimals = data.valueDecimals || 0;
        var text = Number(value).toFixed(decimals);
        if (data.percentages && data.percentages[index] !== undefined) {
            text += ' (' + data.percentages[index] + '%)';
        }
        return text;
    }

    Chart.register({
        id: 'ocValueLabels',

        /* Leave room beside (horizontal) or above (vertical) the longest
         * bar so its label is not cut off at the edge of the canvas. */
        beforeInit: function (chart) {
            var found = chartData(chart);
            if (!found) return;
            chart.$ocValueLabels = found;

            var options = chart.config.options;
            var padding = (options.layout && options.layout.padding) || {};
            if (typeof padding === 'number') {
                padding = {top: padding, right: padding, bottom: padding, left: padding};
            }
            if (found.data.horizontal) {
                padding.right = Math.max(padding.right || 0, found.data.percentages ? 80 : 50);
            } else {
                padding.top = Math.max(padding.top || 0, FONT_SIZE + GAP * 2);
            }
            options.layout = Object.assign({}, options.layout, {padding: padding});
        },

        afterDatasetsDraw: function (chart) {
            var found = chart.$ocValueLabels;
            if (!found) return;
            var data = found.data;
            var horizontal = !!data.horizontal;
            var ctx = chart.ctx;

            ctx.save();
            ctx.font = 'bold ' + FONT_SIZE + 'px ' + Chart.defaults.font.family;
            /* Follow the page text colour, so it also works in dark mode. */
            ctx.fillStyle = getComputedStyle(found.container).color || Chart.defaults.color;
            ctx.textAlign = horizontal ? 'left' : 'center';
            ctx.textBaseline = horizontal ? 'middle' : 'bottom';

            chart.data.datasets.forEach(function (dataset, datasetIndex) {
                if (!chart.isDatasetVisible(datasetIndex)) return;
                chart.getDatasetMeta(datasetIndex).data.forEach(function (bar, index) {
                    var value = dataset.data[index];
                    if (value === null || value === undefined) return;
                    var position = bar.getProps(['x', 'y'], true);
                    var text = labelText(data, value, index);
                    if (horizontal) {
                        ctx.fillText(text, position.x + GAP, position.y);
                    } else {
                        ctx.fillText(text, position.x, position.y - GAP);
                    }
                });
            });

            ctx.restore();
        }
    });
}());