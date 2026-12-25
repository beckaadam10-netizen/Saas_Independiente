<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/AppLayout.vue';
import { formatBs, formatDate } from '@/lib/format';
import { Head, useForm } from '@inertiajs/vue3';
import { Check, Crown } from 'lucide-vue-next';

interface Benefit { label: string; type: string; value: string | null }
interface Sub { id: number; status: string; status_label: string; price_bs: string; starts_at: string | null; ends_at: string | null; rejection_reason: string | null; payment_id: number | null }
const props = defineProps<{
    plan: { name: string; price_bs: string; duration_days: number; is_active: boolean; benefits: Benefit[] } | null;
    current: { starts_at: string; ends_at: string; days_left: number } | null;
    subscriptions: Sub[];
    hasPending: boolean;
    instructions: string;
    qrUrl: string | null;
    methods: Record<string, string>;
}>();

const form = useForm<{ method: string; reference: string; proof: File | null }>({ method: 'bank_transfer', reference: '', proof: null });
const submit = () => form.post(route('professional.premium.store'), { preserveScroll: true, forceFormData: true, onSuccess: () => form.reset() });
const benefitText = (b: Benefit) => (b.type === 'int' && b.value ? `${b.label}: hasta ${b.value}` : b.label);
const tone = (s: string) => ({ pending: 'awaiting_professional_confirmation', active: 'completed', suspended: 'cancelled', expired: 'expired', cancelled: 'cancelled' })[s] ?? s;
void props;
</script>

<template>
    <Head title="Plan Premium" />
    <AppLayout :breadcrumbs="[{ title: 'Plan Premium', href: '/profesional/premium' }]">
        <div class="mx-auto flex w-full max-w-3xl flex-col gap-6 p-4">
            <section v-if="plan" class="space-y-4 rounded-xl border-2 border-amber-400 p-5">
                <div class="flex items-center gap-3">
                    <Crown class="h-8 w-8 text-amber-500" />
                    <div>
                        <h1 class="text-xl font-semibold">{{ plan.name }}</h1>
                        <p class="text-sm text-muted-foreground">{{ formatBs(plan.price_bs) }} por {{ plan.duration_days }} días · renovación manual · sin mensualidades</p>
                    </div>
                </div>
                <p v-if="current" class="rounded-lg bg-emerald-50 px-3 py-2 text-sm text-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-100">
                    Tu plan está activo hasta el {{ formatDate(current.ends_at) }} ({{ current.days_left }} días restantes).
                </p>
                <ul class="grid gap-2 sm:grid-cols-2">
                    <li v-for="b in plan.benefits" :key="b.label" class="flex items-start gap-2 text-sm"><Check class="mt-0.5 h-4 w-4 shrink-0 text-emerald-600" /> {{ benefitText(b) }}</li>
                </ul>
                <p class="rounded-lg bg-muted px-3 py-2 text-xs">
                    Premium te da más visibilidad y herramientas, pero <strong>no incluye contrataciones gratis</strong>: cada contratación confirmada descuenta créditos igual que en la cuenta gratuita. Al vencer, vuelves a la modalidad gratuita y conservas tu perfil, historial y créditos.
                </p>
            </section>
            <p v-else class="rounded-xl border border-dashed p-6 text-center text-sm text-muted-foreground">El plan Premium no está disponible por ahora.</p>

            <form v-if="plan?.is_active && !hasPending" class="space-y-3 rounded-xl border p-4" @submit.prevent="submit">
                <h2 class="font-semibold">{{ current ? 'Renovar' : 'Comprar' }} por {{ formatBs(plan.price_bs) }}</h2>
                <p v-if="current" class="text-xs text-muted-foreground">El nuevo año empieza cuando termine el actual: no pierdes días.</p>
                <div class="flex flex-col gap-4 sm:flex-row">
                    <img v-if="qrUrl" :src="qrUrl" alt="QR de pago" class="h-40 w-40 rounded-lg border object-contain" />
                    <p class="whitespace-pre-line text-sm">{{ instructions }}</p>
                </div>
                <div class="grid gap-3 sm:grid-cols-2">
                    <div class="grid gap-2">
                        <Label for="method">Método</Label>
                        <select id="method" v-model="form.method" class="h-10 rounded-md border border-input bg-background px-3 text-sm">
                            <option v-for="(label, value) in methods" :key="value" :value="value">{{ label }}</option>
                        </select>
                    </div>
                    <div class="grid gap-2">
                        <Label for="reference">Número de transacción</Label>
                        <Input id="reference" v-model="form.reference" maxlength="80" required />
                        <InputError :message="form.errors.reference || form.errors.plan" />
                    </div>
                </div>
                <div class="grid gap-2">
                    <Label for="proof">Comprobante (foto o PDF)</Label>
                    <input id="proof" type="file" accept="image/jpeg,image/png,image/webp,application/pdf" required class="text-sm" @change="form.proof = ($event.target as HTMLInputElement).files?.[0] ?? null" />
                    <InputError :message="form.errors.proof" />
                </div>
                <Button :disabled="form.processing || !form.proof">Enviar comprobante</Button>
            </form>
            <p v-else-if="hasPending" class="rounded-xl border p-4 text-sm">Tu pago está en revisión. Activaremos el plan cuando se verifique.</p>

            <section v-if="subscriptions.length" class="space-y-2">
                <h2 class="font-semibold">Historial</h2>
                <ul class="divide-y rounded-xl border text-sm">
                    <li v-for="s in subscriptions" :key="s.id" class="flex flex-wrap items-center gap-3 px-4 py-3">
                        <span class="flex-1">
                            {{ formatBs(s.price_bs) }}
                            <span v-if="s.starts_at" class="text-muted-foreground">· {{ formatDate(s.starts_at) }} – {{ formatDate(s.ends_at) }}</span>
                            <span v-if="s.rejection_reason" class="block text-xs text-red-700 dark:text-red-400">Motivo: {{ s.rejection_reason }}</span>
                        </span>
                        <StatusBadge :status="tone(s.status)" :label="s.status_label" />
                    </li>
                </ul>
            </section>
        </div>
    </AppLayout>
</template>
