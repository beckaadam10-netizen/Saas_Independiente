<script setup lang="ts">
import PageHeader from '@/components/PageHeader.vue';
import { Crown as PageIcon } from 'lucide-vue-next';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import AppLayout from '@/layouts/AppLayout.vue';
import { formatDate } from '@/lib/format';
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import { reactive } from 'vue';

interface Benefit { id: number; code: string; label: string; type: string; value: string; is_active: boolean }
interface Sub { id: number; user: { id: number; name: string; email: string }; status: string; status_label: string; starts_at: string | null; ends_at: string | null; suspension_reason: string | null }
const props = defineProps<{
    plan: { price_bs: string; duration_days: number; is_active: boolean; benefits: Benefit[] } | null;
    subscriptions: { data: Sub[] };
}>();
const page = usePage();
const keep = { preserveScroll: true };

const planForm = useForm({ price_bs: props.plan?.price_bs ?? '', duration_days: props.plan?.duration_days ?? 365, is_active: props.plan?.is_active ?? true });
const savePlan = () => planForm.put(route('admin.premium.plan'), keep);

const drafts = reactive(Object.fromEntries((props.plan?.benefits ?? []).map((b) => [b.id, { value: b.value, is_active: b.is_active }])) as Record<number, { value: string; is_active: boolean }>);
const saveBenefit = (b: Benefit) => router.put(route('admin.premium.benefit', b.id), drafts[b.id], keep);

function suspend(s: Sub) {
    const reason = prompt(`Motivo para suspender el plan de ${s.user.name}`);
    if (reason) router.post(route('admin.premium.suspend', s.id), { reason }, keep);
}
const reactivate = (s: Sub) => router.post(route('admin.premium.reactivate', s.id), {}, keep);
</script>

<template>
    <Head title="Plan Premium" />
    <AppLayout :breadcrumbs="[{ title: 'Administración', href: '/admin' }, { title: 'Premium', href: '/admin/premium' }]">
        <div class="flex flex-1 flex-col gap-6 p-4">
            <PageHeader :icon="PageIcon" tone="amber">Plan Anual Premium</PageHeader>

            <form v-if="plan" class="flex flex-wrap items-end gap-3 rounded-xl border p-4" @submit.prevent="savePlan">
                <label class="grid gap-1 text-sm">Precio (Bs)<Input v-model="planForm.price_bs" inputmode="decimal" class="w-32" /></label>
                <label class="grid gap-1 text-sm">Duración (días)<Input v-model.number="planForm.duration_days" type="number" min="1" class="w-28" /></label>
                <label class="flex items-center gap-2 text-sm"><input v-model="planForm.is_active" type="checkbox" class="h-4 w-4" /> A la venta</label>
                <Button :disabled="planForm.processing">Guardar plan</Button>
                <InputError class="w-full" :message="planForm.errors.price_bs || planForm.errors.duration_days" />
                <p class="w-full text-xs text-muted-foreground">Los cambios aplican a compras nuevas. Los pagos de Premium se aprueban en Administración → Pagos.</p>
            </form>

            <section v-if="plan" class="space-y-2">
                <h2 class="text-lg font-semibold">Beneficios</h2>
                <ul class="divide-y rounded-xl border">
                    <li v-for="b in plan.benefits" :key="b.id" class="flex flex-wrap items-center gap-3 px-4 py-2 text-sm">
                        <span class="min-w-48 flex-1">{{ b.label }} <span class="text-xs text-muted-foreground">({{ b.code }}, {{ b.type }})</span></span>
                        <Input v-model="drafts[b.id].value" class="h-9 w-full sm:w-80" :aria-label="`Valor de ${b.label}`" />
                        <label class="flex items-center gap-1"><input v-model="drafts[b.id].is_active" type="checkbox" class="h-4 w-4" /> Activo</label>
                        <Button size="sm" variant="outline" @click="saveBenefit(b)">Guardar</Button>
                    </li>
                </ul>
                <InputError :message="(page.props.errors as Record<string, string>)?.value" />
                <p class="text-xs text-muted-foreground">Ningún beneficio puede otorgar créditos ni contrataciones gratis: Premium siempre consume créditos al confirmar contrataciones.</p>
            </section>

            <section class="space-y-2">
                <h2 class="text-lg font-semibold">Suscripciones</h2>
                <ul class="divide-y rounded-xl border">
                    <li v-for="s in subscriptions.data" :key="s.id" class="flex flex-wrap items-center gap-3 px-4 py-2 text-sm">
                        <span class="flex-1">
                            <span class="font-medium">{{ s.user.name }}</span> <span class="text-xs text-muted-foreground">{{ s.user.email }}</span>
                            <span class="block text-xs text-muted-foreground">{{ s.status_label }}<span v-if="s.ends_at"> · hasta {{ formatDate(s.ends_at) }}</span><span v-if="s.suspension_reason"> · {{ s.suspension_reason }}</span></span>
                        </span>
                        <Button v-if="s.status === 'active'" size="sm" variant="outline" @click="suspend(s)">Suspender</Button>
                        <Button v-if="s.status === 'suspended'" size="sm" @click="reactivate(s)">Reactivar</Button>
                    </li>
                    <li v-if="!subscriptions.data.length" class="px-4 py-6 text-center text-muted-foreground">Sin suscripciones activas.</li>
                </ul>
            </section>
        </div>
    </AppLayout>
</template>
