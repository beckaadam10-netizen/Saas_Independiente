<script setup lang="ts">
import PageHeader from '@/components/PageHeader.vue';
import { ScrollText as PageIcon } from 'lucide-vue-next';
import { Input } from '@/components/ui/input';
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, router } from '@inertiajs/vue3';
import { ref } from 'vue';

interface Row { id: number; action: string; user: string | null; subject: string | null; old: unknown; new: unknown; ip: string | null; created_at: string }
const props = defineProps<{ logs: { data: Row[]; links: { url: string | null; label: string; active: boolean }[] }; action: string }>();
const action = ref(props.action);
const search = () => router.get(route('admin.audit'), action.value ? { action: action.value } : {}, { preserveState: true, replace: true });
const fmt = (v: unknown) => (v ? JSON.stringify(v) : '');
</script>

<template>
    <Head title="Auditoría" />
    <AppLayout :breadcrumbs="[{ title: 'Administración', href: '/admin' }, { title: 'Auditoría', href: '/admin/auditoria' }]">
        <div class="flex flex-1 flex-col gap-4 p-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <PageHeader :icon="PageIcon" tone="amber">Auditoría</PageHeader>
                <form @submit.prevent="search"><Input v-model="action" type="search" placeholder="Filtrar por acción (ej. credits, payment)" class="w-72" /></form>
            </div>
            <div class="overflow-x-auto rounded-xl border">
                <table class="w-full text-xs">
                    <thead class="border-b text-left text-muted-foreground">
                        <tr><th class="px-3 py-2">Fecha</th><th class="px-3 py-2">Acción</th><th class="px-3 py-2">Usuario</th><th class="px-3 py-2">Objeto</th><th class="px-3 py-2">Antes</th><th class="px-3 py-2">Después</th><th class="px-3 py-2">IP</th></tr>
                    </thead>
                    <tbody class="divide-y font-mono">
                        <tr v-for="l in logs.data" :key="l.id">
                            <td class="whitespace-nowrap px-3 py-2">{{ new Date(l.created_at).toLocaleString('es-BO') }}</td>
                            <td class="px-3 py-2">{{ l.action }}</td>
                            <td class="px-3 py-2">{{ l.user ?? 'sistema' }}</td>
                            <td class="px-3 py-2">{{ l.subject }}</td>
                            <td class="max-w-64 truncate px-3 py-2" :title="fmt(l.old)">{{ fmt(l.old) }}</td>
                            <td class="max-w-64 truncate px-3 py-2" :title="fmt(l.new)">{{ fmt(l.new) }}</td>
                            <td class="px-3 py-2">{{ l.ip }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <nav class="flex flex-wrap justify-center gap-1">
                <template v-for="link in logs.links" :key="link.label">
                    <a v-if="link.url" :href="link.url" :class="['rounded border px-2 py-1 text-xs', link.active && 'bg-primary text-primary-foreground']" v-html="link.label" />
                </template>
            </nav>
        </div>
    </AppLayout>
</template>
