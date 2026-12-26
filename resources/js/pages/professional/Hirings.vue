<script setup lang="ts">
import PageHeader from '@/components/PageHeader.vue';
import { Handshake as PageIcon } from 'lucide-vue-next';
import FeedbackPanel from '@/components/FeedbackPanel.vue';
import HiringActions from '@/components/HiringActions.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { formatBs, formatDate } from '@/lib/format';
import { Head, Link } from '@inertiajs/vue3';
import { MapPin, Phone } from 'lucide-vue-next';

interface Hiring {
    id: number; status: string; status_label: string; agreed_amount: string; confirmed_at: string; credits_charged: number;
    cancellation_reason: string | null; can_start: boolean; can_complete: boolean; can_cancel: boolean;
    request: { id: number; title: string; category: string | null };
    contact: { name: string; phone: string | null; address: string | null; location: { lat: number; lng: number } };
}
defineProps<{ hirings: { data: Hiring[] } }>();
const mapUrl = (l: { lat: number; lng: number }) => `https://www.openstreetmap.org/?mlat=${l.lat}&mlon=${l.lng}#map=17/${l.lat}/${l.lng}`;
</script>

<template>
    <Head title="Mis contrataciones" />
    <AppLayout :breadcrumbs="[{ title: 'Contrataciones', href: '/profesional/contrataciones' }]">
        <div class="mx-auto flex w-full max-w-3xl flex-col gap-4 p-4">
            <PageHeader :icon="PageIcon" tone="emerald">Mis contrataciones</PageHeader>
            <p v-if="!hirings.data.length" class="rounded-xl border border-dashed p-8 text-center text-sm text-muted-foreground">Todavía no tienes contrataciones confirmadas.</p>
            <article v-for="h in hirings.data" :key="h.id" class="space-y-3 rounded-xl border p-4">
                <div class="flex flex-wrap items-start justify-between gap-2">
                    <div>
                        <Link :href="route('professional.requests.show', h.request.id)" class="font-semibold hover:underline">{{ h.request.title }}</Link>
                        <p class="text-xs text-muted-foreground">{{ h.request.category }} · confirmada el {{ formatDate(h.confirmed_at) }} · {{ h.credits_charged }} créditos</p>
                    </div>
                    <StatusBadge :status="h.status" :label="h.status_label" />
                </div>
                <div class="grid gap-2 rounded-lg bg-muted/50 p-3 text-sm sm:grid-cols-2">
                    <p><span class="text-muted-foreground">Cliente:</span> {{ h.contact.name }}</p>
                    <p v-if="h.contact.phone" class="flex items-center gap-1"><Phone class="h-4 w-4" /><a :href="`tel:${h.contact.phone}`" class="underline">{{ h.contact.phone }}</a></p>
                    <p v-if="h.contact.address" class="sm:col-span-2">{{ h.contact.address }}</p>
                    <a :href="mapUrl(h.contact.location)" target="_blank" rel="noopener" class="flex items-center gap-1 underline"><MapPin class="h-4 w-4" /> Ver ubicación exacta</a>
                    <p><span class="text-muted-foreground">Precio acordado:</span> {{ formatBs(h.agreed_amount) }} <span class="text-xs text-muted-foreground">(lo paga el cliente directo a ti)</span></p>
                </div>
                <p v-if="h.cancellation_reason" class="text-sm text-muted-foreground">Motivo de cancelación: {{ h.cancellation_reason }}</p>
                <HiringActions :hiring="h" />
                <FeedbackPanel :hiring="h as any" reviewee-label="al cliente" />
            </article>
        </div>
    </AppLayout>
</template>
