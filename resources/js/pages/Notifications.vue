<script setup lang="ts">
import PageHeader from '@/components/PageHeader.vue';
import { Bell as PageIcon } from 'lucide-vue-next';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/AppLayout.vue';
import { timeAgo } from '@/lib/format';
import { Head, Link, router } from '@inertiajs/vue3';

interface Item { id: string; title: string; body: string; url: string | null; read: boolean; created_at: string }
defineProps<{ notifications: { data: Item[] } }>();
const readAll = () => router.post(route('notifications.read_all'), {}, { preserveScroll: true });
</script>

<template>
    <Head title="Notificaciones" />
    <AppLayout :breadcrumbs="[{ title: 'Notificaciones', href: '/notificaciones' }]">
        <div class="mx-auto flex w-full max-w-2xl flex-col gap-4 p-4">
            <div class="flex items-center justify-between">
                <PageHeader :icon="PageIcon" tone="indigo">Notificaciones</PageHeader>
                <Button v-if="notifications.data.some((n) => !n.read)" variant="outline" size="sm" @click="readAll">Marcar todas como leídas</Button>
            </div>
            <p v-if="!notifications.data.length" class="rounded-xl border border-dashed p-8 text-center text-sm text-muted-foreground">No tienes notificaciones.</p>
            <ul v-else class="divide-y rounded-xl border">
                <li v-for="n in notifications.data" :key="n.id">
                    <Link :href="route('notifications.open', n.id)" :class="['flex gap-3 px-4 py-3 hover:bg-muted', !n.read && 'bg-primary/5']">
                        <span :class="['mt-1.5 h-2 w-2 shrink-0 rounded-full', n.read ? 'bg-transparent' : 'bg-primary']" :aria-label="n.read ? 'Leída' : 'No leída'" />
                        <span class="min-w-0 flex-1">
                            <span class="block text-sm font-medium">{{ n.title }}</span>
                            <span class="block truncate text-sm text-muted-foreground">{{ n.body }}</span>
                        </span>
                        <span class="shrink-0 text-xs text-muted-foreground">{{ timeAgo(n.created_at) }}</span>
                    </Link>
                </li>
            </ul>
        </div>
    </AppLayout>
</template>
