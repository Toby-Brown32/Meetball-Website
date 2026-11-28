import { Chart, registerables } from 'chart.js';
Chart.register(...registerables);

const BODY_FONT = 'Figtree, ui-sans-serif, system-ui, sans-serif';
const DISPLAY_FONT = 'Unbounded, ui-sans-serif, system-ui, sans-serif';

const SERIES_COLOURS = [
    { line: '#ff6f61', fill: 'rgba(255, 111, 97, 0.22)' },
    { line: '#4d86ff', fill: 'rgba(77, 134, 255, 0.22)' },
];

// Chart.js sizes a radar around its longest label, which pushes the shape off centre.
// Drawing the labels ourselves keeps the radar in the middle of the panel.
const outerLabels = {
    id: 'outerLabels',
    afterDatasetsDraw(chart) {
        const scale = chart.scales.r;
        const ctx = chart.ctx;
        const fontSize = chart.width < 380 ? 11 : 13;

        ctx.save();
        ctx.font = `600 ${fontSize}px ${BODY_FONT}`;
        ctx.fillStyle = 'rgba(255, 255, 255, 0.85)';

        chart.data.labels.forEach((label, index) => {
            const point = scale.getPointPosition(index, scale.drawingArea + 14);
            const dx = point.x - scale.xCenter;
            const dy = point.y - scale.yCenter;

            ctx.textAlign = dx > 8 ? 'left' : dx < -8 ? 'right' : 'center';
            ctx.textBaseline = dy < -8 ? 'bottom' : dy > 8 ? 'top' : 'middle';
            ctx.fillText(label, point.x, point.y);
        });

        ctx.restore();
    },
};

export function renderPlayerComparisonChart(ctx, labels, datasets) {
    const isSmallScreen = typeof window !== 'undefined' && window.innerWidth < 640;

    const styledDatasets = datasets.map((dataset, index) => {
        const colour = SERIES_COLOURS[index % SERIES_COLOURS.length];

        return {
            ...dataset,
            borderColor: colour.line,
            backgroundColor: colour.fill,
            borderWidth: 2.5,
            borderJoinStyle: 'round',
            pointBackgroundColor: colour.line,
            pointBorderWidth: 0,
            pointRadius: 3,
            pointHoverRadius: 5,
        };
    });

    const draw = () => {
        Chart.defaults.font.family = BODY_FONT;

        // Leave room on each side for the widest label (measured in the real font) plus a little air.
        ctx.font = `600 ${ctx.canvas.clientWidth < 380 ? 11 : 13}px ${BODY_FONT}`;
        const widestLabel = Math.max(...labels.map((label) => ctx.measureText(label).width));
        const sidePadding = Math.ceil(widestLabel) + 22;

        new Chart(ctx, {
            type: 'radar',
            data: {
                labels: labels,
                datasets: styledDatasets,
            },
            plugins: [outerLabels],
            options: {
                responsive: true,
                maintainAspectRatio: false,
                layout: {
                    padding: { top: 28, bottom: 28, left: sidePadding, right: sidePadding },
                },
                scales: {
                    r: {
                        beginAtZero: true,
                        min: 0,
                        max: 100,
                        pointLabels: { display: false },
                        angleLines: {
                            color: 'rgba(255, 255, 255, 0.18)',
                        },
                        grid: {
                            color: 'rgba(255, 255, 255, 0.18)',
                        },
                        ticks: {
                            display: false,
                            stepSize: 25,
                            backdropColor: 'transparent',
                        },
                    },
                },
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: '#0b1020',
                        borderColor: 'rgba(255, 255, 255, 0.2)',
                        borderWidth: 1,
                        cornerRadius: 12,
                        padding: 12,
                        titleFont: { family: DISPLAY_FONT, size: 12, weight: '700' },
                        bodyFont: { family: BODY_FONT, size: 13 },
                        usePointStyle: true,
                        callbacks: {
                            label: function (context) {
                                let label = context.dataset.label || '';
                                if (label) {
                                    label += ': ';
                                }
                                if (context.dataset.rawData && context.dataIndex !== undefined) {
                                    label += context.dataset.rawData[context.dataIndex];
                                } else {
                                    label += context.raw;
                                }
                                return label;
                            },
                        },
                    },
                },
            },
        });
    };

    if (document.fonts && document.fonts.ready) {
        document.fonts.ready.then(draw);
    } else {
        draw();
    }
}

// Expose globally for inline script usage
window.renderPlayerComparisonChart = renderPlayerComparisonChart;
