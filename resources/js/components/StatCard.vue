<script setup lang="ts">
import { toneChip, type Tone } from '@/lib/tones';
import { Link } from '@inertiajs/vue3';
import type { LucideIcon } from 'lucide-vue-next';

defineProps<{ label: string; value: number | string; icon: LucideIcon; tone: Tone; href?: string; highlight?: boolean }>();
</script>

<template>
    <component
        :is="href ? Link : 'div'"
        :href="href"
        :class="[
            'group flex items-center gap-4 rounded-xl border bg-card p-4 transition',
            href && 'hover:-translate-y-0.5 hover:border-primary/30 hover:shadow-md hover:shadow-primary/5',
            highlight && 'border-amber-300 dark:border-amber-500/40',
        ]"
    >
        <span :class="['grid size-11 shrink-0 place-items-center rounded-xl', toneChip[tone]]"><component :is="icon" class="size-5" /></span>
        <div class="min-w-0">
            <p class="truncate text-sm text-muted-foreground">{{ label }}</p>
            <p class="text-2xl font-semibold tabular-nums">{{ value }}</p>
        </div>
    </component>
</template>
