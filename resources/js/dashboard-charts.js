import * as d3 from 'd3';
import { isDarkMode } from './theme';

/**
 * Outcomes stacked in this order; a day's bar shows how its results split.
 */
const TREND_SERIES = [
    { key: 'passed', label: 'Passed', color: '#10b981' },
    { key: 'failed', label: 'Failed', color: '#f43f5e' },
    { key: 'blocked', label: 'Blocked', color: '#f59e0b' },
    { key: 'skipped', label: 'Skipped', color: '#64748b' },
];

const SEVERITY_COLORS = {
    blocker: '#be123c',
    critical: '#f43f5e',
    major: '#f97316',
    minor: '#0ea5e9',
    trivial: '#64748b',
};

const payloadElement = document.getElementById('dashboard-chart-data');
const trendTarget = document.querySelector('[data-chart="results-trend"]');
const severityTarget = document.querySelector('[data-chart="defects-by-severity"]');

let dashboardUrl = window.location.href;

/**
 * Navigates to the dashboard with a drill-down filter applied. The server
 * validates the values again, so this only builds the link.
 */
function navigateTo(params, hash = '') {
    const url = new URL(dashboardUrl, window.location.origin);

    for (const [key, value] of Object.entries(params)) {
        url.searchParams.set(key, value);
    }

    url.hash = hash;
    window.location.assign(url.toString());
}

if (payloadElement && (trendTarget || severityTarget)) {
    let payload = {};

    try {
        payload = JSON.parse(payloadElement.textContent);
    } catch (error) {
        console.error('Dashboard chart data could not be parsed.', error);
    }

    dashboardUrl = payload.dashboardUrl ?? dashboardUrl;

    const render = () => {
        if (trendTarget) {
            renderTrend(trendTarget, payload.resultsTrend ?? []);
        }

        if (severityTarget) {
            renderSeverity(severityTarget, payload.defectsBySeverity ?? []);
        }
    };

    render();

    // The theme toggle flips a class on <html>; re-render so axis and label
    // colors follow the new palette.
    new MutationObserver(render).observe(document.documentElement, {
        attributes: true,
        attributeFilter: ['class'],
    });
}

/**
 * Stacked bars: one column per day, split by recorded outcome status.
 */
function renderTrend(target, rows) {
    target.replaceChildren();

    if (rows.length === 0) {
        return;
    }

    const width = 560;
    const height = 250;
    const margin = { top: 12, right: 8, bottom: 30, left: 34 };
    const innerWidth = width - margin.left - margin.right;
    const innerHeight = height - margin.top - margin.bottom;
    const dark = isDarkMode();
    const gridColor = dark ? '#334155' : '#e2e8f0';
    const textColor = dark ? '#94a3b8' : '#64748b';

    const svg = d3
        .select(target)
        .append('svg')
        .attr('viewBox', `0 0 ${width} ${height}`)
        .attr('preserveAspectRatio', 'xMidYMid meet')
        .attr('class', 'h-full w-full')
        .attr('role', 'group')
        .attr('aria-label', 'Stacked bar chart of passed, failed, blocked and skipped test results recorded each day over the last seven days.');

    const chart = svg.append('g').attr('transform', `translate(${margin.left},${margin.top})`);

    const x = d3
        .scaleBand()
        .domain(rows.map((row) => row.date))
        .range([0, innerWidth])
        .padding(0.3);

    const totals = rows.map((row) =>
        TREND_SERIES.reduce((sum, series) => sum + (row[series.key] ?? 0), 0),
    );
    const y = d3
        .scaleLinear()
        .domain([0, Math.max(1, d3.max(totals))])
        .nice()
        .range([innerHeight, 0]);
    const ticks = y.ticks(Math.min(4, y.domain()[1])).filter(Number.isInteger);

    chart
        .append('g')
        .selectAll('line')
        .data(ticks)
        .join('line')
        .attr('x1', 0)
        .attr('x2', innerWidth)
        .attr('y1', (tick) => y(tick))
        .attr('y2', (tick) => y(tick))
        .attr('stroke', gridColor)
        .attr('stroke-dasharray', '3 4');

    const color = d3
        .scaleOrdinal()
        .domain(TREND_SERIES.map((series) => series.key))
        .range(TREND_SERIES.map((series) => series.color));

    const layers = d3.stack().keys(TREND_SERIES.map((series) => series.key))(rows);

    const bars = chart
        .append('g')
        .selectAll('g')
        .data(layers)
        .join('g')
        .attr('fill', (layer) => color(layer.key))
        .selectAll('rect')
        .data((layer) => layer.map((segment) => ({ segment, key: layer.key })))
        .join('rect')
        .attr('x', ({ segment }) => x(segment.data.date))
        .attr('width', x.bandwidth())
        .attr('y', ({ segment }) => y(segment[1]))
        .attr('height', ({ segment }) => Math.max(0, y(segment[0]) - y(segment[1])))
        .attr('tabindex', ({ segment }) => (segment[1] > segment[0] ? 0 : null))
        .attr('role', 'button')
        .attr('aria-label', ({ segment, key }) => {
            const series = TREND_SERIES.find((entry) => entry.key === key);

            return `${segment.data.label}, ${series?.label ?? key}: ${segment.data[key] ?? 0} results. Activate to filter results for this day.`;
        })
        .style('cursor', 'pointer')
        .on('click', (event, { segment, key }) => navigateTo({ day: segment.data.date, status: key }, 'dashboard-day-results-heading'))
        .on('keydown', (event, { segment, key }) => {
            if (event.key === 'Enter' || event.key === ' ') {
                event.preventDefault();
                navigateTo({ day: segment.data.date, status: key }, 'dashboard-day-results-heading');
            }
        });

    bars.append('title').text(({ segment, key }) => {
        const series = TREND_SERIES.find((entry) => entry.key === key);

        return `${segment.data.label} — ${series?.label ?? key}: ${segment.data[key] ?? 0}`;
    });

    chart
        .append('g')
        .selectAll('text')
        .data(ticks)
        .join('text')
        .attr('x', -8)
        .attr('y', (tick) => y(tick))
        .attr('text-anchor', 'end')
        .attr('dominant-baseline', 'middle')
        .attr('font-size', 11)
        .attr('fill', textColor)
        .text((tick) => tick);

    chart
        .append('g')
        .selectAll('text')
        .data(rows)
        .join('text')
        .attr('x', (row) => x(row.date) + x.bandwidth() / 2)
        .attr('y', innerHeight + 18)
        .attr('text-anchor', 'middle')
        .attr('font-size', 11)
        .attr('fill', textColor)
        .text((row) => row.label)
        .attr('tabindex', 0)
        .attr('role', 'button')
        .attr('aria-label', (row) => `Show results recorded on ${row.label}`)
        .style('cursor', 'pointer')
        .on('click', (event, row) => navigateTo({ day: row.date }, 'dashboard-day-results-heading'))
        .on('keydown', (event, row) => {
            if (event.key === 'Enter' || event.key === ' ') {
                event.preventDefault();
                navigateTo({ day: row.date }, 'dashboard-day-results-heading');
            }
        });
}

/**
 * Horizontal bars: unresolved defects per severity, most severe first.
 */
function renderSeverity(target, rows) {
    target.replaceChildren();

    if (rows.length === 0) {
        return;
    }

    const width = 560;
    const height = 250;
    const margin = { top: 4, right: 44, bottom: 4, left: 74 };
    const innerWidth = width - margin.left - margin.right;
    const innerHeight = height - margin.top - margin.bottom;
    const dark = isDarkMode();
    const labelColor = dark ? '#cbd5e1' : '#475569';
    const countColor = dark ? '#e2e8f0' : '#0f172a';

    const svg = d3
        .select(target)
        .append('svg')
        .attr('viewBox', `0 0 ${width} ${height}`)
        .attr('preserveAspectRatio', 'xMidYMid meet')
        .attr('class', 'h-full w-full')
        .attr('role', 'group')
        .attr('aria-label', 'Horizontal bar chart of unresolved defect counts from blocker down to trivial.');

    const chart = svg.append('g').attr('transform', `translate(${margin.left},${margin.top})`);

    const x = d3
        .scaleLinear()
        .domain([0, Math.max(1, d3.max(rows, (row) => row.count))])
        .nice()
        .range([0, innerWidth]);
    const y = d3
        .scaleBand()
        .domain(rows.map((row) => row.severity))
        .range([0, innerHeight])
        .padding(0.35);

    const bars = chart
        .append('g')
        .selectAll('rect')
        .data(rows)
        .join('rect')
        .attr('x', 0)
        .attr('y', (row) => y(row.severity))
        .attr('width', (row) => x(row.count))
        .attr('height', y.bandwidth())
        .attr('rx', 3)
        .attr('fill', (row) => SEVERITY_COLORS[row.severity] ?? '#64748b')
        .attr('tabindex', 0)
        .attr('role', 'button')
        .attr('aria-label', (row) => `${row.label}: ${row.count} unresolved. Activate to filter the open defects list.`)
        .style('cursor', 'pointer')
        .on('click', (event, row) => navigateTo({ severity: row.severity }, 'dashboard-defects-heading'))
        .on('keydown', (event, row) => {
            if (event.key === 'Enter' || event.key === ' ') {
                event.preventDefault();
                navigateTo({ severity: row.severity }, 'dashboard-defects-heading');
            }
        });

    bars.append('title').text((row) => `${row.label}: ${row.count} unresolved`);

    chart
        .append('g')
        .selectAll('text')
        .data(rows)
        .join('text')
        .attr('x', -10)
        .attr('y', (row) => y(row.severity) + y.bandwidth() / 2)
        .attr('text-anchor', 'end')
        .attr('dominant-baseline', 'middle')
        .attr('font-size', 11)
        .attr('fill', labelColor)
        .text((row) => row.label);

    chart
        .append('g')
        .selectAll('text')
        .data(rows)
        .join('text')
        .attr('x', (row) => x(row.count) + 8)
        .attr('y', (row) => y(row.severity) + y.bandwidth() / 2)
        .attr('text-anchor', 'start')
        .attr('dominant-baseline', 'middle')
        .attr('font-size', 11)
        .attr('font-weight', 600)
        .attr('fill', countColor)
        .text((row) => row.count);
}
