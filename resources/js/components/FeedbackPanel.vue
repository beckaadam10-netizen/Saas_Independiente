<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { useForm } from '@inertiajs/vue3';
import { Star } from 'lucide-vue-next';
import { ref } from 'vue';

const props = defineProps<{
    hiring: {
        id: number; can_review: boolean; reviewed: boolean; can_complain: boolean;
        complaint: { status: string; status_label: string; resolution: string | null } | null;
        complaint_types: Record<string, string>;
    };
    revieweeLabel: string;
}>();
const keep = { preserveScroll: true };
const review = useForm({ rating: 0, comment: '' });
const hover = ref(0);
const labels = ['', 'Muy malo', 'Malo', 'Regular', 'Bueno', 'Excelente'];
const sendReview = () => review.post(route('hirings.review', props.hiring.id), keep);
const showComplaint = ref(false);
const complaint = useForm({ type: 'other', description: '' });
const sendComplaint = () => complaint.post(route('hirings.complaint', props.hiring.id), { ...keep, onSuccess: () => (showComplaint.value = false) });
</script>

<template>
    <div class="space-y-3 border-t pt-3">
        <form v-if="hiring.can_review" class="space-y-3 rounded-xl border border-amber-200 bg-amber-50/60 p-4 dark:border-amber-500/30 dark:bg-amber-500/5" @submit.prevent="sendReview">
            <div>
                <p class="font-semibold">El trabajo terminó. ¿Cómo te fue?</p>
                <p class="text-sm text-muted-foreground">Califica {{ revieweeLabel }}. Tu opinión ayuda a otros usuarios.</p>
            </div>
            <div class="flex items-center gap-3">
                <div class="flex gap-1" role="radiogroup" aria-label="Calificación" @mouseleave="hover = 0">
                    <button
                        v-for="n in 5"
                        :key="n"
                        type="button"
                        role="radio"
                        :aria-checked="review.rating === n"
                        :aria-label="`${n} de 5 estrellas`"
                        class="rounded transition hover:scale-110 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
                        @mouseenter="hover = n"
                        @click="review.rating = n"
                    >
                        <Star :class="['size-8', n <= (hover || review.rating) ? 'fill-amber-400 text-amber-400' : 'text-muted-foreground/40']" />
                    </button>
                </div>
                <span class="text-sm font-medium text-amber-700 dark:text-amber-300">{{ labels[hover || review.rating] }}</span>
            </div>
            <textarea
                v-model="review.comment"
                maxlength="1000"
                class="min-h-20 w-full rounded-md border border-input bg-background px-3 py-2 text-sm"
                placeholder="Cuéntanos tu experiencia (opcional)"
                aria-label="Comentario (opcional)"
            />
            <InputError :message="review.errors.rating || review.errors.comment" />
            <Button :disabled="!review.rating || review.processing">Enviar calificación</Button>
        </form>
        <p v-else-if="hiring.reviewed" class="flex items-center gap-2 text-sm text-muted-foreground"><Star class="size-4 fill-amber-400 text-amber-400" /> Ya calificaste este trabajo. ¡Gracias!</p>

        <p v-if="hiring.complaint" class="text-sm">
            Reclamo: <strong>{{ hiring.complaint.status_label }}</strong>
            <span v-if="hiring.complaint.resolution" class="block text-muted-foreground">{{ hiring.complaint.resolution }}</span>
        </p>
        <template v-if="hiring.can_complain">
            <button v-if="!showComplaint" type="button" class="text-xs text-muted-foreground underline" @click="showComplaint = true">¿Tuviste un problema? Hacer un reclamo</button>
            <form v-else class="space-y-2" @submit.prevent="sendComplaint">
                <select v-model="complaint.type" class="h-9 w-full rounded-md border border-input bg-background px-2 text-sm" aria-label="Tipo de reclamo">
                    <option v-for="(label, value) in hiring.complaint_types" :key="value" :value="value">{{ label }}</option>
                </select>
                <textarea v-model="complaint.description" maxlength="3000" required class="min-h-20 w-full rounded-md border border-input bg-background px-3 py-2 text-sm" placeholder="Cuéntanos qué pasó (mínimo 15 caracteres)" />
                <InputError :message="complaint.errors.description" />
                <div class="flex gap-2">
                    <Button size="sm" :disabled="complaint.processing">Enviar reclamo</Button>
                    <Button size="sm" type="button" variant="ghost" @click="showComplaint = false">Cancelar</Button>
                </div>
            </form>
        </template>
    </div>
</template>
