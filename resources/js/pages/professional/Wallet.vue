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
            <section class="flex flex-wrap items-center gap-4 rounded-xl border bg-muted/40 p-5">
                <Coins class="h-10 w-10 text-primary" />
                <div class="flex-1">
                    <p class="text-sm text-muted-foreground">Saldo disponible</p>
                    <p class="text-3xl font-semibold">{{ balance }} {{ balance === 1 ? 'crédito' : 'créditos' }}</p>
                    <p class="text-xs text-muted-foreground">1 crédito = {{ formatBs(creditValueBs) }} · Los créditos no vencen y no son transferibles ni retirables.</p>
                </div>
                <Button as-child><Link :href="route('professional.recharges')">Recargar créditos</Link></Button>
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
