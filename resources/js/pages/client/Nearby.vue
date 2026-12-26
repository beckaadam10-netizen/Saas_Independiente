<script setup lang="ts">
import PageHeader from '@/components/PageHeader.vue';
import { MapPin as PageIcon } from 'lucide-vue-next';
import InputError from '@/components/InputError.vue';
import MapView, { type MapPoint } from '@/components/MapView.vue';
import { Button } from '@/components/ui/button';
import { useGeolocation } from '@/composables/useGeolocation';
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { BadgeCheck, LocateFixed, UserRound } from 'lucide-vue-next';
import { computed, ref } from 'vue';

interface Pro {
    id: number; name: string; headline: string | null; photo_url: string | null; verified: boolean;
    specialties: string[]; distance_km: number; markers: MapPoint[]; sponsored: boolean; featured: boolean; cv_highlighted: boolean; rating: { avg: number | null; count: number };
}
const props = defineProps<{
    location: { lat: number; lng: number; label: string | null } | null;
    categories: { id: number; name: string }[];
    categoryId: number | null;
    professionals: Pro[];
}>();

const { locating, error: geoError, locate } = useGeolocation();
const editing = ref(!props.location);
const picked = ref<MapPoint | null>(props.location ? { lat: props.location.lat, lng: props.location.lng } : null);
const form = useForm({ lat: 0, lng: 0, label: props.location?.label ?? '' });

function pick(p: MapPoint) {
    picked.value = p;
}
function saveLocation() {
    if (!picked.value) return;
    form.lat = Number(picked.value.lat.toFixed(7));
    form.lng = Number(picked.value.lng.toFixed(7));
    form.put(route('client.location'), { preserveScroll: true, onSuccess: () => (editing.value = false) });
}
function filter(e: Event) {
    const value = (e.target as HTMLSelectElement).value;
    router.get(route('client.nearby'), value ? { category_id: value } : {}, { preserveScroll: true, replace: true });
}

const markers = computed(() => props.professionals.flatMap((p) => p.markers.map((m) => ({ ...m, label: p.name }))));
const youAreHere = computed(() => (picked.value ? { ...picked.value, label: 'Tu ubicación' } : null));
</script>

<template>
    <Head title="Profesionales cerca" />
    <AppLayout :breadcrumbs="[{ title: 'Profesionales cerca', href: '/cliente/cerca' }]">
        <div class="flex flex-1 flex-col gap-4 p-4">
            <div class="flex flex-wrap items-center gap-2">
                <PageHeader :icon="PageIcon" tone="sky" class="mr-auto">Profesionales cerca de ti</PageHeader>
                <select class="h-10 rounded-md border border-input bg-background px-3 text-sm" aria-label="Categoría" :value="categoryId ?? ''" @change="filter">
                    <option value="">Todas las categorías</option>
                    <option v-for="c in categories" :key="c.id" :value="c.id">{{ c.name }}</option>
                </select>
                <Button v-if="!editing" variant="outline" @click="editing = true">Cambiar ubicación</Button>
            </div>

            <div v-if="editing" class="space-y-2 rounded-xl border p-3">
                <p class="text-sm">Marca en el mapa dónde necesitas el servicio, o usa tu ubicación actual.</p>
                <div class="flex flex-wrap gap-2">
                    <Button type="button" variant="outline" :disabled="locating" @click="locate((lat, lng) => pick({ lat, lng }))">
                        <LocateFixed class="mr-1 h-4 w-4" /> {{ locating ? 'Ubicando…' : 'Usar mi ubicación' }}
                    </Button>
                    <Button :disabled="!picked || form.processing" @click="saveLocation">Guardar ubicación</Button>
                </div>
                <InputError :message="geoError ?? form.errors.lat ?? form.errors.lng" />
            </div>

            <div class="h-72 sm:h-96">
                <MapView :center="picked" :markers="markers" :selected="youAreHere" :pickable="editing" :zoom="12" label="Mapa de profesionales cercanos" @pick="pick" />
            </div>
            <p class="text-xs text-muted-foreground">Las ubicaciones de los profesionales son aproximadas.</p>

            <p v-if="!location" class="rounded-xl border border-dashed p-6 text-center text-sm text-muted-foreground">Guarda tu ubicación para ver profesionales cercanos.</p>
            <p v-else-if="professionals.length === 0" class="rounded-xl border border-dashed p-6 text-center text-sm text-muted-foreground">
                No hay profesionales disponibles que atiendan tu zona en esta categoría.
            </p>
            <ul v-else class="divide-y rounded-xl border">
                <li v-for="p in professionals" :key="p.id">
                    <Link :href="route('professionals.show', p.id)" class="flex items-center gap-3 px-4 py-3 hover:bg-muted">
                        <img v-if="p.photo_url" :src="p.photo_url" :alt="p.name" class="h-12 w-12 rounded-full object-cover" />
                        <span v-else class="flex h-12 w-12 items-center justify-center rounded-full bg-muted"><UserRound class="h-5 w-5 text-muted-foreground" /></span>
                        <span class="min-w-0 flex-1">
                            <span class="flex items-center gap-1 font-medium">{{ p.name }} <BadgeCheck v-if="p.verified" class="h-4 w-4 text-emerald-600" aria-label="Verificado" />
                                <span v-if="p.sponsored" class="rounded border px-1.5 py-0.5 text-[10px] font-medium uppercase tracking-wide text-muted-foreground">Patrocinado</span></span>
                            <span class="block truncate text-sm text-muted-foreground">{{ p.headline || p.specialties.join(', ') }}</span>
                        </span>
                        <span v-if="p.rating.count" class="text-xs">★ {{ String(p.rating.avg).replace('.', ',') }}</span>
                        <span class="text-sm text-muted-foreground">~{{ String(p.distance_km).replace('.', ',') }} km</span>
                    </Link>
                </li>
            </ul>
        </div>
    </AppLayout>
</template>
