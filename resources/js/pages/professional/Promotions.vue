<script setup lang="ts">
import PageHeader from '@/components/PageHeader.vue';
import { Megaphone as PageIcon } from 'lucide-vue-next';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/AppLayout.vue';
import { formatDate } from '@/lib/format';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { Crown, Megaphone } from 'lucide-vue-next';
import { reactive } from 'vue';

interface Promo { id: number; code: string; name: string; type: string; duration_hours: number; credits: number | null; included: boolean }
interface Campaign { id: number; name: string; specialty: string | null; starts_at: string; ends_at: string; credits_charged: number; included_by_premium: boolean }
const props = defineProps<{ balance: number; promotions: Promo[]; specialties: { id: number; name: string }[]; campaigns: Campaign[] }>();
const page = usePage();
const chosenSpecialty = reactive<Record<number, number | null>>(Object.fromEntries(props.promotions.map((p) => [p.id, props.specialties[0]?.id ?? null])));

const duration = (h: number) => (h % 24 === 0 ? `${h / 24} ${h === 24 ? 'día' : 'días'}` : `${h} horas`);
function activate(p: Promo) {
    const cost = p.included ? 'sin costo (incluida en tu plan Premium)' : `por ${p.credits} créditos`;
    if (!confirm(`¿Activar "${p.name}" ${cost}?`)) return;
    router.post(route('professional.promotions.activate', p.id), p.type === 'specialty' ? { specialty_id: chosenSpecialty[p.id] } : {}, { preserveScroll: true });
}
</script>

<template>
    <Head title="Promociones" />
    <AppLayout :breadcrumbs="[{ title: 'Promociones', href: '/profesional/promociones' }]">
        <div class="mx-auto flex w-full max-w-3xl flex-col gap-6 p-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <PageHeader :icon="PageIcon" tone="rose">Promociones</PageHeader>
                <span class="text-sm">Saldo: <strong>{{ balance }} créditos</strong> · <Link :href="route('professional.recharges')" class="underline">Recargar</Link></span>
            </div>
            <p class="text-sm text-muted-foreground">
                Las promociones te dan prioridad en los resultados, marcada como "Patrocinado". Solo apareces ante clientes cuya zona y especialidad coinciden con las tuyas.
            </p>
            <p class="text-sm text-red-700 dark:text-red-400" v-if="(page.props.errors as Record<string, string>)?.promotion || (page.props.errors as Record<string, string>)?.specialty_id">
                {{ (page.props.errors as Record<string, string>).promotion || (page.props.errors as Record<string, string>).specialty_id }}
            </p>

            <ul class="grid gap-3 sm:grid-cols-2">
                <li v-for="p in promotions" :key="p.id" class="flex flex-col gap-3 rounded-xl border p-4">
                    <div class="flex items-start gap-2">
                        <Megaphone class="mt-0.5 h-5 w-5 text-primary" />
                        <div class="flex-1">
                            <p class="font-medium">{{ p.name }}</p>
                            <p class="text-xs text-muted-foreground">Dura {{ duration(p.duration_hours) }}</p>
                        </div>
                        <span v-if="p.included" class="inline-flex items-center gap-1 rounded-full bg-amber-100 px-2 py-0.5 text-xs font-medium text-amber-900 dark:bg-amber-900/40 dark:text-amber-100"><Crown class="h-3 w-3" /> Incluida</span>
                        <span v-else class="font-semibold">{{ p.credits ?? '—' }} créd.</span>
                    </div>
                    <select v-if="p.type === 'specialty'" v-model="chosenSpecialty[p.id]" class="h-9 rounded-md border border-input bg-background px-2 text-sm" aria-label="Especialidad a promocionar">
                        <option v-for="s in specialties" :key="s.id" :value="s.id">{{ s.name }}</option>
                    </select>
                    <Button size="sm" :disabled="p.credits === null && !p.included" @click="activate(p)">{{ p.included ? 'Activar gratis' : 'Comprar' }}</Button>
                </li>
            </ul>

            <section v-if="campaigns.length" class="space-y-2">
                <h2 class="font-semibold">Mis promociones vigentes</h2>
                <ul class="divide-y rounded-xl border text-sm">
                    <li v-for="c in campaigns" :key="c.id" class="flex flex-wrap items-center gap-2 px-4 py-2">
                        <span class="flex-1">{{ c.name }}<span v-if="c.specialty"> · {{ c.specialty }}</span></span>
                        <span class="text-muted-foreground">{{ formatDate(c.starts_at) }} – {{ formatDate(c.ends_at) }}</span>
                        <span class="text-xs">{{ c.included_by_premium ? 'Premium' : `${c.credits_charged} créd.` }}</span>
                    </li>
                </ul>
            </section>
        </div>
    </AppLayout>
</template>
