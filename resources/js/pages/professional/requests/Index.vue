<script setup lang="ts">
import PageHeader from '@/components/PageHeader.vue';
import { Inbox as PageIcon, Wrench } from 'lucide-vue-next';
import StatusBadge from '@/components/StatusBadge.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { formatBs, formatDate, formatKm, timeAgo } from '@/lib/format';
import { Head, Link } from '@inertiajs/vue3';

interface Row {
    id: number; title: string; excerpt: string; category: string; budget: string; distance_km: number | null; client_first_name: string;
    created_at: string; my_offer: { amount: string; status: string; status_label: string } | null;
}
defineProps<{ requests: { data: Row[] }; ready: boolean; selections: { id: number; title: string; confirmation_due_at: string | null }[] }>();
</script>

<template>
    <Head title="Solicitudes" />
    <AppLayout :breadcrumbs="[{ title: 'Solicitudes', href: '/profesional/solicitudes' }]">
        <div class="flex flex-1 flex-col gap-4 p-4">
            <PageHeader :icon="PageIcon" tone="indigo">Solicitudes cerca de ti</PageHeader>
            <div v-if="selections.length" class="space-y-2 rounded-xl border-2 border-primary p-4">
                <p class="font-semibold">Te eligieron: confirma para quedarte con el trabajo</p>
                <ul class="space-y-1 text-sm">
                    <li v-for="s in selections" :key="s.id">
                        <Link :href="route('professional.requests.show', s.id)" class="underline">{{ s.title }}</Link>
                        <span v-if="s.confirmation_due_at" class="text-muted-foreground"> · responde antes del {{ formatDate(s.confirmation_due_at) }}</span>
                    </li>
                </ul>
            </div>
            <div v-if="!ready" class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900 dark:border-amber-900 dark:bg-amber-950/40 dark:text-amber-100">
                Para recibir solicitudes necesitas: marcarte como <Link :href="route('professional.profile.edit')" class="underline">disponible</Link>, elegir tus
                <Link :href="route('professional.profile.edit')" class="underline">categorías</Link> y definir al menos una
                <Link :href="route('professional.areas.edit')" class="underline">zona de atención</Link>.
            </div>
            <p v-else-if="!requests.data.length" class="rounded-xl border border-dashed p-8 text-center text-sm text-muted-foreground">No hay solicitudes abiertas en tus zonas y especialidades por ahora.</p>
            <ul class="divide-y rounded-xl border" v-if="requests.data.length">
                <li v-for="r in requests.data" :key="r.id">
                    <Link :href="route('professional.requests.show', r.id)" class="flex items-start gap-3 px-4 py-3">
                        <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-indigo-100 text-indigo-600 dark:bg-indigo-500/15 dark:text-indigo-300"><Wrench class="size-5" /></span>
                        <span class="min-w-0 flex-1">
                            <span class="block truncate font-medium">{{ r.title }}</span>
                            <span class="block truncate text-sm text-muted-foreground">{{ r.excerpt }}</span>
                            <span class="text-xs text-muted-foreground">{{ r.category }} · {{ r.client_first_name }} · {{ formatKm(r.distance_km) }} · {{ timeAgo(r.created_at) }}</span>
                        </span>
                        <span class="text-right">
                            <span class="mb-1 inline-block rounded-full bg-amber-100 px-2.5 py-0.5 text-sm font-semibold text-amber-800 dark:bg-amber-500/15 dark:text-amber-200">{{ formatBs(r.budget) }}</span>
                            <StatusBadge v-if="r.my_offer" :status="r.my_offer.status" :label="`Tu oferta: ${r.my_offer.status_label}`" />
                        </span>
                    </Link>
                </li>
            </ul>
            <p class="text-xs text-muted-foreground">Ver solicitudes y enviar ofertas no consume créditos.</p>
        </div>
    </AppLayout>
</template>
