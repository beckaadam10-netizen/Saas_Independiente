<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/AppLayout.vue';
import { formatBs, formatDate } from '@/lib/format';
import { Head, router, useForm } from '@inertiajs/vue3';
import { computed } from 'vue';

interface Pkg { id: number; name: string; price_bs: string; credits: number }
interface Row {
    id: number; package_name: string; price_bs: string; credits: number; status: string; status_label: string;
    reference: string | null; rejection_reason: string | null; created_at: string; payment_id: number | null;
}
const props = defineProps<{ packages: Pkg[]; instructions: string; qrUrl: string | null; methods: Record<string, string>; recharges: Row[] }>();

const form = useForm<{ package_id: number | null; method: string; reference: string; proof: File | null }>({
    package_id: props.packages[1]?.id ?? props.packages[0]?.id ?? null,
    method: 'qr',
    reference: '',
    proof: null,
});
const selected = computed(() => props.packages.find((p) => p.id === form.package_id));
const submit = () => form.post(route('professional.recharges.store'), { preserveScroll: true, forceFormData: true, onSuccess: () => form.reset('reference', 'proof') });
function cancel(r: Row) {
    if (confirm('¿Cancelar esta recarga?')) router.post(route('professional.recharges.cancel', r.id), {}, { preserveScroll: true });
}
const tone = (s: string) => ({ pending: 'awaiting_professional_confirmation', approved: 'completed', rejected: 'cancelled', cancelled: 'cancelled' })[s] ?? s;
</script>

<template>
    <Head title="Recargar créditos" />
    <AppLayout :breadcrumbs="[{ title: 'Billetera', href: '/profesional/billetera' }, { title: 'Recargar', href: '#' }]">
        <div class="mx-auto flex w-full max-w-3xl flex-col gap-6 p-4">
            <h1 class="text-xl font-semibold">Recargar créditos</h1>

            <section class="space-y-2">
                <h2 class="text-sm font-medium">1. Elige un paquete</h2>
                <div class="grid grid-cols-2 gap-3 sm:grid-cols-3">
                    <button
                        v-for="p in packages"
                        :key="p.id"
                        type="button"
                        :class="['rounded-xl border p-4 text-left transition-colors', form.package_id === p.id ? 'border-primary bg-primary/5' : 'hover:bg-muted']"
                        :aria-pressed="form.package_id === p.id"
                        @click="form.package_id = p.id"
                    >
                        <span class="block text-2xl font-semibold">{{ p.credits }}</span>
                        <span class="block text-xs text-muted-foreground">créditos</span>
                        <span class="mt-2 block font-medium">{{ formatBs(p.price_bs) }}</span>
                    </button>
                </div>
                <InputError :message="form.errors.package_id" />
            </section>

            <section class="space-y-3 rounded-xl border p-4">
                <h2 class="text-sm font-medium">2. Paga {{ selected ? formatBs(selected.price_bs) : '' }}</h2>
                <div class="flex flex-col gap-4 sm:flex-row">
                    <img v-if="qrUrl" :src="qrUrl" alt="QR de pago" class="h-44 w-44 rounded-lg border object-contain" />
                    <p class="whitespace-pre-line text-sm">{{ instructions }}</p>
                </div>
            </section>

            <form class="space-y-3 rounded-xl border p-4" @submit.prevent="submit">
                <h2 class="text-sm font-medium">3. Envía tu comprobante</h2>
                <div class="grid gap-3 sm:grid-cols-2">
                    <div class="grid gap-2">
                        <Label for="method">Método</Label>
                        <select id="method" v-model="form.method" class="h-10 rounded-md border border-input bg-background px-3 text-sm">
                            <option v-for="(label, value) in methods" :key="value" :value="value">{{ label }}</option>
                        </select>
                    </div>
                    <div class="grid gap-2">
                        <Label for="reference">Número de transacción</Label>
                        <Input id="reference" v-model="form.reference" maxlength="80" required placeholder="Ej. 000123456" />
                        <InputError :message="form.errors.reference" />
                    </div>
                </div>
                <div class="grid gap-2">
                    <Label for="proof">Comprobante (foto o PDF, máx. 5 MB)</Label>
                    <input id="proof" type="file" accept="image/jpeg,image/png,image/webp,application/pdf" required class="text-sm" @change="form.proof = ($event.target as HTMLInputElement).files?.[0] ?? null" />
                    <InputError :message="form.errors.proof" />
                </div>
                <Button :disabled="form.processing || !form.proof">Enviar comprobante</Button>
                <p class="text-xs text-muted-foreground">Acreditamos los créditos cuando verificamos el pago. Los créditos no vencen.</p>
            </form>

            <section v-if="recharges.length" class="space-y-2">
                <h2 class="font-semibold">Mis recargas</h2>
                <ul class="divide-y rounded-xl border">
                    <li v-for="r in recharges" :key="r.id" class="flex flex-wrap items-center gap-3 px-4 py-3 text-sm">
                        <span class="min-w-0 flex-1">
                            <span class="block font-medium">{{ r.credits }} créditos · {{ formatBs(r.price_bs) }}</span>
                            <span class="text-xs text-muted-foreground">{{ formatDate(r.created_at) }} · Ref. {{ r.reference }}</span>
                            <span v-if="r.rejection_reason" class="block text-xs text-red-700 dark:text-red-400">Motivo: {{ r.rejection_reason }}</span>
                        </span>
                        <a v-if="r.payment_id" :href="route('payments.proof', r.payment_id)" target="_blank" rel="noopener" class="text-xs underline">Comprobante</a>
                        <StatusBadge :status="tone(r.status)" :label="r.status_label" />
                        <Button v-if="r.status === 'pending'" variant="ghost" size="sm" @click="cancel(r)">Cancelar</Button>
                    </li>
                </ul>
            </section>
        </div>
    </AppLayout>
</template>
