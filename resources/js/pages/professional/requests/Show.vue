<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import MapView from '@/components/MapView.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/AppLayout.vue';
import { formatBs, formatDate, formatKm } from '@/lib/format';
import { Head, router, useForm } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps<{
    request: {
        id: number; title: string; description: string; category: string; specialty: string | null; budget: string; needed_on: string | null;
        status: string; status_label: string; client_first_name: string; distance_km: number | null; approx_location: { lat: number; lng: number };
        photos: string[]; my_offer: { amount: string; message: string | null; status: string; status_label: string } | null;
    };
}>();

const canEdit = computed(() => !props.request.my_offer || ['pending', 'withdrawn'].includes(props.request.my_offer.status));
const form = useForm({ amount: props.request.my_offer?.amount ?? props.request.budget, message: props.request.my_offer?.message ?? '' });
const keep = { preserveScroll: true };

function acceptBudget() {
    form.amount = props.request.budget;
    submit();
}
function submit() {
    form.transform((d) => ({ ...d, amount: String(d.amount).replace(',', '.') })).post(route('professional.requests.offer', props.request.id), keep);
}
function withdraw() {
    if (confirm('¿Retirar tu oferta?')) router.delete(route('professional.requests.withdraw', props.request.id), keep);
}
const marker = computed(() => [{ ...props.request.approx_location, label: 'Ubicación aproximada' }]);
</script>

<template>
    <Head :title="request.title" />
    <AppLayout :breadcrumbs="[{ title: 'Solicitudes', href: '/profesional/solicitudes' }, { title: request.title, href: '#' }]">
        <div class="mx-auto flex w-full max-w-3xl flex-col gap-5 p-4">
            <div class="flex flex-wrap items-start justify-between gap-2">
                <div>
                    <h1 class="text-xl font-semibold">{{ request.title }}</h1>
                    <p class="text-sm text-muted-foreground">{{ request.category }}<span v-if="request.specialty"> · {{ request.specialty }}</span> · {{ request.client_first_name }}</p>
                </div>
                <StatusBadge :status="request.status" :label="request.status_label" />
            </div>

            <dl class="grid grid-cols-2 gap-3 rounded-xl border p-4 text-sm sm:grid-cols-3">
                <div><dt class="text-muted-foreground">Presupuesto del cliente</dt><dd class="text-lg font-semibold">{{ formatBs(request.budget) }}</dd></div>
                <div><dt class="text-muted-foreground">Distancia</dt><dd>{{ formatKm(request.distance_km) }}</dd></div>
                <div v-if="request.needed_on"><dt class="text-muted-foreground">Para</dt><dd>{{ formatDate(request.needed_on) }}</dd></div>
            </dl>
            <p class="whitespace-pre-line">{{ request.description }}</p>
            <div v-if="request.photos.length" class="grid grid-cols-3 gap-2 sm:grid-cols-4">
                <a v-for="src in request.photos" :key="src" :href="src" target="_blank" rel="noopener"><img :src="src" alt="Foto de la solicitud" class="aspect-square w-full rounded-lg border object-cover" /></a>
            </div>
            <div class="h-56"><MapView :center="request.approx_location" :markers="marker" :zoom="13" label="Ubicación aproximada de la solicitud" /></div>
            <p class="-mt-3 text-xs text-muted-foreground">Ubicación aproximada. La dirección y el contacto se comparten al confirmar la contratación.</p>

            <section class="space-y-3 rounded-xl border p-4">
                <div class="flex items-center justify-between">
                    <h2 class="font-semibold">Tu oferta</h2>
                    <StatusBadge v-if="request.my_offer" :status="request.my_offer.status" :label="request.my_offer.status_label" />
                </div>
                <form v-if="canEdit" class="space-y-3" @submit.prevent="submit">
                    <Button type="button" variant="outline" class="w-full" :disabled="form.processing" @click="acceptBudget">Aceptar {{ formatBs(request.budget) }}</Button>
                    <div class="grid gap-2">
                        <Label for="amount">O propone otro monto (Bs)</Label>
                        <Input id="amount" v-model="form.amount" inputmode="decimal" required />
                        <InputError :message="form.errors.amount" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="message">Mensaje (opcional)</Label>
                        <Input id="message" v-model="form.message" maxlength="1000" placeholder="Ej. Puedo ir hoy por la tarde." />
                    </div>
                    <div class="flex gap-2">
                        <Button :disabled="form.processing">{{ request.my_offer?.status === 'pending' ? 'Actualizar oferta' : 'Enviar oferta' }}</Button>
                        <Button v-if="request.my_offer?.status === 'pending'" type="button" variant="ghost" @click="withdraw">Retirar oferta</Button>
                    </div>
                </form>
                <p v-else class="text-sm">Ofertaste {{ formatBs(request.my_offer?.amount) }}.</p>
                <p class="text-xs text-muted-foreground">Enviar ofertas es gratis. Solo se descuentan créditos si el cliente te elige y tú confirmas el trabajo.</p>
            </section>
        </div>
    </AppLayout>
</template>
