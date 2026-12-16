let styleRef;
const rootStyle = () => styleRef || (styleRef = getComputedStyle(document.documentElement));
const withDefault = (def, caller) => (caller === false ? false : { ...def, ...(caller ?? {}) });

export function prefersReducedChartMotion() {
    return globalThis.matchMedia?.('(prefers-reduced-motion: reduce)')?.matches ?? false;
}

const persianNumber = new Intl.NumberFormat('fa-IR', { maximumFractionDigits: 16 });

export function persianChartTooltip(context) {
    const doughnut = context.chart.config.type === 'doughnut';
    const label = doughnut ? context.label : context.dataset.label;
    const value = typeof context.raw === 'number' ? persianNumber.format(context.raw) : context.formattedValue;

    return label ? `${label}: ${value}` : value;
}

export default function chartBuilderMixin() {
    return {
        getCssVar(name, style = rootStyle()) {
            return style.getPropertyValue(name).trim();
        },

        resolveColor(value, style = rootStyle()) {
            if (typeof value === 'string' && value.startsWith('var(--')) {
                return this.getCssVar(value.slice(4, -1), style);
            }
            return Array.isArray(value) ? value.map(v => this.resolveColor(v, style)) : value;
        },

        buildOptions(config, respectReducedMotion = false) {
            const style = rootStyle();
            const textColor = this.getCssVar('--md-sys-color-on-surface-variant', style);
            const gridColor = this.getCssVar('--md-sys-color-outline-variant', style);
            const font = this.getCssVar('--font-sans', style);
            if (font && window.Chart?.defaults?.font) window.Chart.defaults.font.family = font;
            const opts = config.options ?? {};

            const scales = {};
            for (const axis in opts.scales) {
                const scale = opts.scales[axis];
                const ticks = withDefault({ color: textColor }, scale.ticks);
                if (ticks && ticks.suffix) {
                    const { suffix } = ticks;
                    delete ticks.suffix;
                    ticks.callback ??= function (value, index, entries) {
                        const label = window.Chart.Ticks.formatters.numeric.call(this, value, index, entries);
                        return label === '' ? '' : `${label}${suffix}`;
                    };
                }
                scales[axis] = { ...scale, ticks, grid: withDefault({ color: gridColor }, scale.grid) };
            }

            const plugins = opts.plugins;
            const legend = plugins?.legend;
            const tooltip = withDefault({ rtl: true }, plugins?.tooltip);
            if (tooltip && opts.locale === 'fa-IR') {
                tooltip.callbacks = { label: persianChartTooltip, ...tooltip.callbacks };
            }

            return {
                ...opts,
                responsive: true,
                maintainAspectRatio: false,
                animation: respectReducedMotion && prefersReducedChartMotion()
                    ? false
                    : withDefault({ duration: 700, easing: 'easeOutQuad' }, opts.animation),
                scales,
                plugins: {
                    ...plugins,
                    legend: { ...legend, labels: { ...legend?.labels, color: textColor } },
                    tooltip,
                },
            };
        },

        buildData(data) {
            const style = rootStyle();
            return {
                ...data,
                datasets: (data.datasets ?? []).map(ds => ({
                    ...ds,
                    backgroundColor: this.resolveColor(ds.backgroundColor, style),
                    borderColor: this.resolveColor(ds.borderColor, style),
                })),
            };
        },
    };
}
