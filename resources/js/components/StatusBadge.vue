<script setup lang="ts">
import { computed } from 'vue';

const props = defineProps<{ status: string; label: string }>();

// Estado siempre con texto (nunca solo color).
const tone = computed(() => {
    if (['published', 'receiving_offers', 'pending'].includes(props.status)) return 'border-blue-200 bg-blue-50 text-blue-800 dark:border-blue-900 dark:bg-blue-950/40 dark:text-blue-200';
    if (['awaiting_professional_confirmation', 'offer_selected', 'selected'].includes(props.status)) return 'border-amber-200 bg-amber-50 text-amber-800 dark:border-amber-900 dark:bg-amber-950/40 dark:text-amber-200';
    if (['confirmed', 'in_progress', 'completed'].includes(props.status)) return 'border-emerald-200 bg-emerald-50 text-emerald-800 dark:border-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-200';
    if (['cancelled', 'rejected', 'disputed', 'suspended'].includes(props.status)) return 'border-rose-200 bg-rose-50 text-rose-800 dark:border-rose-900 dark:bg-rose-950/40 dark:text-rose-200';
    return 'border-border bg-muted text-muted-foreground';
});
</script>

<template>
    <span :class="['inline-flex items-center rounded-full border px-2 py-0.5 text-xs font-medium', tone]">{{ label }}</span>
</template>
