<script setup lang="ts">
import PageHeader from '@/components/PageHeader.vue';
import { Users as PageIcon } from 'lucide-vue-next';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import AppLayout from '@/layouts/AppLayout.vue';
import { formatDate } from '@/lib/format';
import { Head, Link, router } from '@inertiajs/vue3';
import { reactive } from 'vue';

interface Row { id: number; name: string; email: string; role: string; role_label: string; suspended: boolean; created_at: string }
const props = defineProps<{ users: { data: Row[] }; filters: { q: string; role: string | null } }>();
const filters = reactive({ q: props.filters.q, role: props.filters.role ?? '' });
const search = () => router.get(route('admin.users'), Object.fromEntries(Object.entries(filters).filter(([, v]) => v)), { preserveState: true, replace: true });

function toggle(u: Row) {
    if (u.suspended) {
        router.post(route('admin.users.suspension', u.id), {}, { preserveScroll: true });
        return;
    }
    const reason = prompt(`Motivo para suspender a ${u.name}`);
    if (reason) router.post(route('admin.users.suspension', u.id), { reason }, { preserveScroll: true });
}
</script>

<template>
    <Head title="Usuarios" />
    <AppLayout :breadcrumbs="[{ title: 'Administración', href: '/admin' }, { title: 'Usuarios', href: '/admin/usuarios' }]">
        <div class="flex flex-1 flex-col gap-4 p-4">
            <PageHeader :icon="PageIcon" tone="sky">Usuarios</PageHeader>
            <form class="flex flex-wrap gap-2" @submit.prevent="search">
                <Input v-model="filters.q" type="search" placeholder="Nombre o correo" class="w-64" />
                <select v-model="filters.role" class="h-10 rounded-md border border-input bg-background px-3 text-sm" aria-label="Rol">
                    <option value="">Todos los roles</option>
                    <option value="client">Clientes</option>
                    <option value="professional">Profesionales</option>
                    <option value="admin">Administradores</option>
                </select>
                <Button variant="outline">Buscar</Button>
            </form>
            <ul class="divide-y rounded-xl border">
                <li v-for="u in users.data" :key="u.id" class="flex flex-wrap items-center gap-3 px-4 py-2 text-sm">
                    <span class="flex-1">
                        <span class="font-medium">{{ u.name }}</span> <span class="text-muted-foreground">{{ u.email }}</span>
                        <span class="block text-xs text-muted-foreground">{{ u.role_label }} · desde {{ formatDate(u.created_at) }}<span v-if="u.suspended" class="font-medium text-red-700 dark:text-red-400"> · Suspendido</span></span>
                    </span>
                    <Link v-if="u.role === 'professional'" :href="route('admin.wallets.show', u.id)" class="text-xs underline">Billetera</Link>
                    <Button v-if="u.role !== 'admin'" size="sm" :variant="u.suspended ? 'default' : 'outline'" @click="toggle(u)">{{ u.suspended ? 'Reactivar' : 'Suspender' }}</Button>
                </li>
            </ul>
        </div>
    </AppLayout>
</template>
