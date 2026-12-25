<script setup lang="ts">
import { Button } from '@/components/ui/button';
import { router } from '@inertiajs/vue3';

const props = defineProps<{ hiring: { id: number; can_start: boolean; can_complete: boolean; can_cancel: boolean } }>();
const keep = { preserveScroll: true };

const start = () => router.post(route('hirings.start', props.hiring.id), {}, keep);
function complete() {
    if (confirm('¿Marcar el trabajo como completado?')) router.post(route('hirings.complete', props.hiring.id), {}, keep);
}
function cancel() {
    const reason = prompt('¿Por qué cancelas la contratación?');
    if (reason) router.post(route('hirings.cancel', props.hiring.id), { reason }, keep);
}
</script>

<template>
    <div class="flex flex-wrap gap-2">
        <Button v-if="hiring.can_start" size="sm" variant="outline" @click="start">Iniciar trabajo</Button>
        <Button v-if="hiring.can_complete" size="sm" @click="complete">Marcar completado</Button>
        <Button v-if="hiring.can_cancel" size="sm" variant="ghost" @click="cancel">Cancelar</Button>
    </div>
</template>
