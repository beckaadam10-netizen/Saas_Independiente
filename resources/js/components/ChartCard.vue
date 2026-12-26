<script setup lang="ts">
import { BarChart3, Table2 } from 'lucide-vue-next';
import { ref } from 'vue';

defineProps<{ title: string; subtitle?: string; empty?: boolean }>();
// Cada gráfico tiene su vista de tabla: los valores nunca dependen solo del color o del tooltip.
const asTable = ref(false);
</script>

<template>
    <section class="flex flex-col rounded-xl border p-4">
        <header class="mb-3 flex items-start justify-between gap-2">
            <div>
                <h2 class="font-semibold">{{ title }}</h2>
                <p v-if="subtitle" class="text-xs text-muted-foreground">{{ subtitle }}</p>
            </div>
            <button v-if="!empty" type="button" class="inline-flex items-center gap-1 rounded-md px-2 py-1 text-xs text-muted-foreground hover:bg-muted" :aria-pressed="asTable" @click="asTable = !asTable">
                <BarChart3 v-if="asTable" class="h-3.5 w-3.5" /><Table2 v-else class="h-3.5 w-3.5" /> {{ asTable ? 'Ver gráfico' : 'Ver tabla' }}
            </button>
        </header>
        <p v-if="empty" class="flex flex-1 items-center justify-center py-10 text-sm text-muted-foreground">Sin datos en este período.</p>
        <div v-else-if="asTable" class="overflow-x-auto"><slot name="table" /></div>
        <div v-else class="flex-1"><slot /></div>
    </section>
</template>
