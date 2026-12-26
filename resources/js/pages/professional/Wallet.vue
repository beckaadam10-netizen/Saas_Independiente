<script setup lang="ts">
import LedgerTable, { type LedgerRow } from '@/components/LedgerTable.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { formatBs } from '@/lib/format';
import { Button } from '@/components/ui/button';
import { Head, Link } from '@inertiajs/vue3';
import { Coins } from 'lucide-vue-next';

defineProps<{
    balance: number;
    creditValueBs: string;
    tariffs: { code: string; name: string; credits: number }[];
    transactions: { data: LedgerRow[] };
}>();
</script>

<template>
    <Head title="Mi billetera" />
    <AppLayout :breadcrumbs="[{ title: 'Billetera', href: '/profesional/billetera' }]">
        <div class="mx-auto flex w-full max-w-4xl flex-col gap-6 p-4">
            <section class="relative flex flex-wrap items-center gap-4 overflow-hidden rounded-2xl bg-gradient-to-br from-emerald-500 via-teal-600 to-indigo-600 p-6 text-white shadow-lg shadow-emerald-600/20">
                <div aria-hidden="true" class="absolute -right-10 -top-16 size-56 rounded-full bg-white/10 blur-2xl"></div>
                <span class="relative grid size-14 place-items-center rounded-2xl bg-white/15 ring-1 ring-white/25"><Coins class="size-7" /></span>
                <div class="relative flex-1">
                    <p class="text-sm text-emerald-50">Saldo disponible</p>
                    <p class="text-3xl font-bold tabular-nums">{{ balance }} {{ balance === 1 ? 'crédito' : 'créditos' }}</p>
                    <p class="text-xs text-emerald-50/90">1 crédito = {{ formatBs(creditValueBs) }} · Los créditos no vencen y no son transferibles ni retirables.</p>
                </div>
                <Button as-child class="relative bg-white text-emerald-700 hover:bg-emerald-50"><Link :href="route('professional.recharges')">Recargar créditos</Link></Button>
            </section>

            <section class="space-y-2">
                <h2 class="font-semibold">Tarifas vigentes</h2>
                <ul class="grid gap-2 sm:grid-cols-2">
                    <li v-for="t in tariffs" :key="t.code" class="flex items-center justify-between rounded-lg border px-3 py-2 text-sm">
                        <span>{{ t.name }}</span>
                        <span class="font-semibold">{{ t.credits }} créd.</span>
                    </li>
                </ul>
                <p class="text-xs text-muted-foreground">Publicar, recibir solicitudes y enviar ofertas es gratis. Solo se descuentan créditos al confirmar una contratación o al comprar una promoción.</p>
            </section>

            <section class="space-y-2">
                <h2 class="font-semibold">Movimientos</h2>
                <LedgerTable :rows="transactions.data" />
            </section>
        </div>
    </AppLayout>
</template>
