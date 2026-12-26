import { computed, onBeforeUnmount, onMounted, ref } from 'vue';

// Paleta validada (guía de visualización): slots 1 y 2; modo oscuro con sus propios tonos.
const LIGHT = { series1: '#257de0', series2: '#f47230', text: '#191919', muted: '#666666', grid: '#e7e7e7', axis: '#c2c2c2', surface: '#ffffff' };
const DARK = { series1: '#338ced', series2: '#e76624', text: '#efefef', muted: '#9c9c9c', grid: '#303030', axis: '#474747', surface: '#191919' };

export function useChartTheme() {
    const dark = ref(document.documentElement.classList.contains('dark'));
    let observer: MutationObserver | undefined;
    onMounted(() => {
        observer = new MutationObserver(() => (dark.value = document.documentElement.classList.contains('dark')));
        observer.observe(document.documentElement, { attributes: true, attributeFilter: ['class'] });
    });
    onBeforeUnmount(() => observer?.disconnect());

    const theme = computed(() => (dark.value ? DARK : LIGHT));

    /** Opciones base de un gráfico de barras o líneas con eje de categorías (una sola escala Y). */
    function barLine(labels: string[], series: { name: string; data: number[]; type?: 'bar' | 'line'; slot?: 1 | 2 }[], yFormatter?: (v: number) => string) {
        const t = theme.value;
        return {
            aria: { enabled: true },
            grid: { left: 8, right: 12, top: series.length > 1 ? 36 : 16, bottom: 4, containLabel: true },
            legend: series.length > 1 ? { top: 0, left: 0, icon: 'roundRect', itemWidth: 10, itemHeight: 10, textStyle: { color: t.muted } } : undefined,
            tooltip: { trigger: 'axis', backgroundColor: t.surface, borderColor: t.axis, textStyle: { color: t.text, fontSize: 12 }, valueFormatter: yFormatter },
            xAxis: { type: 'category', data: labels, axisLine: { lineStyle: { color: t.axis } }, axisTick: { show: false }, axisLabel: { color: t.muted, fontSize: 11 } },
            yAxis: { type: 'value', minInterval: yFormatter ? undefined : 1, splitLine: { lineStyle: { color: t.grid } }, axisLabel: { color: t.muted, fontSize: 11, formatter: yFormatter } },
            series: series.map((s) => {
                const color = s.slot === 2 ? t.series2 : t.series1;
                return s.type === 'line'
                    ? { name: s.name, type: 'line', data: s.data, lineStyle: { width: 2, color }, itemStyle: { color }, symbol: 'circle', symbolSize: 8, showSymbol: false }
                    : { name: s.name, type: 'bar', data: s.data, itemStyle: { color, borderRadius: [4, 4, 0, 0] }, barMaxWidth: 22, barGap: '10%' };
            }),
        };
    }

    return { theme, barLine };
}

export function shortMonth(ym: string) {
    const [y, m] = ym.split('-').map(Number);
    const label = new Date(y, m - 1, 1).toLocaleDateString('es-BO', { month: 'short' }).replace('.', '');
    return `${label.charAt(0).toUpperCase()}${label.slice(1)} ${String(y).slice(2)}`;
}
