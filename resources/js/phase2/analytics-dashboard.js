/**
 * Arctic Hero Phase 2 — Task 8: Business Analytics Dashboard & SVG Charts Engine
 */

import { fetchPhase2Endpoint, formatCurrency, getRiskTier, notifyToast, RISK_TIERS } from './api-client';

export function registerAnalyticsComponents(Alpine) {
    Alpine.data('ahAnalyticsDashboard', (datasets = {}, initialRange = '30d') => ({
        datasets,
        range: initialRange,
        trendMetric: 'revenue',
        hoveredIndex: 0,
        dataSource: 'sample',
        loading: false,

        formatCurrency,
        getRiskTier,

        init() {
            const series = this.activeData?.daily_series || [];
            this.hoveredIndex = Math.max(0, series.length - 1);
        },

        get activeData() {
            return this.datasets[this.range] || this.datasets['30d'] || Object.values(this.datasets)[0];
        },

        setRange(nextRange) {
            this.range = nextRange;
            const series = this.activeData?.daily_series || [];
            this.hoveredIndex = Math.max(0, series.length - 1);
        },

        tierColor(tierKey) {
            return RISK_TIERS[tierKey]?.color || '#64748b';
        },

        get inspectedPoint() {
            const series = this.activeData?.daily_series || [];
            return series[this.hoveredIndex] || series[series.length - 1] || null;
        },

        get trendMaxValue() {
            const series = this.activeData?.daily_series || [];
            const max = Math.max(
                1,
                ...series.map((item) => Number(this.trendMetric === 'revenue' ? item.revenue : item.bookings) || 0)
            );
            return Math.ceil(max * 1.15);
        },

        get yAxisTicks() {
            const max = this.trendMaxValue;
            const steps = 4;
            return Array.from({ length: steps + 1 }, (_, i) => {
                const ratio = i / steps;
                const val = Math.round(max * (1 - ratio));
                const y = Math.round(24 + ratio * 176);
                const label = this.trendMetric === 'revenue' ? `€${val}` : String(val);
                return { y, label };
            });
        },

        get trendPoints() {
            const series = this.activeData?.daily_series || [];
            if (!series.length) return [];
            const max = this.trendMaxValue;
            const left = 72;
            const right = 602;
            const span = Math.max(1, series.length - 1);

            return series.map((item, idx) => {
                const raw = Number(this.trendMetric === 'revenue' ? item.revenue : item.bookings) || 0;
                const x = series.length === 1 ? (left + right) / 2 : Math.round(left + (idx / span) * (right - left));
                const y = Math.round(200 - (raw / max) * 176);
                return { ...item, x, y, raw };
            });
        },

        get trendLinePath() {
            const pts = this.trendPoints;
            if (!pts.length) return '';
            return pts.map((p, i) => `${i === 0 ? 'M' : 'L'} ${p.x} ${p.y}`).join(' ');
        },

        get trendAreaPath() {
            const pts = this.trendPoints;
            if (!pts.length) return '';
            const first = pts[0];
            const last = pts[pts.length - 1];
            return `${this.trendLinePath} L ${last.x} 200 L ${first.x} 200 Z`;
        },

        get statusTotal() {
            return (this.activeData?.status_mix || []).reduce((sum, item) => sum + Number(item.count || 0), 0);
        },

        get donutSegments() {
            const items = this.activeData?.status_mix || [];
            const total = Math.max(1, this.statusTotal);
            const circumference = 2 * Math.PI * 56;
            let offset = 0;

            return items.map((item) => {
                const fraction = Number(item.count || 0) / total;
                const length = fraction * circumference;
                const seg = {
                    ...item,
                    pct: Math.round(fraction * 100),
                    dashArray: `${length.toFixed(2)} ${(circumference - length).toFixed(2)}`,
                    dashOffset: (-offset).toFixed(2),
                };
                offset += length;
                return seg;
            });
        },

        async syncFromApi() {
            this.loading = true;
            const result = await fetchPhase2Endpoint(
                `/admin/api/analytics?range=${encodeURIComponent(this.range)}`,
                { method: 'GET' },
                this.activeData
            );
            this.dataSource = result.source === 'api' ? 'api' : 'sample';
            if (result.source === 'api' && result.data) {
                this.datasets[this.range] = result.data;
            }
            this.loading = false;
            notifyToast(
                result.source === 'api'
                    ? `Synced live analytics for ${this.activeData.label}.`
                    : `Analytics refreshed from sample aggregation (${this.activeData.label}).`
            );
        },

        exportCsv() {
            const rows = [
                ['Period', 'Bookings', 'Completed', 'Revenue (EUR)', 'Avg ML Risk Score'],
                ...(this.activeData?.daily_series || []).map((row) => [
                    row.date,
                    row.bookings,
                    row.completed,
                    Number(row.revenue).toFixed(2),
                    row.avg_risk,
                ]),
            ];
            const csv = rows.map((cols) => cols.map((cell) => `"${String(cell).replace(/"/g, '""')}"`).join(',')).join('\n');
            const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
            const url = URL.createObjectURL(blob);
            const link = document.createElement('a');
            link.href = url;
            link.download = `arctic-hero-analytics-${this.range}.csv`;
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
            URL.revokeObjectURL(url);
            notifyToast(`Exported arctic-hero-analytics-${this.range}.csv`);
        },
    }));
}
