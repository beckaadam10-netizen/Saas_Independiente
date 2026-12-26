<script setup lang="ts">
import PageHeader from '@/components/PageHeader.vue';
import { Coins as PageIcon } from 'lucide-vue-next';
import InputError from '@/components/InputError.vue';
import PayWithQrDialog from '@/components/PayWithQrDialog.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/AppLayout.vue';
import { formatBs, formatDate } from '@/lib/format';
import { Head, router, useForm } from '@inertiajs/vue3';
import { Coins, QrCode } from 'lucide-vue-next';
import { computed, ref } from 'vue';

interface Pkg { id: number; name: string; price_bs: string; credits: number }
interface Row {
    id: number; package_name: string; price_bs: string; credits: number; status: string; status_label: string;
    reference: string | null; rejection_reason: string | null; created_at: string; payment_id: number | null;
}
const props = defineProps<{ packages: Pkg[]; instructions: string; qrUrl: string | null; payerCode: string; recharges: Row[] }>();

const form = useForm<{ package_id: number | null }>({ package_id: props.packages[1]?.id ?? props.packages[0]?.id ?? null });
const selected = computed(() => props.packages.find((p) => p.id === form.package_id));
const paying = ref(false);

// "Ya pagué": registra la recarga pendiente; administración la verifica.
const paid = () => form.post(route('professional.recharges.store'), { preserveScroll: true, onSuccess: () => (paying.value = false) });

function cancel(r: Row) {
    if (confirm('¿Cancelar esta recarga?')) router.post(route('professional.recharges.cancel', r.id), {}, { preserveScroll: true });
}
const tone = (s: string) => ({ pending: 'awaiting_professional_confirmation', approved: 'completed', rejected: 'cancelled', cancelled: 'cancelled' })[s] ?? s;
</script>

<template>
    <Head title="Recargar créditos" />
    <AppLayout :breadcrumbs="[{ title: 'Billetera', href: '/profesional/billetera' }, { title: 'Recargar', href: '#' }]">
        <div class="mx-auto flex w-full max-w-3xl flex-col gap-6 p-4">
            <div>
                <PageHeader :icon="PageIcon" tone="amber">Recargar créditos</PageHeader>
                <p class="text-sm text-muted-foreground">Elige un paquete, paga con el QR y avísanos. Los créditos no vencen.</p>
            </div>

            <section class="space-y-3">
                <div class="grid grid-cols-2 gap-3 sm:grid-cols-3">
                    <button
                        v-for="p in packages"
                        :key="p.id"
                        type="button"
                        :class="[
                            'group relative rounded-xl border bg-card p-4 text-left transition',
                            form.package_id === p.id ? 'border-primary ring-2 ring-primary/30 shadow-md shadow-primary/10' : 'hover:-translate-y-0.5 hover:border-primary/40',
                        ]"
                        :aria-pressed="form.package_id === p.id"
                        @click="form.package_id = p.id"
                    >
                        <span :class="['mb-2 grid size-9 place-items-center rounded-lg', form.package_id === p.id ? 'bg-primary text-primary-foreground' : 'bg-amber-100 text-amber-600 dark:bg-amber-500/15 dark:text-amber-300']">
                            <Coins class="size-5" />
                        </span>
                        <span class="block text-2xl font-semibold tabular-nums">{{ p.credits }}</span>
                        <span class="block text-xs text-muted-foreground">créditos</span>
                        <span class="mt-2 block font-medium">{{ formatBs(p.price_bs) }}</span>
                    </button>
                </div>
                <InputError :message="form.errors.package_id" />

                <PayWithQrDialog
                    v-if="selected"
                    v-model:open="paying"
                    :title="`Pagar ${selected.credits} créditos`"
                    :amount-bs="selected.price_bs"
                    :qr-url="qrUrl"
                    :instructions="instructions"
                    :payer-code="payerCode"
                    :processing="form.processing"
                    :error="form.errors.package_id"
                    @paid="paid"
                >
                    <template #trigger>
                        <Button size="lg" class="w-full sm:w-auto"><QrCode class="size-4" /> Pagar {{ formatBs(selected.price_bs) }}</Button>
                    </template>
                </PayWithQrDialog>
            </section>

            <section v-if="recharges.length" class="space-y-2">
                <h2 class="font-semibold">Mis recargas</h2>
                <ul class="divide-y rounded-xl border">
                    <li v-for="r in recharges" :key="r.id" class="flex flex-wrap items-center gap-3 px-4 py-3 text-sm">
                        <span class="min-w-0 flex-1">
                            <span class="block font-medium">{{ r.credits }} créditos · {{ formatBs(r.price_bs) }}</span>
                            <span class="text-xs text-muted-foreground">{{ formatDate(r.created_at) }} · Ref. {{ r.reference }}</span>
                            <span v-if="r.status === 'pending'" class="block text-xs text-muted-foreground">Administración está verificando tu pago.</span>
                            <span v-if="r.rejection_reason" class="block text-xs text-red-700 dark:text-red-400">Motivo: {{ r.rejection_reason }}</span>
                        </span>
                        <StatusBadge :status="tone(r.status)" :label="r.status_label" />
                        <Button v-if="r.status === 'pending'" variant="ghost" size="sm" @click="cancel(r)">Cancelar</Button>
                    </li>
                </ul>
            </section>
        </div>
    </AppLayout>
</template>
