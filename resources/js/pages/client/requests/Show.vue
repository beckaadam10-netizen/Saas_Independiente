<script setup lang="ts">
import PageHeader from '@/components/PageHeader.vue';
import { FileText as PageIcon } from 'lucide-vue-next';
import InputError from '@/components/InputError.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/AppLayout.vue';
import { formatBs, formatDate } from '@/lib/format';
import FeedbackPanel from '@/components/FeedbackPanel.vue';
import HiringActions from '@/components/HiringActions.vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { BadgeCheck, UserRound } from 'lucide-vue-next';

interface Offer {
    id: number; amount: string; message: string | null; status: string; accepts_budget: boolean;
    professional: { id: number; name: string; headline: string | null; photo_url: string | null; verified: boolean; years_experience: number; specialties: string[] };
}
const props = defineProps<{
    request: {
        id: number; title: string; description: string; category: string; specialty: string | null; budget: string; needed_on: string | null;
        status: string; status_label: string; location: { label: string | null }; radius_km: number; photos: string[];
        can_cancel: boolean; can_select: boolean; offers: Offer[]; confirmation_due_at: string | null;
        hiring: { id: number; status: string; status_label: string; agreed_amount: string; cancellation_reason: string | null;
            can_start: boolean; can_complete: boolean; can_cancel: boolean; contact: { name: string; phone: string | null; profile_id: number } } | null;
    };
}>();
const page = usePage();
const keep = { preserveScroll: true };

function select(o: Offer) {
    if (confirm(`¿Elegir a ${o.professional.name} por ${formatBs(o.amount)}? Luego el profesional debe confirmar.`)) {
        router.post(route('client.requests.select', [props.request.id, o.id]), {}, keep);
    }
}
function cancel() {
    if (confirm('¿Cancelar esta solicitud?')) router.post(route('client.requests.cancel', props.request.id), {}, keep);
}
</script>

<template>
    <Head :title="request.title" />
    <AppLayout :breadcrumbs="[{ title: 'Mis solicitudes', href: '/cliente/solicitudes' }, { title: request.title, href: '#' }]">
        <div class="mx-auto flex w-full max-w-3xl flex-col gap-5 p-4">
            <div class="flex flex-wrap items-start justify-between gap-2">
                <div>
                    <PageHeader :icon="PageIcon" tone="indigo">{{ request.title }}</PageHeader>
                    <p class="text-sm text-muted-foreground">{{ request.category }}<span v-if="request.specialty"> · {{ request.specialty }}</span></p>
                </div>
                <StatusBadge :status="request.status" :label="request.status_label" />
            </div>

            <dl class="grid grid-cols-2 gap-3 rounded-xl border p-4 text-sm sm:grid-cols-3">
                <div><dt class="text-muted-foreground">Tu presupuesto</dt><dd class="font-semibold">{{ formatBs(request.budget) }}</dd></div>
                <div v-if="request.needed_on"><dt class="text-muted-foreground">Para</dt><dd>{{ formatDate(request.needed_on) }}</dd></div>
                <div><dt class="text-muted-foreground">Radio</dt><dd>{{ request.radius_km }} km</dd></div>
            </dl>
            <p class="whitespace-pre-line">{{ request.description }}</p>
            <div v-if="request.photos.length" class="grid grid-cols-3 gap-2 sm:grid-cols-4">
                <a v-for="src in request.photos" :key="src" :href="src" target="_blank" rel="noopener"><img :src="src" alt="Foto de la solicitud" class="aspect-square w-full rounded-lg border object-cover" /></a>
            </div>

            <section v-if="request.hiring" class="space-y-3 rounded-xl border-2 border-emerald-500 p-4">
                <div class="flex items-center justify-between">
                    <h2 class="text-lg font-semibold">Contratación confirmada</h2>
                    <StatusBadge :status="request.hiring.status" :label="request.hiring.status_label" />
                </div>
                <div class="grid gap-1 text-sm">
                    <p><span class="text-muted-foreground">Profesional:</span> <Link :href="route('professionals.show', request.hiring.contact.profile_id)" class="underline">{{ request.hiring.contact.name }}</Link></p>
                    <p v-if="request.hiring.contact.phone"><span class="text-muted-foreground">Teléfono:</span> <a :href="`tel:${request.hiring.contact.phone}`" class="underline">{{ request.hiring.contact.phone }}</a></p>
                    <p><span class="text-muted-foreground">Precio acordado:</span> {{ formatBs(request.hiring.agreed_amount) }}</p>
                    <p class="text-xs text-muted-foreground">Coordina directamente con el profesional y págale a él. Metaline no cobra ni administra el pago del servicio.</p>
                </div>
                <p v-if="request.hiring.cancellation_reason" class="text-sm text-muted-foreground">Motivo de cancelación: {{ request.hiring.cancellation_reason }}</p>
                <HiringActions :hiring="request.hiring" />
                <FeedbackPanel :hiring="request.hiring as any" reviewee-label="al profesional" />
            </section>

            <section v-else class="space-y-3">                <h2 class="font-semibold">Ofertas ({{ request.offers.length }})</h2>
                <InputError :message="(page.props.errors as Record<string, string>)?.offer" />
                <p v-if="!request.offers.length" class="rounded-xl border border-dashed p-6 text-center text-sm text-muted-foreground">
                    Todavía no hay ofertas. Los profesionales cercanos ya pueden ver tu solicitud.
                </p>
                <ul v-else class="space-y-3">
                    <li v-for="o in request.offers" :key="o.id" :class="['rounded-xl border p-4', o.status === 'selected' && 'border-primary']">
                        <div class="flex items-center gap-3">
                            <img v-if="o.professional.photo_url" :src="o.professional.photo_url" :alt="o.professional.name" class="h-12 w-12 rounded-full object-cover" />
                            <span v-else class="flex h-12 w-12 items-center justify-center rounded-full bg-muted"><UserRound class="h-5 w-5 text-muted-foreground" /></span>
                            <div class="min-w-0 flex-1">
                                <Link :href="route('professionals.show', o.professional.id)" class="flex items-center gap-1 font-medium hover:underline">
                                    {{ o.professional.name }} <BadgeCheck v-if="o.professional.verified" class="h-4 w-4 text-emerald-600" aria-label="Verificado" />
                                </Link>
                                <p class="truncate text-xs text-muted-foreground">{{ o.professional.headline || o.professional.specialties.join(', ') }} · {{ o.professional.years_experience }} años</p>
                            </div>
                            <div class="text-right">
                                <p class="text-lg font-semibold">{{ formatBs(o.amount) }}</p>
                                <p class="text-xs text-muted-foreground">{{ o.accepts_budget ? 'Acepta tu precio' : 'Contraoferta' }}</p>
                            </div>
                        </div>
                        <p v-if="o.message" class="mt-2 text-sm">{{ o.message }}</p>
                        <div class="mt-3 flex justify-end">
                            <Button v-if="request.can_select && o.status === 'pending'" size="sm" @click="select(o)">Elegir esta oferta</Button>
                            <span v-else-if="o.status === 'selected'" class="text-sm font-medium">Elegida · esperando confirmación del profesional{{ request.confirmation_due_at ? ' (hasta el ' + formatDate(request.confirmation_due_at) + ')' : '' }}</span>
                        </div>
                    </li>
                </ul>
            </section>

            <Button v-if="request.can_cancel" variant="outline" class="self-start" @click="cancel">Cancelar solicitud</Button>
        </div>
    </AppLayout>
</template>
