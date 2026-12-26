<script setup lang="ts">
import PageHeader from '@/components/PageHeader.vue';
import { ChartColumn as PageIcon } from 'lucide-vue-next';
import ChartCard from '@/components/ChartCard.vue';
import EChart from '@/components/EChart.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { shortMonth, useChartTheme } from '@/composables/useChartTheme';
import AppLayout from '@/layouts/AppLayout.vue';
import { formatBs } from '@/lib/format';
import { Head, router } from '@inertiajs/vue3';
import { computed, reactive } from 'vue';

interface Revenue { month: string; recharges: string; premium: string; total: string }
interface Credits { month: string; issued: number; consumed: number; recharge: number; promotional_credit: number; refund: number; hiring_charge: number; promotion_charge: number }
const props = defineProps<{
    period: { from: string; to: string };
    revenue: Revenue[];
    credits: Credits[];
    outstanding: { credits: number; value_bs: string; credit_value_bs: string };
    funnel: { stage: string; count: number }[];
    activity: { month: string; requests: number; hirings: number }[];
    categories: { name: string; requests: number; hirings: number }[];
    users: { new_clients: number; new_professionals: number; active_premium: number };
}>();

const { barLine } = useChartTheme();
const period = reactive({ ...props.period });
const apply = () => router.get(route('admin.reports'), period, { preserveScroll: true, replace: true });
const csvUrl = computed(() => route('admin.reports.financial_csv', props.period));

const labels = computed(() => props.revenue.map((r) => shortMonth(r.month)));
const totalRevenue = computed(() => props.revenue.reduce((s, r) => s + Number(r.total), 0));
const bsAxis = (v: number) => `Bs ${new Intl.NumberFormat('es-BO', { notation: 'compact' }).format(v)}`;

const revenueOption = computed(() => barLine(labels.value, [
    { name: 'Recargas', data: props.revenue.map((r) => Number(r.recharges)) },
    { name: 'Premium', data: props.revenue.map((r) => Number(r.premium)), slot: 2 },
], bsAxis));
const creditsOption = computed(() => barLine(labels.value, [
    { name: 'Emitidos', data: props.credits.map((c) => c.issued) },
    { name: 'Consumidos', data: props.credits.map((c) => c.consumed), slot: 2 },
]));
const activityOption = computed(() => barLine(props.activity.map((a) => shortMonth(a.month)), [
    { name: 'Solicitudes', data: props.activity.map((a) => a.requests) },
    { name: 'Contrataciones', data: props.activity.map((a) => a.hirings), slot: 2 },
]));
const pct = (n: number) => (props.funnel[0]?.count ? `${Math.round((n * 100) / props.funnel[0].count)}%` : '—');
const noRevenue = computed(() => props.revenue.every((r) => Number(r.total) === 0));
</script>

<template>
    <Head title="Reportes" />
    <AppLayout :breadcrumbs="[{ title: 'Administración', href: '/admin' }, { title: 'Reportes', href: '/admin/reportes' }]">
        <div class="flex flex-1 flex-col gap-6 p-4">
            <div class="flex flex-wrap items-end gap-2">
                <PageHeader :icon="PageIcon" tone="indigo" class="mr-auto">Reportes</PageHeader>
                <label class="grid gap-1 text-xs">Desde<Input v-model="period.from" type="month" class="h-9 w-40" /></label>
                <label class="grid gap-1 text-xs">Hasta<Input v-model="period.to" type="month" class="h-9 w-40" /></label>
                <Button variant="outline" @click="apply">Aplicar</Button>
                <Button as-child variant="outline"><a :href="csvUrl">Exportar CSV</a></Button>
            </div>

            <section class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                <div class="rounded-xl border bg-muted/40 p-4">
                    <p class="text-sm text-muted-foreground">Ingresos del período</p>
                    <p class="mt-1 text-2xl font-semibold">{{ formatBs(totalRevenue) }}</p>
                    <p class="text-xs text-muted-foreground">Pagos aprobados de recargas y Premium</p>
                </div>
                <div class="rounded-xl border p-4">
                    <p class="text-sm text-muted-foreground">Créditos en circulación</p>
                    <p class="mt-1 text-2xl font-semibold">{{ outstanding.credits }}</p>
                    <p class="text-xs text-muted-foreground">≈ {{ formatBs(outstanding.value_bs) }} al valor vigente · incluye créditos promocionales (no cobrados)</p>
                </div>
                <div class="rounded-xl border p-4">
                    <p class="text-sm text-muted-foreground">Premium activos</p>
                    <p class="mt-1 text-2xl font-semibold">{{ users.active_premium }}</p>
                </div>
                <div class="rounded-xl border p-4">
                    <p class="text-sm text-muted-foreground">Nuevos usuarios</p>
                    <p class="mt-1 text-2xl font-semibold">{{ users.new_clients + users.new_professionals }}</p>
                    <p class="text-xs text-muted-foreground">{{ users.new_clients }} clientes · {{ users.new_professionals }} profesionales</p>
                </div>
            </section>

            <div class="grid gap-4 lg:grid-cols-2">
                <ChartCard title="Ingresos por mes" subtitle="Bs, pagos aprobados" :empty="noRevenue">
                    <div class="h-64"><EChart :option="revenueOption" label="Barras de ingresos mensuales por recargas y Premium" /></div>
                    <template #table>
                        <table class="w-full text-sm tabular-nums">
                            <thead class="text-left text-xs text-muted-foreground"><tr><th>Mes</th><th class="text-right">Recargas</th><th class="text-right">Premium</th><th class="text-right">Total</th></tr></thead>
                            <tbody class="divide-y"><tr v-for="r in revenue" :key="r.month"><td class="py-1">{{ r.month }}</td><td class="text-right">{{ formatBs(r.recharges) }}</td><td class="text-right">{{ formatBs(r.premium) }}</td><td class="text-right">{{ formatBs(r.total) }}</td></tr></tbody>
                        </table>
                    </template>
                </ChartCard>

                <ChartCard title="Créditos emitidos y consumidos" subtitle="Emitidos: recargas, promocionales y devoluciones · Consumidos: contrataciones y promociones">
                    <div class="h-64"><EChart :option="creditsOption" label="Barras de créditos emitidos y consumidos por mes" /></div>
                    <template #table>
                        <table class="w-full text-sm tabular-nums">
                            <thead class="text-left text-xs text-muted-foreground"><tr><th>Mes</th><th class="text-right">Recargas</th><th class="text-right">Promoc.</th><th class="text-right">Devol.</th><th class="text-right">Contrat.</th><th class="text-right">Promos</th></tr></thead>
                            <tbody class="divide-y"><tr v-for="c in credits" :key="c.month"><td class="py-1">{{ c.month }}</td><td class="text-right">{{ c.recharge }}</td><td class="text-right">{{ c.promotional_credit }}</td><td class="text-right">{{ c.refund }}</td><td class="text-right">{{ -c.hiring_charge }}</td><td class="text-right">{{ -c.promotion_charge }}</td></tr></tbody>
                        </table>
                    </template>
                </ChartCard>

                <ChartCard title="Solicitudes y contrataciones" subtitle="Por mes">
                    <div class="h-64"><EChart :option="activityOption" label="Barras de solicitudes y contrataciones por mes" /></div>
                    <template #table>
                        <table class="w-full text-sm tabular-nums">
                            <thead class="text-left text-xs text-muted-foreground"><tr><th>Mes</th><th class="text-right">Solicitudes</th><th class="text-right">Contrataciones</th></tr></thead>
                            <tbody class="divide-y"><tr v-for="a in activity" :key="a.month"><td class="py-1">{{ a.month }}</td><td class="text-right">{{ a.requests }}</td><td class="text-right">{{ a.hirings }}</td></tr></tbody>
                        </table>
                    </template>
                </ChartCard>

                <section class="rounded-xl border p-4">
                    <h2 class="font-semibold">Embudo de contratación</h2>
                    <ul class="mt-3 space-y-2">
                        <li v-for="f in funnel" :key="f.stage" class="text-sm">
                            <div class="flex justify-between"><span>{{ f.stage }}</span><span class="tabular-nums">{{ f.count }} · {{ pct(f.count) }}</span></div>
                            <div class="mt-1 h-2 rounded-full bg-muted"><div class="h-full rounded-full bg-[#257de0] dark:bg-[#338ced]" :style="{ width: funnel[0]?.count ? `${(f.count * 100) / funnel[0].count}%` : '0%' }" /></div>
                        </li>
                    </ul>
                    <h2 class="mt-6 font-semibold">Categorías con más demanda</h2>
                    <table class="mt-2 w-full text-sm tabular-nums">
                        <thead class="text-left text-xs text-muted-foreground"><tr><th>Categoría</th><th class="text-right">Solicitudes</th><th class="text-right">Contratadas</th></tr></thead>
                        <tbody class="divide-y"><tr v-for="c in categories" :key="c.name"><td class="py-1">{{ c.name }}</td><td class="text-right">{{ c.requests }}</td><td class="text-right">{{ c.hirings }}</td></tr></tbody>
                    </table>
                    <p v-if="!categories.length" class="mt-2 text-sm text-muted-foreground">Sin solicitudes en el período.</p>
                </section>
            </div>
            <p class="text-xs text-muted-foreground">
                Todas las cifras se calculan desde los registros. Metaline no registra ni cobra el precio de los servicios entre clientes y profesionales. El valor de los créditos en circulación es referencial (valor vigente de {{ formatBs(outstanding.credit_value_bs) }} por crédito).
            </p>
        </div>
    </AppLayout>
</template>
