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
    specialties: string[]; distance_km: number | null; markers: MapPoint[]; sponsored: boolean; featured: boolean; cv_highlighted: boolean; rating: { avg: number | null; count: number };
}
const props = defineProps<{
    location: { lat: number; lng: number; label: string | null } | null;
    categories: { id: number; name: string }[];
    categoryId: number | null;
    scope: 'cobertura' | 'todos';
    radius: number | null;
    radii: number[];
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
// Filtros en la URL: categoría y alcance ("todos" muestra a todos los disponibles en la aplicación).
function go(params: { category_id?: number | string | null; alcance?: string; radio?: number | null }) {
    const next = { category_id: props.categoryId, alcance: props.scope, radio: props.radius, ...params };
    const query: Record<string, string | number> = {};
    if (next.category_id) query.category_id = next.category_id;
    if (next.alcance === 'todos') query.alcance = 'todos';
    if (next.radio) query.radio = next.radio;
    router.get(route('client.nearby'), query, { preserveScroll: true, replace: true });
}
const filter = (e: Event) => go({ category_id: (e.target as HTMLSelectElement).value || null });

const markers = computed(() =>
    props.professionals.flatMap((p) => p.markers.map((m) => ({ ...m, label: p.headline ? `${p.name} · ${p.headline}` : p.name, href: route('professionals.show', p.id) }))),
);
const emptyText = computed(() => {
    if (props.scope === 'todos') return props.radius ? 'No hay profesionales disponibles a esa distancia. Prueba con un radio mayor.' : 'No hay profesionales disponibles en esta categoría.';
    return props.radius
        ? 'No hay profesionales que atiendan tu zona a esa distancia. Prueba con un radio mayor o con "Todos en el mapa".'
        : 'No hay profesionales disponibles que atiendan tu zona en esta categoría. Prueba con "Todos en el mapa".';
});
// Círculo del radio elegido alrededor del cliente.
const radiusCircle = computed(() => (props.radius && props.location ? [{ lat: props.location.lat, lng: props.location.lng, radiusKm: props.radius, label: `Radio de ${props.radius} km` }] : []));
const youAreHere = computed(() => (picked.value ? { ...picked.value, label: 'Tu ubicación' } : null));
</script>

<template>
    <Head title="Profesionales cerca" />
    <AppLayout :breadcrumbs="[{ title: 'Profesionales cerca', href: '/cliente/cerca' }]">
        <div class="flex flex-1 flex-col gap-4 p-4">
            <div class="flex flex-wrap items-center gap-2">
                <PageHeader :icon="PageIcon" tone="sky" class="mr-auto">{{ scope === 'todos' ? 'Todos los profesionales' : 'Profesionales cerca de ti' }}</PageHeader>
                <div class="inline-flex rounded-lg border bg-card p-1" role="group" aria-label="Qué profesionales ver">
                    <button
                        v-for="opt in [{ v: 'cobertura', t: 'Me atienden' }, { v: 'todos', t: 'Todos en el mapa' }]"
                        :key="opt.v"
                        type="button"
                        :aria-pressed="scope === opt.v"
                        :class="['rounded-md px-3 py-1.5 text-sm font-medium transition', scope === opt.v ? 'bg-primary text-primary-foreground shadow-sm' : 'text-muted-foreground hover:text-foreground']"
                        @click="go({ alcance: opt.v })"
                    >
                        {{ opt.t }}
                    </button>
                </div>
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
                <MapView :center="picked" :markers="markers" :circles="radiusCircle" :selected="youAreHere" :pickable="editing" :zoom="12" :fit-markers="(scope === 'todos' || !!radius) && !editing" label="Mapa de profesionales" @pick="pick" />
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <span class="text-sm text-muted-foreground">Distancia:</span>
                <div class="inline-flex flex-wrap rounded-lg border bg-card p-1" role="group" aria-label="Radio de búsqueda">
                    <button
                        v-for="r in [null, ...radii]"
                        :key="r ?? 'todos'"
                        type="button"
                        :disabled="!location"
                        :aria-pressed="radius === r"
                        :class="[
                            'rounded-md px-3 py-1.5 text-sm font-medium tabular-nums transition disabled:cursor-not-allowed disabled:opacity-50',
                            radius === r ? 'bg-primary text-primary-foreground shadow-sm' : 'text-muted-foreground hover:text-foreground',
                        ]"
                        @click="go({ radio: r })"
                    >
                        {{ r ? `${r} km` : 'Sin límite' }}
                    </button>
                </div>
                <span v-if="!location" class="text-xs text-muted-foreground">Guarda tu ubicación para filtrar por distancia.</span>
                <span v-else class="text-xs text-muted-foreground">{{ professionals.length }} {{ professionals.length === 1 ? 'profesional' : 'profesionales' }}{{ radius ? ` a menos de ${radius} km` : '' }}</span>
            </div>
            <p class="text-xs text-muted-foreground">Las ubicaciones de los profesionales son aproximadas. Toca un punto para ver su perfil.<span v-if="scope === 'todos'"> En "Todos" aparecen también los que no atienden tu zona.</span></p>

            <p v-if="!location && scope === 'cobertura'" class="rounded-xl border border-dashed p-6 text-center text-sm text-muted-foreground">Guarda tu ubicación para ver profesionales cercanos.</p>
            <p v-else-if="professionals.length === 0" class="rounded-xl border border-dashed p-6 text-center text-sm text-muted-foreground">
                {{ emptyText }}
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
                        <span v-if="p.distance_km !== null" class="text-sm text-muted-foreground">~{{ String(p.distance_km).replace('.', ',') }} km</span>
                    </Link>
                </li>
            </ul>
        </div>
    </AppLayout>
</template>
