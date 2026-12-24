/**
 * Ultimate Watermark - Analytics Page JavaScript
 */
/* i18n: falls back to the original text when wp.i18n is unavailable. */
window.wp = window.wp || {};
window.wp.i18n = window.wp.i18n || {
    __: function (text) { return text; },
    _n: function (single, plural, number) { return number === 1 ? single : plural; },
    sprintf: function (format) {
        var args = Array.prototype.slice.call(arguments, 1), i = 0;
        return String(format).replace(/%(\d+\$)?[sd]/g, function (match, position) {
            return String(position ? args[parseInt(position, 10) - 1] : args[i++]);
        });
    }
};

(function($) {
    'use strict';

    /**
     * Analytics Dashboard Handler
     */
    const UltimateWatermarkAnalytics = {
        charts: {},
        chartData: {},
        currentTimeframe: '30',
        forceRefresh: false,

        init: function() {
            this.currentTimeframe = $('#analytics-timeframe').val() || 'today';
            this.loadChartData(this.currentTimeframe); // Load initial data
            this.bindEvents();
        },

        bindEvents: function() {
            $(document).on('change', '#analytics-timeframe', this.handleTimeframeChange.bind(this));
            $(document).on('click', '#refresh-analytics', this.handleRefreshClick.bind(this));
            $(document).on('click', '.chart-btn', this.handleChartTypeChange.bind(this));
        },

        handleTimeframeChange: function(e) {
            const $selector = $(e.currentTarget);
            const timeframe = $selector.val();
            this.currentTimeframe = timeframe;
            
            // Clear cached data for this timeframe to force refresh
            delete this.chartData[timeframe];
            this.loadChartData(timeframe);
        },

        handleRefreshClick: function(e) {
            e.preventDefault();
            const $btn = $(e.currentTarget);
            const $icon = $btn.find('.dashicons');
            const timeframe = $('#analytics-timeframe').val();
            this.currentTimeframe = timeframe;
            
            // Add loading state
            $btn.prop('disabled', true);
            $icon.addClass('dashicons-update').removeClass('dashicons-update').addClass('dashicons-update');
            
            // Clear all cached data to force refresh
            this.chartData = {};
            this.forceRefresh = true;
            
            // Reload data
            this.loadChartData(timeframe);
            
            // Remove loading state after a short delay
            setTimeout(() => {
                $btn.prop('disabled', false);
                $icon.removeClass('dashicons-update');
            }, 1000);
        },

        handleChartTypeChange: function(e) {
            e.preventDefault();
            const $btn = $(e.currentTarget);
            const chartType = $btn.data('chart');
            const $container = $btn.closest('.chart-container');
            
            // Update active button
            $container.find('.chart-btn').removeClass('active');
            $btn.addClass('active');
            
            // Re-render the usage chart with new type
            if ($container.find('#usage-chart').length) {
                const currentData = this.chartData[this.currentTimeframe] || this.chartData[Object.keys(this.chartData)[0]];
                if (currentData && currentData.watermark_usage_over_time) {
                    this.renderWatermarkUsageChart(currentData.watermark_usage_over_time, chartType);
                }
            }
        },

        loadChartData: function(timeframe, chartId = null) {
            // Use cached data if available
            if (this.chartData[timeframe]) {
                this.renderCharts(this.chartData[timeframe], chartId);
                return;
            }

            // Fetch data via AJAX
            const resolvedAjaxUrl = (window.ultimateWatermarkAnalytics && (ultimateWatermarkAnalytics.ajaxUrl || ultimateWatermarkAnalytics.ajaxurl)) || (window.ajaxurl || '');
            $.ajax({
                url: resolvedAjaxUrl,
                type: 'POST',
                data: {
                    action: 'ultimate_watermark_get_analytics_data',
                    nonce: window.ultimateWatermarkAnalytics ? ultimateWatermarkAnalytics.nonce : undefined,
                    timeframe: timeframe,
                    force: UltimateWatermarkAnalytics.forceRefresh ? '1' : '0'
                },
                beforeSend: function() {
                    // Show loading indicators
                    $('.chart-container .chart-content').each(function() {
                        if (!$(this).find('.chart-loading-overlay').length) {
                            $(this).append('<div class="chart-loading-overlay"><span class="dashicons dashicons-update spin"></span></div>');
                        }
                    });
                },
                success: function(response) {
                    if (response.success) {
                        UltimateWatermarkAnalytics.chartData[timeframe] = response.data;
                        UltimateWatermarkAnalytics.updateMetricCards(response.data);
                        UltimateWatermarkAnalytics.renderCharts(response.data, chartId);
                    } else {
                        UltimateWatermarkAnalytics.showLoadError(response && response.data && response.data.message);
                    }
                },
                error: function(xhr) {
                    var message = xhr && xhr.responseJSON && xhr.responseJSON.data && xhr.responseJSON.data.message;
                    UltimateWatermarkAnalytics.showLoadError(message);
                },
                complete: function() {
                    // Hide loading indicators
                    $('.chart-loading-overlay').remove();
                    UltimateWatermarkAnalytics.forceRefresh = false;
                }
            });
        },

        showLoadError: function(message) {
            var text = message || wp.i18n.__('Analytics could not be loaded. Please try again.', 'ultimate-watermark');
            if (window.UWNotifications && typeof window.UWNotifications.error === 'function') {
                window.UWNotifications.error(wp.i18n.__('Error', 'ultimate-watermark'), text);
            } else {
                window.alert(text);
            }
        },

        updateMetricCards: function(data) {
            if (!data || !data.image_protection_trends) return;
            const prot = data.image_protection_trends;
            const total = (parseInt(prot.protected || 0, 10) + parseInt(prot.unprotected || 0, 10)) || 0;
            const protectedCount = parseInt(prot.protected || 0, 10);
            const rate = total > 0 ? Math.round((protectedCount / total) * 100) : 0;

            const $totalEl = $('#total-images');
            const $protectedEl = $('#protected-images');
            const $rateEl = $('#protection-rate');
            if ($totalEl.length) $totalEl.text(total);
            if ($protectedEl.length) $protectedEl.text(protectedCount);
            if ($rateEl.length) $rateEl.text(rate + '%');
        },

        // Overlay a friendly message on a chart that has nothing to plot.
        toggleChartEmpty: function(canvasId, isEmpty, message) {
            const canvas = document.getElementById(canvasId);
            if (!canvas || !canvas.parentNode) return;
            let box = canvas.parentNode.querySelector('.uw-chart-empty');
            if (!isEmpty) {
                if (box) box.remove();
                return;
            }
            if (!box) {
                box = document.createElement('div');
                box.className = 'uw-chart-empty';
                box.innerHTML = '<span class="dashicons dashicons-chart-bar" aria-hidden="true"></span><span class="uw-chart-empty-text"></span>';
                canvas.parentNode.appendChild(box);
            }
            box.querySelector('.uw-chart-empty-text').textContent = message;
        },

        hasData: function(chartData) {
            if (!chartData || !Array.isArray(chartData.data) || !chartData.data.length) return false;
            return chartData.data.some(function(v) { return Number(v) > 0; });
        },

        renderCharts: function(data, chartId = null) {
            const __ = (window.wp && wp.i18n) ? wp.i18n.__ : function(s) { return s; };
            if (data) {
                this.toggleChartEmpty('templates-chart', !this.hasData(data.template_performance),
                    __('No watermark has been applied yet. Usage per watermark appears here once images are processed.', 'ultimate-watermark'));
                this.toggleChartEmpty('sizes-chart', !this.hasData(data.image_size_distribution),
                    __('No watermarked image sizes yet.', 'ultimate-watermark'));
                const pt = data.image_protection_trends || {};
                this.toggleChartEmpty('protection-chart', !((Number(pt.protected) || 0) + (Number(pt.unprotected) || 0) > 0),
                    __('No images uploaded in this period.', 'ultimate-watermark'));
            }
            if (!chartId || chartId === 'usage-over-time') {
                this.renderWatermarkUsageChart(data.watermark_usage_over_time, 'auto');
            }
            if (!chartId || chartId === 'image-protection') {
                this.renderImageProtectionChart(data.image_protection_trends);
            }
            if (!chartId || chartId === 'template-performance') {
                this.renderTemplatePerformanceChart(data.template_performance);
            }
            if (!chartId || chartId === 'image-size-distribution') {
                this.renderImageSizeDistributionChart(data.image_size_distribution);
            }
        },

        renderWatermarkUsageChart: function(chartData, chartType = 'line') {
            const ctx = document.getElementById('usage-chart');
            if (!ctx) return;

            if (this.charts.watermarkUsageChart) {
                // Update in place
                const effectiveType = (chartType === 'auto') ? ((Array.isArray(chartData.labels) && chartData.labels.length === 1) ? 'bar' : 'line') : chartType;
                this.charts.watermarkUsageChart.config.type = effectiveType;
                this.charts.watermarkUsageChart.data.labels = chartData.labels;
                this.charts.watermarkUsageChart.data.datasets[0].data = chartData.data;
                const ds = this.charts.watermarkUsageChart.data.datasets[0];
                if (effectiveType === 'bar') {
                    ds.backgroundColor = 'rgba(34, 197, 94, 0.8)';
                    ds.borderColor = 'rgba(34, 197, 94, 1)';
                    ds.borderWidth = 1;
                    ds.fill = false;
                    ds.tension = 0;
                } else {
                    ds.backgroundColor = 'rgba(99, 102, 241, 0.2)';
                    ds.borderColor = 'rgba(99, 102, 241, 1)';
                    ds.borderWidth = 2;
                    ds.fill = true;
                    ds.tension = 0.3;
                }
                this.charts.watermarkUsageChart.update();
                return;
            }

            // Different colors for different chart types
            const colors = chartType === 'bar' ? {
                backgroundColor: 'rgba(34, 197, 94, 0.8)',
                borderColor: 'rgba(34, 197, 94, 1)',
                borderWidth: 1
            } : {
                backgroundColor: 'rgba(99, 102, 241, 0.2)',
                borderColor: 'rgba(99, 102, 241, 1)',
                borderWidth: 2,
                fill: true,
                tension: 0.3
            };

            const effectiveType = (chartType === 'auto') ? ((Array.isArray(chartData.labels) && chartData.labels.length === 1) ? 'bar' : 'line') : chartType;
            this.charts.watermarkUsageChart = new Chart(ctx, {
                type: effectiveType,
                data: {
                    labels: chartData.labels,
                    datasets: [{
                        label: wp.i18n.__('Watermarks Applied', 'ultimate-watermark'),
                        data: chartData.data,
                        ...colors
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            display: false
                        },
                        tooltip: {
                            mode: 'index',
                            intersect: false,
                        }
                    },
                    scales: {
                        x: {
                            grid: {
                                display: false
                            }
                        },
                        y: {
                            beginAtZero: true,
                            ticks: {
                                precision: 0
                            }
                        }
                    }
                }
            });
        },

        renderImageProtectionChart: function(chartData) {
            const ctx = document.getElementById('protection-chart');
            if (!ctx) return;

            if (this.charts.imageProtectionChart) {
                this.charts.imageProtectionChart.data.labels = ['Protected', 'Unprotected'];
                this.charts.imageProtectionChart.data.datasets[0].data = [chartData.protected, chartData.unprotected];
                this.charts.imageProtectionChart.update();
                return;
            }

            this.charts.imageProtectionChart = new Chart(ctx, {
                type: 'doughnut',
                data: {
                    labels: ['Protected', 'Unprotected'],
                    datasets: [{
                        data: [chartData.protected, chartData.unprotected],
                        backgroundColor: ['#3b82f6', '#ef4444'], // Blue for protected, Red for unprotected (matching legend)
                        borderColor: ['#ffffff', '#ffffff'],
                        borderWidth: 2
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            display: false,
                        },
                        tooltip: {
                            callbacks: {
                                label: function(tooltipItem) {
                                    return tooltipItem.label + ': ' + tooltipItem.raw;
                                }
                            }
                        }
                    }
                }
            });
        },

        renderTemplatePerformanceChart: function(chartData) {
            const ctx = document.getElementById('templates-chart');
            if (!ctx) return;

            if (this.charts.templatePerformanceChart) {
                this.charts.templatePerformanceChart.data.labels = chartData.labels;
                this.charts.templatePerformanceChart.data.datasets[0].data = chartData.data;
                this.charts.templatePerformanceChart.update();
                return;
            }

            this.charts.templatePerformanceChart = new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: chartData.labels,
                    datasets: [{
                        label: wp.i18n.__('Usage Count', 'ultimate-watermark'),
                        data: chartData.data,
                        backgroundColor: 'rgba(255, 99, 132, 0.8)',
                        borderColor: 'rgba(255, 99, 132, 1)',
                        borderWidth: 1
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            display: false
                        }
                    },
                    scales: {
                        x: {
                            grid: {
                                display: false
                            }
                        },
                        y: {
                            beginAtZero: true,
                            ticks: {
                                precision: 0
                            }
                        }
                    }
                }
            });
        },

        renderImageSizeDistributionChart: function(chartData) {
            const ctx = document.getElementById('sizes-chart');
            if (!ctx) return;

            if (this.charts.imageSizeDistributionChart) {
                this.charts.imageSizeDistributionChart.data.labels = chartData.labels;
                this.charts.imageSizeDistributionChart.data.datasets[0].data = chartData.data;
                this.charts.imageSizeDistributionChart.update();
                return;
            }

            this.charts.imageSizeDistributionChart = new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: chartData.labels,
                    datasets: [{
                        label: wp.i18n.__('Watermarked Images', 'ultimate-watermark'),
                        data: chartData.data,
                        backgroundColor: 'rgba(54, 162, 235, 0.8)',
                        borderColor: 'rgba(54, 162, 235, 1)',
                        borderWidth: 1
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            display: false
                        }
                    },
                    scales: {
                        x: {
                            grid: {
                                display: false
                            }
                        },
                        y: {
                            beginAtZero: true,
                            ticks: {
                                precision: 0
                            }
                        }
                    }
                }
            });
        }
    };

    $(document).ready(function() {
        UltimateWatermarkAnalytics.init();
    });

})(jQuery);