<script setup lang="ts">
import PageHeader from '@/components/PageHeader.vue';
import { Search as PageIcon } from 'lucide-vue-next';
import AppLayout from '@/layouts/AppLayout.vue';
import { categoryIcon } from '@/lib/categoryIcons';
import { toneChip, toneCycle } from '@/lib/tones';
import { Head, Link } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

interface Category { id: number; name: string; slug: string; icon: string | null; children: Category[] }
const props = defineProps<{ categories: Category[] }>();

const search = ref('');
const filtered = computed(() => {
    const q = search.value.trim().toLowerCase();
    if (!q) return props.categories;
    return props.categories.filter((c) => c.name.toLowerCase().includes(q) || c.children.some((s) => s.name.toLowerCase().includes(q)));
});
</script>

<template>
    <Head title="¿Qué servicio necesitas?" />
    <AppLayout :breadcrumbs="[{ title: 'Inicio', href: '/cliente' }]">
        <div class="flex flex-1 flex-col gap-5 p-4">
            <div>
                <PageHeader :icon="PageIcon" tone="indigo">¿Qué servicio necesitas?</PageHeader>
                <p class="text-sm text-muted-foreground">Elige una categoría y publica tu solicitud con tu presupuesto.</p>
            </div>
            <input
                v-model="search"
                type="search"
                placeholder="Buscar: electricista, plomero, abogado…"
                class="h-11 w-full rounded-lg border border-input bg-background px-4 text-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
                aria-label="Buscar categoría"
            />
            <div class="grid grid-cols-3 gap-3 sm:grid-cols-4 lg:grid-cols-6">
                <Link
                    v-for="c in filtered"
                    :key="c.id"
                    :href="route('client.requests.create', { category_id: c.id })"
                    class="flex flex-col items-center gap-2 rounded-xl border bg-card p-3 text-center text-xs font-medium transition hover:-translate-y-0.5 hover:border-primary/30 hover:shadow-md hover:shadow-primary/5"
                >
                    <span :class="['grid size-11 place-items-center rounded-xl', toneChip[toneCycle[categories.indexOf(c) % toneCycle.length]]]">
                        <component :is="categoryIcon(c.icon)" class="size-6" />
                    </span>
                    {{ c.name }}
                </Link>
            </div>
            <p v-if="filtered.length === 0" class="text-center text-sm text-muted-foreground">No encontramos esa categoría.</p>
        </div>
    </AppLayout>
</template>
