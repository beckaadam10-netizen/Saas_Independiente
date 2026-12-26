<script setup lang="ts">
import PageHeader from '@/components/PageHeader.vue';
import { Tag as PageIcon } from 'lucide-vue-next';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import AppLayout from '@/layouts/AppLayout.vue';
import { formatBs, formatDate } from '@/lib/format';
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import { reactive } from 'vue';

interface Tariff {
    code: string;
    current: { name: string; credits: number; valid_from: string } | null;
    history: { credits: number; valid_from: string; valid_to: string | null }[];
}
const props = defineProps<{ tariffs: Tariff[]; creditValueBs: string }>();
const page = usePage();

const drafts = reactive<Record<string, number>>(Object.fromEntries(props.tariffs.map((t) => [t.code, t.current?.credits ?? 0])));
function save(t: Tariff) {
    if (drafts[t.code] === t.current?.credits) return;
    if (confirm(`¿Cambiar "${t.current?.name ?? t.code}" a ${drafts[t.code]} créditos? Rige desde ahora.`)) {
        router.put(route('admin.tariffs.update', t.code), { credits: drafts[t.code] }, { preserveScroll: true });
    }
}
const value = useForm({ value: props.creditValueBs });
const saveValue = () => value.put(route('admin.credit_value'), { preserveScroll: true });
</script>

<template>
    <Head title="Tarifas" />
    <AppLayout :breadcrumbs="[{ title: 'Administración', href: '/admin' }, { title: 'Tarifas', href: '/admin/tarifas' }]">
        <div class="mx-auto flex w-full max-w-4xl flex-col gap-6 p-4">
            <PageHeader :icon="PageIcon" tone="emerald">Tarifas en créditos</PageHeader>

            <form class="flex flex-wrap items-end gap-3 rounded-xl border p-4" @submit.prevent="saveValue">
                <div class="grid gap-1">
                    <label for="credit-value" class="text-sm font-medium">Valor de 1 crédito (Bs)</label>
                    <Input id="credit-value" v-model="value.value" inputmode="decimal" class="w-32" />
                </div>
                <Button :disabled="value.processing">Guardar</Button>
                <InputError class="w-full" :message="value.errors.value" />
                <p class="w-full text-xs text-muted-foreground">Actual: {{ formatBs(creditValueBs) }}. Los paquetes de recarga se configuran en la Fase 8.</p>
            </form>

            <ul class="divide-y rounded-xl border">
                <li v-for="t in tariffs" :key="t.code" class="space-y-2 p-4">
                    <div class="flex flex-wrap items-center gap-3">
                        <span class="flex-1 font-medium">{{ t.current?.name ?? t.code }}</span>
                        <Input v-model.number="drafts[t.code]" type="number" min="0" class="w-24" :aria-label="`Créditos de ${t.current?.name}`" />
                        <Button variant="outline" size="sm" :disabled="drafts[t.code] === t.current?.credits" @click="save(t)">Actualizar</Button>
                    </div>
                    <p class="text-xs text-muted-foreground">
                        Historial:
                        <span v-for="(h, i) in t.history" :key="i">{{ h.credits }} créd. desde {{ formatDate(h.valid_from) }}{{ h.valid_to ? ` hasta ${formatDate(h.valid_to)}` : ' (vigente)' }}<span v-if="i < t.history.length - 1"> · </span></span>
                    </p>
                </li>
            </ul>
            <InputError :message="(page.props.errors as Record<string, string>)?.credits" />
        </div>
    </AppLayout>
</template>
