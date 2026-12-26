<script setup lang="ts">
import type { HTMLAttributes } from 'vue';

defineOptions({
    inheritAttrs: false,
});

interface Props {
    className?: HTMLAttributes['class'];
}

defineProps<Props>();
</script>

<template>
    <!-- Marca de Metaline: una "M" geométrica. -->
    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 32 32" :class="className" v-bind="$attrs">
        <path fill="currentColor" d="M5 26V6h4.6L16 15.2 22.4 6H27v20h-4.4V13.4L16 22.8l-6.6-9.4V26H5Z" />
    </svg>
</template>
