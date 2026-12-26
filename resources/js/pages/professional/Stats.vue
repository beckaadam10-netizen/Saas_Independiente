<script setup lang="ts">
import PageHeader from '@/components/PageHeader.vue';
import { ChartColumn as PageIcon } from 'lucide-vue-next';
import ChartCard from '@/components/ChartCard.vue';
import EChart from '@/components/EChart.vue';
import { Button } from '@/components/ui/button';
import { shortMonth, useChartTheme } from '@/composables/useChartTheme';
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { Crown } from 'lucide-vue-next';
import { computed } from 'vue';

const props = defineProps<{
    basic: { offers_sent: number; hirings: number; completed: number; rating: { avg: number | null; count: number } };
    advanced: { win_rate: number | null; credits_spent: number; monthly: { month: string; offers: number; hirings: number }[] } | null;
}>();
const { barLine } = useChartTheme();
const option = computed(() =>
    props.advanced
        ? barLine(props.advanced.monthly.map((m) => shortMonth(m.month)), [
              { name: 'Ofertas', data: props.advanced.monthly.map((m) => m.offers) },
              { name: 'Contrataciones', data: props.advanced.monthly.map((m) => m.hirings), slot: 2 },
          ])
        : {},
);
</script>

<template>
    <Head title="Estadísticas" />
    <AppLayout :breadcrumbs="[{ title: 'Estadísticas', href: '/profesional/estadisticas' }]">
        <div class="mx-auto flex w-full max-w-4xl flex-col gap-6 p-4">
            <PageHeader :icon="PageIcon" tone="indigo">Mis estadísticas</PageHeader>
            <section class="grid gap-3 sm:grid-cols-4">
                <div class="rounded-xl border p-4"><p class="text-sm text-muted-foreground">Ofertas enviadas</p><p class="mt-1 text-2xl font-semibold">{{ basic.offers_sent }}</p></div>
                <div class="rounded-xl border p-4"><p class="text-sm text-muted-foreground">Contrataciones</p><p class="mt-1 text-2xl font-semibold">{{ basic.hirings }}</p></div>
                <div class="rounded-xl border p-4"><p class="text-sm text-muted-foreground">Completadas</p><p class="mt-1 text-2xl font-semibold">{{ basic.completed }}</p></div>
                <div class="rounded-xl border p-4">
                    <p class="text-sm text-muted-foreground">Calificación</p>
                    <p class="mt-1 text-2xl font-semibold">{{ basic.rating.avg !== null ? `★ ${String(basic.rating.avg).replace('.', ',')}` : '—' }}</p>
                    <p class="text-xs text-muted-foreground">{{ basic.rating.count }} opiniones</p>
                </div>
            </section>

            <template v-if="advanced">
                <section class="grid gap-3 sm:grid-cols-2">
                    <div class="rounded-xl border p-4"><p class="text-sm text-muted-foreground">Tasa de éxito</p><p class="mt-1 text-2xl font-semibold">{{ advanced.win_rate !== null ? `${String(advanced.win_rate).replace('.', ',')}%` : '—' }}</p><p class="text-xs text-muted-foreground">Contrataciones sobre ofertas enviadas</p></div>
                    <div class="rounded-xl border p-4"><p class="text-sm text-muted-foreground">Créditos invertidos</p><p class="mt-1 text-2xl font-semibold">{{ advanced.credits_spent }}</p><p class="text-xs text-muted-foreground">Contrataciones y promociones, descontadas las devoluciones</p></div>
                </section>
                <ChartCard title="Ofertas y contrataciones" subtitle="Últimos 12 meses">
                    <div class="h-64"><EChart :option="option" label="Barras de ofertas y contrataciones por mes" /></div>
                    <template #table>
                        <table class="w-full text-sm tabular-nums">
                            <thead class="text-left text-xs text-muted-foreground"><tr><th>Mes</th><th class="text-right">Ofertas</th><th class="text-right">Contrataciones</th></tr></thead>
                            <tbody class="divide-y"><tr v-for="m in advanced.monthly" :key="m.month"><td class="py-1">{{ m.month }}</td><td class="text-right">{{ m.offers }}</td><td class="text-right">{{ m.hirings }}</td></tr></tbody>
                        </table>
                    </template>
                </ChartCard>
            </template>
            <section v-else class="flex flex-wrap items-center gap-3 rounded-xl border border-dashed p-4 text-sm">
                <Crown class="h-5 w-5 text-amber-500" />
                <p class="flex-1">Las estadísticas completas (evolución mensual, tasa de éxito y créditos invertidos) son parte del plan Premium.</p>
                <Button as-child size="sm" variant="outline"><Link :href="route('professional.premium')">Ver Premium</Link></Button>
            </section>
        </div>
    </AppLayout>
</template>
