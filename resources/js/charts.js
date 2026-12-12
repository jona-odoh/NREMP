import Chart from 'chart.js/auto';

function registerChartComponent(Alpine) {
    Alpine.data('rempChart', (config) => ({
        chart: null,
        init() {
            this.renderChart(config);
            this.$watch('$el.dataset.chart', (val) => {
                if (!val) return;
                try {
                    this.renderChart(JSON.parse(val));
                } catch (_) {
                    // ignore malformed json
                }
            });
        },
        renderChart(cfg) {
            if (this.chart) {
                this.chart.destroy();
                this.chart = null;
            }
            const canvas = this.$refs.canvas;
            if (!canvas || !cfg) return;
            this.chart = new Chart(canvas.getContext('2d'), cfg);
        },
        destroy() {
            if (this.chart) {
                this.chart.destroy();
                this.chart = null;
            }
        },
    }));
}

document.addEventListener('alpine:init', () => {
    if (window.Alpine) {
        registerChartComponent(window.Alpine);
    }
});
