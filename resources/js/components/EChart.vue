<script setup lang="ts">
import { BarChart, LineChart } from 'echarts/charts';
import { AriaComponent, GridComponent, LegendComponent, TooltipComponent } from 'echarts/components';
import * as echarts from 'echarts/core';
import type { EChartsCoreOption } from 'echarts/core';
import { SVGRenderer } from 'echarts/renderers';
import { onBeforeUnmount, onMounted, ref, watch } from 'vue';

echarts.use([BarChart, LineChart, GridComponent, TooltipComponent, LegendComponent, AriaComponent, SVGRenderer]);

const props = defineProps<{ option: EChartsCoreOption; label: string }>();
const el = ref<HTMLDivElement | null>(null);
let chart: echarts.ECharts | undefined;
let resizer: ResizeObserver | undefined;

onMounted(() => {
    if (!el.value) return;
    chart = echarts.init(el.value, undefined, { renderer: 'svg' });
    chart.setOption(props.option);
    resizer = new ResizeObserver(() => chart?.resize());
    resizer.observe(el.value);
});
watch(() => props.option, (o) => chart?.setOption(o, { notMerge: true }), { deep: true });
onBeforeUnmount(() => {
    resizer?.disconnect();
    chart?.dispose();
});
</script>

<template>
    <div ref="el" role="img" :aria-label="label" class="h-full w-full" />
</template>
