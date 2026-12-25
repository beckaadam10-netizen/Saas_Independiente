<script setup lang="ts">
import StatusBadge from '@/components/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/AppLayout.vue';
import { formatBs, timeAgo } from '@/lib/format';
import { Head, Link } from '@inertiajs/vue3';
import { Plus } from 'lucide-vue-next';

interface Row { id: number; title: string; category: string; budget: string; status: string; status_label: string; offers_count: number; created_at: string }
defineProps<{ requests: { data: Row[] } }>();
</script>

<template>
    <Head title="Mis solicitudes" />
    <AppLayout :breadcrumbs="[{ title: 'Mis solicitudes', href: '/cliente/solicitudes' }]">
        <div class="flex flex-1 flex-col gap-4 p-4">
            <div class="flex items-center justify-between">
                <h1 class="text-xl font-semibold">Mis solicitudes</h1>
                <Button as-child><Link :href="route('client.requests.create')"><Plus class="mr-1 h-4 w-4" /> Nueva solicitud</Link></Button>
            </div>
            <p v-if="!requests.data.length" class="rounded-xl border border-dashed p-8 text-center text-sm text-muted-foreground">Aún no publicaste solicitudes.</p>
            <ul v-else class="divide-y rounded-xl border">
                <li v-for="r in requests.data" :key="r.id">
                    <Link :href="route('client.requests.show', r.id)" class="flex items-center gap-3 px-4 py-3 hover:bg-muted">
                        <span class="min-w-0 flex-1">
                            <span class="block truncate font-medium">{{ r.title }}</span>
                            <span class="text-xs text-muted-foreground">{{ r.category }} · {{ formatBs(r.budget) }} · {{ timeAgo(r.created_at) }}</span>
                        </span>
                        <span class="text-sm">{{ r.offers_count }} {{ r.offers_count === 1 ? 'oferta' : 'ofertas' }}</span>
                        <StatusBadge :status="r.status" :label="r.status_label" />
                    </Link>
                </li>
            </ul>
        </div>
    </AppLayout>
</template>
