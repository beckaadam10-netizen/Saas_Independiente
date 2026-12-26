<script setup lang="ts">
import PageHeader from '@/components/PageHeader.vue';
import { Wallet as PageIcon } from 'lucide-vue-next';
import InputError from '@/components/InputError.vue';
import LedgerTable, { type LedgerRow } from '@/components/LedgerTable.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, router, useForm } from '@inertiajs/vue3';

const props = defineProps<{
    professional: { id: number; name: string; email: string };
    balance: number;
    transactions: { data: LedgerRow[] };
}>();

const form = useForm({ type: 'promotional_credit', credits: 0, reason: '', idempotency_key: crypto.randomUUID() });
function submit() {
    if (!confirm(`¿Registrar ${form.credits} créditos para ${props.professional.name}?`)) return;
    form.post(route('admin.wallets.adjust', props.professional.id), {
        preserveScroll: true,
        onSuccess: () => {
            form.reset();
            form.idempotency_key = crypto.randomUUID(); // nueva clave para el próximo movimiento
        },
    });
}
function refund(row: LedgerRow) {
    const reason = prompt('Motivo de la devolución');
    if (reason) router.post(route('admin.transactions.refund', row.id), { reason }, { preserveScroll: true });
}
</script>

<template>
    <Head :title="`Billetera de ${professional.name}`" />
    <AppLayout :breadcrumbs="[{ title: 'Billeteras', href: '/admin/billeteras' }, { title: professional.name, href: '#' }]">
        <div class="mx-auto flex w-full max-w-5xl flex-col gap-5 p-4">
            <div>
                <PageHeader :icon="PageIcon" tone="emerald">{{ professional.name }}</PageHeader>
                <p class="text-sm text-muted-foreground">{{ professional.email }} · Saldo: <strong>{{ balance }} créditos</strong></p>
            </div>

            <form class="grid gap-3 rounded-xl border p-4 sm:grid-cols-[14rem_8rem_1fr_auto] sm:items-start" @submit.prevent="submit">
                <select v-model="form.type" class="h-10 rounded-md border border-input bg-background px-3 text-sm" aria-label="Tipo">
                    <option value="promotional_credit">Créditos promocionales (+)</option>
                    <option value="administrative_adjustment">Ajuste administrativo (±)</option>
                </select>
                <Input v-model.number="form.credits" type="number" aria-label="Créditos (negativo para descontar)" />
                <div>
                    <Input v-model="form.reason" placeholder="Motivo (obligatorio)" maxlength="255" />
                    <InputError :message="form.errors.credits || form.errors.reason" />
                </div>
                <Button :disabled="form.processing || !form.credits">Registrar</Button>
            </form>
            <p class="-mt-3 text-xs text-muted-foreground">Cada movimiento queda en el libro y en la auditoría con tu usuario. Los movimientos no se editan ni se borran.</p>

            <LedgerTable :rows="transactions.data">
                <template #actions="{ row }">
                    <Button v-if="row.refundable" variant="outline" size="sm" @click="refund(row)">Devolver</Button>
                </template>
            </LedgerTable>
        </div>
    </AppLayout>
</template>
