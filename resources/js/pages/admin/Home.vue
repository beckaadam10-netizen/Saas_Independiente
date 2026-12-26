<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, Link } from '@inertiajs/vue3';

defineProps<{
    stats: { clients: number; professionals: number; open_requests: number; active_hirings: number; pending_payments: number; pending_verifications: number; open_complaints: number };
}>();
</script>

<template>
    <Head title="Administración" />
    <AppLayout :breadcrumbs="[{ title: 'Administración', href: '/admin' }]">
        <div class="flex flex-1 flex-col gap-6 p-4">
            <h1 class="text-xl font-semibold">Administración</h1>

            <section class="space-y-2">
                <h2 class="text-sm font-medium text-muted-foreground">Requiere atención</h2>
                <div class="grid gap-3 sm:grid-cols-3">
                    <Link :href="route('admin.payments')" class="rounded-xl border p-4 hover:bg-muted">
                        <p class="text-sm text-muted-foreground">Pagos por revisar</p>
                        <p class="mt-1 text-3xl font-semibold">{{ stats.pending_payments }}</p>
                    </Link>
                    <Link :href="route('admin.verifications')" class="rounded-xl border p-4 hover:bg-muted">
                        <p class="text-sm text-muted-foreground">Verificaciones pendientes</p>
                        <p class="mt-1 text-3xl font-semibold">{{ stats.pending_verifications }}</p>
                    </Link>
                    <Link :href="route('admin.complaints')" class="rounded-xl border p-4 hover:bg-muted">
                        <p class="text-sm text-muted-foreground">Reclamos abiertos</p>
                        <p class="mt-1 text-3xl font-semibold">{{ stats.open_complaints }}</p>
                    </Link>
                </div>
            </section>

            <section class="space-y-2">
                <h2 class="text-sm font-medium text-muted-foreground">Actividad</h2>
                <div class="grid gap-3 sm:grid-cols-4">
                    <div class="rounded-xl border p-4"><p class="text-sm text-muted-foreground">Clientes</p><p class="mt-1 text-2xl font-semibold">{{ stats.clients }}</p></div>
                    <div class="rounded-xl border p-4"><p class="text-sm text-muted-foreground">Profesionales</p><p class="mt-1 text-2xl font-semibold">{{ stats.professionals }}</p></div>
                    <div class="rounded-xl border p-4"><p class="text-sm text-muted-foreground">Solicitudes abiertas</p><p class="mt-1 text-2xl font-semibold">{{ stats.open_requests }}</p></div>
                    <div class="rounded-xl border p-4"><p class="text-sm text-muted-foreground">Contrataciones activas</p><p class="mt-1 text-2xl font-semibold">{{ stats.active_hirings }}</p></div>
                </div>
            </section>
        </div>
    </AppLayout>
</template>
