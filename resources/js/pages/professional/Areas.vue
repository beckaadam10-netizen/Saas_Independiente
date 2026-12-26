<script setup lang="ts">
import PageHeader from '@/components/PageHeader.vue';
import { MapPin as PageIcon } from 'lucide-vue-next';
import InputError from '@/components/InputError.vue';
import MapView, { type MapPoint } from '@/components/MapView.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { useGeolocation } from '@/composables/useGeolocation';
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { LocateFixed, Plus, Trash2 } from 'lucide-vue-next';
import { computed, ref } from 'vue';

interface Area { id: number; label: string; lat: number; lng: number; radius_km: number }
interface Slot { weekday: number; starts_at: string; ends_at: string }

const props = defineProps<{
    areas: Area[];
    availabilities: Slot[];
    weekdays: Record<number, string>;
    limits: { areas: number; radius: number };
}>();

const keep = { preserveScroll: true };
const { locating, error: geoError, locate } = useGeolocation();

// Nueva zona
const picked = ref<MapPoint | null>(null);
const area = useForm({ label: '', lat: 0, lng: 0, radius_km: 5 });
function pick(p: MapPoint) {
    picked.value = p;
    area.lat = Number(p.lat.toFixed(7));
    area.lng = Number(p.lng.toFixed(7));
}
const circles = computed(() => [
    ...props.areas.map((a) => ({ lat: a.lat, lng: a.lng, radiusKm: a.radius_km, label: `${a.label} · ${a.radius_km} km` })),
    ...(picked.value ? [{ ...picked.value, radiusKm: area.radius_km, label: 'Nueva zona' }] : []),
]);
const center = computed(() => (props.areas[0] ? { lat: props.areas[0].lat, lng: props.areas[0].lng } : null));
const addArea = () => area.post(route('professional.areas.store'), { ...keep, onSuccess: () => { area.reset(); picked.value = null; } });
function removeArea(a: Area) {
    if (confirm(`¿Eliminar la zona "${a.label}"?`)) router.delete(route('professional.areas.destroy', a.id), keep);
}

// Horario
const slots = useForm({ slots: props.availabilities.map((s) => ({ ...s })) as Slot[] });
const addSlot = (weekday: number) => slots.slots.push({ weekday, starts_at: '08:00', ends_at: '18:00' });
const removeSlot = (i: number) => slots.slots.splice(i, 1);
const saveSlots = () => slots.put(route('professional.availability.sync'), keep);
</script>

<template>
    <Head title="Zonas y horario" />
    <AppLayout :breadcrumbs="[{ title: 'Zonas y horario', href: '/profesional/zonas' }]">
        <div class="mx-auto flex w-full max-w-4xl flex-col gap-6 p-4">
            <section class="space-y-3 rounded-xl border p-4">
                <div class="flex items-baseline justify-between">
                    <PageHeader :icon="PageIcon" tone="sky">Zonas de atención</PageHeader>
                    <span class="text-xs text-muted-foreground">{{ areas.length }} de {{ limits.areas }}</span>
                </div>
                <p class="text-sm text-muted-foreground">
                    Recibirás solicitudes de clientes dentro de estas zonas. Los clientes solo ven una ubicación aproximada, nunca el punto exacto.
                </p>
                <div class="h-80"><MapView :center="center" :circles="circles" :selected="picked" pickable label="Mapa de tus zonas de atención" @pick="pick" /></div>

                <ul v-if="areas.length" class="divide-y">
                    <li v-for="a in areas" :key="a.id" class="flex items-center gap-3 py-2">
                        <span class="flex-1">{{ a.label }} <span class="text-sm text-muted-foreground">· radio {{ a.radius_km }} km</span></span>
                        <Button variant="ghost" size="icon" :aria-label="`Eliminar ${a.label}`" @click="removeArea(a)"><Trash2 class="h-4 w-4" /></Button>
                    </li>
                </ul>

                <form v-if="areas.length < limits.areas" class="grid gap-3 sm:grid-cols-[1fr_10rem_auto_auto] sm:items-start" @submit.prevent="addArea">
                    <div>
                        <Input v-model="area.label" placeholder="Nombre (ej. Zona Sur)" required maxlength="80" />
                        <InputError :message="area.errors.label || area.errors.lat || area.errors.lng" />
                    </div>
                    <label class="text-sm">
                        Radio: {{ area.radius_km }} km
                        <input v-model.number="area.radius_km" type="range" min="1" :max="limits.radius" class="w-full" aria-label="Radio en kilómetros" />
                    </label>
                    <Button type="button" variant="outline" :disabled="locating" @click="locate((lat, lng) => pick({ lat, lng }))">
                        <LocateFixed class="mr-1 h-4 w-4" /> {{ locating ? 'Ubicando…' : 'Mi ubicación' }}
                    </Button>
                    <Button :disabled="!picked || area.processing"><Plus class="mr-1 h-4 w-4" /> Agregar zona</Button>
                </form>
                <p v-if="areas.length < limits.areas && !picked" class="text-xs text-muted-foreground">Toca el mapa para elegir el centro de la zona.</p>
                <InputError :message="geoError ?? undefined" />
            </section>

            <section class="space-y-3 rounded-xl border p-4">
                <h2 class="text-lg font-semibold">Horario de atención</h2>
                <div class="divide-y">
                    <div v-for="(name, day) in weekdays" :key="day" class="flex flex-wrap items-center gap-2 py-2">
                        <span class="w-24 text-sm font-medium">{{ name }}</span>
                        <template v-for="(s, i) in slots.slots" :key="i">
                            <span v-if="s.weekday === Number(day)" class="inline-flex items-center gap-1">
                                <Input v-model="s.starts_at" type="time" class="h-9 w-28" aria-label="Desde" />
                                –
                                <Input v-model="s.ends_at" type="time" class="h-9 w-28" aria-label="Hasta" />
                                <button type="button" class="p-1 text-muted-foreground" aria-label="Quitar franja" @click="removeSlot(i)"><Trash2 class="h-4 w-4" /></button>
                            </span>
                        </template>
                        <Button type="button" variant="ghost" size="sm" @click="addSlot(Number(day))"><Plus class="h-4 w-4" /> Franja</Button>
                    </div>
                </div>
                <InputError :message="slots.errors.slots" />
                <Button :disabled="slots.processing" @click="saveSlots">Guardar horario</Button>
            </section>
        </div>
    </AppLayout>
</template>
