@once
<script>
window.createSpcPChart = window.createSpcPChart || function (canvasId, spcPoints, config = {}) {
    if (!Array.isArray(spcPoints) || spcPoints.length === 0) {
        return null;
    }

    const canvas = document.getElementById(canvasId);
    if (!canvas) {
        return null;
    }

    const spcLabels = spcPoints.map(p => p.period_label || p.label);
    const pPercentages = spcPoints.map(p => Number((Number(p.p) * 100).toFixed(4)));
    const uclLine = spcPoints.map(p => Number((Number(p.ucl) * 100).toFixed(4)));
    const clLine = spcPoints.map(p => Number((Number(p.cl) * 100).toFixed(4)));
    const lclLine = spcPoints.map(p => Number((Number(p.lcl) * 100).toFixed(4)));
    const pointColors = spcPoints.map(p => p.out_of_control ? '#ef4444' : '#0284c7');

    const chartConfig = {
        type: 'line',
        data: {
            labels: spcLabels,
            datasets: [
                {
                    label: 'P',
                    data: pPercentages,
                    borderColor: '#0284c7',
                    backgroundColor: '#0284c7',
                    pointBackgroundColor: pointColors,
                    pointBorderColor: pointColors,
                    borderWidth: 2,
                    pointRadius: config.pointRadius ?? 4,
                    pointHoverRadius: config.pointHoverRadius ?? 6,
                    tension: 0,
                },
                {
                    label: config.uclLabel ?? 'UCL (Batas Kendali Atas)',
                    data: uclLine,
                    borderColor: '#ef4444',
                    backgroundColor: '#ef4444',
                    borderDash: [6, 4],
                    borderWidth: config.limitBorderWidth ?? 2,
                    stepped: 'middle',
                    pointRadius: 0,
                    pointHoverRadius: 4,
                    pointHitRadius: 8,
                },
                {
                    label: config.clLabel ?? 'CL (Garis Tengah)',
                    data: clLine,
                    borderColor: '#10b981',
                    backgroundColor: '#10b981',
                    borderWidth: config.limitBorderWidth ?? 2,
                    pointRadius: 0,
                    pointHoverRadius: 4,
                    pointHitRadius: 8,
                },
                {
                    label: config.lclLabel ?? 'LCL (Batas Kendali Bawah)',
                    data: lclLine,
                    borderColor: '#64748b',
                    backgroundColor: '#64748b',
                    borderDash: [6, 4],
                    borderWidth: config.limitBorderWidth ?? 2,
                    stepped: 'middle',
                    pointRadius: 0,
                    pointHoverRadius: 4,
                    pointHitRadius: 8,
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: {
                mode: 'index',
                intersect: false,
            },
            plugins: {
                tooltip: {
                    callbacks: {
                        title: function (items) {
                            const point = spcPoints[items[0]?.dataIndex ?? 0];
                            if (!point) {
                                return '';
                            }

                            return (point.period_label || point.label) + ' (' + point.label + ' / ' + point.batch_number + ')';
                        },
                        afterTitle: function (items) {
                            const point = spcPoints[items[0]?.dataIndex ?? 0];
                            if (!point) {
                                return '';
                            }

                            return 'Sampel (n): ' + Number(point.sample_size).toLocaleString('id-ID')
                                + ' | Cacat: ' + Number(point.defective_qty).toLocaleString('id-ID');
                        },
                        label: function (ctx) {
                            const point = spcPoints[ctx.dataIndex];
                            const fieldMap = ['p', 'ucl', 'cl', 'lcl'];
                            const key = fieldMap[ctx.datasetIndex];
                            const prop = point && key !== undefined ? Number(point[key]) : (Number(ctx.parsed.y) / 100);
                            const pct = (prop * 100).toFixed(2);
                            const suffix = (ctx.datasetIndex === 0 && point?.out_of_control) ? ' [Out of Control]' : '';

                            return ctx.dataset.label + ': ' + prop.toFixed(6) + ' (' + pct + '%)' + suffix;
                        }
                    }
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    title: { display: true, text: 'Proporsi Cacat (%)' },
                    ticks: {
                        callback: function (value) {
                            return Number(value).toFixed(2) + '%';
                        }
                    }
                }
            }
        }
    };

    if (typeof config.onComplete === 'function') {
        chartConfig.options.animation = {
            onComplete: function (context) {
                config.onComplete(context.chart);
            }
        };
    }

    return new Chart(canvas.getContext('2d'), chartConfig);
};
</script>
@endonce
