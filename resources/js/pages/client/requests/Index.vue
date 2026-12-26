<script setup lang="ts">
import PageHeader from '@/components/PageHeader.vue';
import { Inbox as PageIcon } from 'lucide-vue-next';
import StatusBadge from '@/components/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/AppLayout.vue';
import { formatBs, timeAgo } from '@/lib/format';
import { Head, Link } from '@inertiajs/vue3';
import { FileText, Plus } from 'lucide-vue-next';

interface Row { id: number; title: string; category: string; budget: string; status: string; status_label: string; offers_count: number; created_at: string }
defineProps<{ requests: { data: Row[] } }>();
</script>

<template>
    <Head title="Mis solicitudes" />
    <AppLayout :breadcrumbs="[{ title: 'Mis solicitudes', href: '/cliente/solicitudes' }]">
        <div class="flex flex-1 flex-col gap-4 p-4">
            <div class="flex items-center justify-between">
                <PageHeader :icon="PageIcon" tone="indigo">Mis solicitudes</PageHeader>
                <Button as-child><Link :href="route('client.requests.create')"><Plus class="mr-1 h-4 w-4" /> Nueva solicitud</Link></Button>
            </div>
            <p v-if="!requests.data.length" class="rounded-xl border border-dashed p-8 text-center text-sm text-muted-foreground">Aún no publicaste solicitudes.</p>
            <ul v-else class="divide-y rounded-xl border">
                <li v-for="r in requests.data" :key="r.id">
                    <Link :href="route('client.requests.show', r.id)" class="flex items-center gap-3 px-4 py-3">
                        <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-indigo-100 text-indigo-600 dark:bg-indigo-500/15 dark:text-indigo-300"><FileText class="size-5" /></span>
                        <span class="min-w-0 flex-1">
                            <span class="block truncate font-medium">{{ r.title }}</span>
                            <span class="text-xs text-muted-foreground">{{ r.category }} · {{ timeAgo(r.created_at) }}</span>
                        </span>
                        <span class="rounded-full bg-amber-100 px-2.5 py-0.5 text-sm font-semibold text-amber-800 dark:bg-amber-500/15 dark:text-amber-200">{{ formatBs(r.budget) }}</span>
                        <span
                            :class="[
                                'rounded-full px-2.5 py-0.5 text-xs font-medium',
                                r.offers_count ? 'bg-fuchsia-100 text-fuchsia-700 dark:bg-fuchsia-500/15 dark:text-fuchsia-300' : 'bg-muted text-muted-foreground',
                            ]"
                            >{{ r.offers_count }} {{ r.offers_count === 1 ? 'oferta' : 'ofertas' }}</span
                        >
                        <StatusBadge :status="r.status" :label="r.status_label" />
                    </Link>
                </li>
            </ul>
        </div>
    </AppLayout>
</template>
