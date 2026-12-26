<script setup lang="ts">
import PageHeader from '@/components/PageHeader.vue';
import { LayoutDashboard as PageIcon } from 'lucide-vue-next';
import StatCard from '@/components/StatCard.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { Head } from '@inertiajs/vue3';
import { AlertTriangle, BadgeCheck, Handshake, Inbox, Receipt, Users, Wrench } from 'lucide-vue-next';

defineProps<{
    stats: { clients: number; professionals: number; open_requests: number; active_hirings: number; pending_payments: number; pending_verifications: number; open_complaints: number };
}>();
</script>

<template>
    <Head title="Administración" />
    <AppLayout :breadcrumbs="[{ title: 'Administración', href: '/admin' }]">
        <div class="flex flex-1 flex-col gap-6 p-4">
            <div>
                <PageHeader :icon="PageIcon" tone="indigo">Administración</PageHeader>
                <p class="text-sm text-muted-foreground">Lo que requiere revisión y la actividad del marketplace.</p>
            </div>

            <section class="space-y-2">
                <h2 class="text-sm font-medium text-muted-foreground">Requiere atención</h2>
                <div class="grid gap-3 sm:grid-cols-3">
                    <StatCard label="Pagos por revisar" :value="stats.pending_payments" :icon="Receipt" tone="emerald" :href="route('admin.payments')" :highlight="stats.pending_payments > 0" />
                    <StatCard label="Verificaciones pendientes" :value="stats.pending_verifications" :icon="BadgeCheck" tone="sky" :href="route('admin.verifications')" :highlight="stats.pending_verifications > 0" />
                    <StatCard label="Reclamos abiertos" :value="stats.open_complaints" :icon="AlertTriangle" tone="rose" :href="route('admin.complaints')" :highlight="stats.open_complaints > 0" />
                </div>
            </section>

            <section class="space-y-2">
                <h2 class="text-sm font-medium text-muted-foreground">Actividad</h2>
                <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                    <StatCard label="Clientes" :value="stats.clients" :icon="Users" tone="indigo" />
                    <StatCard label="Profesionales" :value="stats.professionals" :icon="Wrench" tone="fuchsia" />
                    <StatCard label="Solicitudes abiertas" :value="stats.open_requests" :icon="Inbox" tone="amber" />
                    <StatCard label="Contrataciones activas" :value="stats.active_hirings" :icon="Handshake" tone="emerald" />
                </div>
            </section>
        </div>
    </AppLayout>
</template>
