import * as d3 from 'd3';
import { isDarkMode } from './theme';

/**
 * Slice colors mirror the legend rendered by the server, so Blade markup and
 * the canvas can never drift apart visually.
 */
const RESULT_COLORS = {
    passed: '#10b981',
    failed: '#f43f5e',
    blocked: '#f59e0b',
    skipped: '#64748b',
    not_run: '#94a3b8',
};

const payloadElement = document.getElementById('project-chart-data');
const target = document.querySelector('[data-chart="project-results"]');

if (payloadElement && target) {
    let payload = { results: [] };

    try {
        payload = { ...payload, ...JSON.parse(payloadElement.textContent) };
    } catch (error) {
        console.error('Project chart data could not be parsed.', error);
    }

    const render = () => renderResults(target, payload.results ?? []);

    render();

    // The theme toggle flips a class on <html>; re-render so the stroke and
    // center label colors follow the new palette.
    new MutationObserver(render).observe(document.documentElement, {
        attributes: true,
        attributeFilter: ['class'],
    });
}

/**
 * Donut chart: how every recorded result in this project split by outcome.
 */
function renderResults(target, slices) {
    target.replaceChildren();

    const visible = slices.filter((slice) => (slice.count ?? 0) > 0);

    if (visible.length === 0) {
        return;
    }

    const total = d3.sum(visible, (slice) => slice.count);
    const size = 160;
    const radius = size / 2;
    const dark = isDarkMode();
    const strokeColor = dark ? '#0f172a' : '#ffffff';
    const totalColor = dark ? '#e2e8f0' : '#0f172a';
    const captionColor = dark ? '#94a3b8' : '#64748b';

    const svg = d3
        .select(target)
        .append('svg')
        .attr('viewBox', `0 0 ${size} ${size}`)
        .attr('preserveAspectRatio', 'xMidYMid meet')
        .attr('class', 'h-full w-full')
        .attr('role', 'img')
        .attr(
            'aria-label',
            `Donut chart of ${total} recorded ${total === 1 ? 'result' : 'results'} split by outcome.`,
        );

    const chart = svg.append('g').attr('transform', `translate(${radius},${radius})`);

    const pie = d3.pie().value((slice) => slice.count).sort(null);
    const arc = d3
        .arc()
        .innerRadius(radius - 34)
        .outerRadius(radius - 8);

    const percent = (slice) => (total > 0 ? Math.round((slice.count / total) * 100) : 0);

    chart
        .append('g')
        .selectAll('path')
        .data(pie(visible))
        .join('path')
        .attr('d', arc)
        .attr('fill', (slice) => RESULT_COLORS[slice.data.key] ?? RESULT_COLORS.not_run)
        .attr('stroke', strokeColor)
        .attr('stroke-width', 2)
        .append('title')
        .text((slice) => `${slice.data.label}: ${slice.data.count} (${percent(slice.data)}%)`);

    chart
        .append('text')
        .attr('text-anchor', 'middle')
        .attr('dominant-baseline', 'middle')
        .attr('font-size', 24)
        .attr('font-weight', 600)
        .attr('fill', totalColor)
        .text(total);

    chart
        .append('text')
        .attr('text-anchor', 'middle')
        .attr('dy', 18)
        .attr('font-size', 10)
        .attr('fill', captionColor)
        .text(total === 1 ? 'result' : 'results');
}
