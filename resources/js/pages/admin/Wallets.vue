<script setup lang="ts">
import PageHeader from '@/components/PageHeader.vue';
import { Wallet as PageIcon } from 'lucide-vue-next';
import { Input } from '@/components/ui/input';
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { ref } from 'vue';

defineProps<{ professionals: { data: { id: number; name: string; email: string; balance: number | null }[] }; q: string }>();
const search = ref('');
const submit = () => router.get(route('admin.wallets'), search.value ? { q: search.value } : {}, { preserveState: true, replace: true });
</script>

<template>
    <Head title="Billeteras" />
    <AppLayout :breadcrumbs="[{ title: 'Administración', href: '/admin' }, { title: 'Billeteras', href: '/admin/billeteras' }]">
        <div class="flex flex-1 flex-col gap-4 p-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <PageHeader :icon="PageIcon" tone="emerald">Billeteras de profesionales</PageHeader>
                <form class="w-full sm:w-72" @submit.prevent="submit"><Input v-model="search" type="search" placeholder="Buscar por nombre o correo" /></form>
            </div>
            <ul class="divide-y rounded-xl border">
                <li v-for="p in professionals.data" :key="p.id">
                    <Link :href="route('admin.wallets.show', p.id)" class="flex items-center gap-3 px-4 py-3 hover:bg-muted">
                        <span class="min-w-0 flex-1"><span class="block font-medium">{{ p.name }}</span><span class="text-xs text-muted-foreground">{{ p.email }}</span></span>
                        <span class="font-semibold tabular-nums">{{ p.balance ?? 0 }} créd.</span>
                    </Link>
                </li>
                <li v-if="!professionals.data.length" class="px-4 py-6 text-center text-sm text-muted-foreground">Sin resultados.</li>
            </ul>
        </div>
    </AppLayout>
</template>
