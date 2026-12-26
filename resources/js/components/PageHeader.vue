<script setup lang="ts">
import { toneChip, type Tone } from '@/lib/tones';
import type { LucideIcon } from 'lucide-vue-next';

// Encabezado de pantalla: ícono en un chip del color de su sección del menú y el título.
defineProps<{ icon: LucideIcon; tone: Tone }>();
</script>

<template>
    <div class="page-header flex min-w-0 items-center gap-3">
        <span :class="['grid size-10 shrink-0 place-items-center rounded-xl', toneChip[tone]]"><component :is="icon" class="size-5" /></span>
        <h1 class="min-w-0 truncate text-xl font-semibold tracking-tight"><slot /></h1>
    </div>
</template>
