<script setup lang="ts">
import PageHeader from '@/components/PageHeader.vue';
import { Star as PageIcon } from 'lucide-vue-next';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/AppLayout.vue';
import { formatDate } from '@/lib/format';
import { Head, router } from '@inertiajs/vue3';

interface Row { id: number; rating: number; comment: string | null; reviewer: string; reviewee: string; hidden: boolean; hidden_reason: string | null; created_at: string }
defineProps<{ reviews: { data: Row[] } }>();
function toggle(r: Row) {
    if (r.hidden) return router.post(route('admin.reviews.toggle', r.id), {}, { preserveScroll: true });
    const reason = prompt('Motivo para ocultar la reseña');
    if (reason) router.post(route('admin.reviews.toggle', r.id), { reason }, { preserveScroll: true });
}
</script>

<template>
    <Head title="Reseñas" />
    <AppLayout :breadcrumbs="[{ title: 'Administración', href: '/admin' }, { title: 'Reseñas', href: '/admin/resenas' }]">
        <div class="flex flex-1 flex-col gap-4 p-4">
            <PageHeader :icon="PageIcon" tone="amber">Reseñas</PageHeader>
            <ul class="divide-y rounded-xl border">
                <li v-for="r in reviews.data" :key="r.id" :class="['flex flex-wrap items-start gap-3 px-4 py-3 text-sm', r.hidden && 'opacity-60']">
                    <span class="w-16 font-semibold">{{ '★'.repeat(r.rating) }}</span>
                    <span class="flex-1">
                        <span class="block">{{ r.comment || 'Sin comentario' }}</span>
                        <span class="text-xs text-muted-foreground">{{ r.reviewer }} → {{ r.reviewee }} · {{ formatDate(r.created_at) }}<span v-if="r.hidden"> · Oculta: {{ r.hidden_reason }}</span></span>
                    </span>
                    <Button size="sm" variant="outline" @click="toggle(r)">{{ r.hidden ? 'Mostrar' : 'Ocultar' }}</Button>
                </li>
                <li v-if="!reviews.data.length" class="px-4 py-6 text-center text-muted-foreground">Sin reseñas todavía.</li>
            </ul>
        </div>
    </AppLayout>
</template>
