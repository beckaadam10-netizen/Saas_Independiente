<script setup lang="ts">
import type { SharedData } from '@/types';
import { usePage } from '@inertiajs/vue3';
import { AlertTriangle, CheckCircle2, X } from 'lucide-vue-next';
import { ref, watch } from 'vue';

const page = usePage<SharedData>();
const visible = ref(true);
let timer: ReturnType<typeof setTimeout> | undefined;

// Se observa el objeto de props (cambia en cada visita) para que mensajes iguales seguidos se vuelvan a mostrar.
watch(
    () => page.props,
    (props) => {
        visible.value = true;
        clearTimeout(timer);
        if (props.flash?.success && !props.flash?.error) timer = setTimeout(() => (visible.value = false), 4000);
    },
    { immediate: true },
);
</script>

<template>
    <div v-if="visible && (page.props.flash?.success || page.props.flash?.error)" class="px-4 pt-4">
        <div
            role="status"
            :class="[
                'flex items-start gap-3 rounded-lg border px-4 py-3 text-sm',
                page.props.flash?.error
                    ? 'border-red-200 bg-red-50 text-red-800 dark:border-red-900/50 dark:bg-red-950/40 dark:text-red-200'
                    : 'border-emerald-200 bg-emerald-50 text-emerald-800 dark:border-emerald-900/50 dark:bg-emerald-950/40 dark:text-emerald-200',
            ]"
        >
            <AlertTriangle v-if="page.props.flash?.error" class="mt-0.5 h-4 w-4 shrink-0" />
            <CheckCircle2 v-else class="mt-0.5 h-4 w-4 shrink-0" />
            <p class="flex-1">{{ page.props.flash?.error ?? page.props.flash?.success }}</p>
            <button type="button" class="opacity-60 hover:opacity-100" aria-label="Cerrar" @click="visible = false"><X class="h-4 w-4" /></button>
        </div>
    </div>
</template>
