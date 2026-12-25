<script setup lang="ts">
import { formatDate } from '@/lib/format';

export interface LedgerRow {
    id: number; type: string; type_label: string; amount: number; balance_before: number; balance_after: number;
    reason: string; status: string; created_at: string; refundable?: boolean;
}
defineProps<{ rows: LedgerRow[] }>();
defineSlots<{ actions?(props: { row: LedgerRow }): unknown }>();
</script>

<template>
    <div class="overflow-x-auto rounded-xl border">
        <table class="w-full text-sm">
            <thead class="border-b text-left text-xs text-muted-foreground">
                <tr>
                    <th class="px-3 py-2 font-medium">Fecha</th>
                    <th class="px-3 py-2 font-medium">Movimiento</th>
                    <th class="px-3 py-2 text-right font-medium">Créditos</th>
                    <th class="px-3 py-2 text-right font-medium">Saldo anterior</th>
                    <th class="px-3 py-2 text-right font-medium">Saldo posterior</th>
                    <th v-if="$slots.actions" class="px-3 py-2"></th>
                </tr>
            </thead>
            <tbody class="divide-y tabular-nums">
                <tr v-for="r in rows" :key="r.id">
                    <td class="whitespace-nowrap px-3 py-2 text-muted-foreground">{{ formatDate(r.created_at) }}</td>
                    <td class="px-3 py-2">
                        <span class="font-medium">{{ r.type_label }}</span>
                        <span class="block text-xs text-muted-foreground">{{ r.reason }}</span>
                    </td>
                    <td :class="['px-3 py-2 text-right font-semibold', r.amount > 0 ? 'text-emerald-700 dark:text-emerald-400' : '']">
                        {{ r.amount > 0 ? '+' : '−' }}{{ Math.abs(r.amount) }}
                    </td>
                    <td class="px-3 py-2 text-right text-muted-foreground">{{ r.balance_before }}</td>
                    <td class="px-3 py-2 text-right">{{ r.balance_after }}</td>
                    <td v-if="$slots.actions" class="px-3 py-2 text-right"><slot name="actions" :row="r" /></td>
                </tr>
                <tr v-if="!rows.length"><td colspan="6" class="px-3 py-6 text-center text-muted-foreground">Sin movimientos todavía.</td></tr>
            </tbody>
        </table>
    </div>
</template>
