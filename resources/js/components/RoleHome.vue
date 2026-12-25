<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { Head } from '@inertiajs/vue3';

defineProps<{ title: string; subtitle: string; upcoming: string[] }>();
</script>

<template>
    <Head :title="title" />
    <AppLayout :breadcrumbs="[{ title, href: '#' }]">
        <div class="flex flex-1 flex-col gap-6 p-4">
            <div>
                <h1 class="text-xl font-semibold">{{ title }}</h1>
                <p class="text-sm text-muted-foreground">{{ subtitle }}</p>
            </div>
            <div class="rounded-xl border border-dashed p-6">
                <p class="text-sm font-medium">Próximamente</p>
                <ul class="mt-2 list-inside list-disc text-sm text-muted-foreground">
                    <li v-for="item in upcoming" :key="item">{{ item }}</li>
                </ul>
            </div>
        </div>
    </AppLayout>
</template>
