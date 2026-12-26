<script setup lang="ts">
import PageHeader from '@/components/PageHeader.vue';
import { PencilLine as PageIcon } from 'lucide-vue-next';
import InputError from '@/components/InputError.vue';
import MapView, { type MapPoint } from '@/components/MapView.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useGeolocation } from '@/composables/useGeolocation';
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, useForm } from '@inertiajs/vue3';
import { LocateFixed } from 'lucide-vue-next';
import { computed, ref } from 'vue';

interface Category { id: number; name: string; children: { id: number; name: string }[] }
const props = defineProps<{
    categories: Category[];
    specialties: { id: number; category_id: number; name: string }[];
    categoryId: number | null;
    location: { lat: number; lng: number; label: string | null } | null;
    limits: { default_radius: number; max_radius: number; attachments: number };
}>();

const { locating, error: geoError, locate } = useGeolocation();
const picked = ref<MapPoint | null>(props.location ? { lat: props.location.lat, lng: props.location.lng } : null);
const today = new Date().toLocaleDateString('en-CA');
const field = 'flex w-full rounded-md border border-input bg-background px-3 py-2 text-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring';

const form = useForm({
    category_id: props.categoryId,
    specialty_id: null as number | null,
    title: '',
    description: '',
    budget: '',
    needed_on: '',
    address_label: props.location?.label ?? '',
    radius_km: props.limits.default_radius,
    lat: 0,
    lng: 0,
    photos: [] as File[],
});

const categoryIds = computed(() => {
    const c = props.categories.find((x) => x.id === form.category_id);
    return c ? [c.id, ...c.children.map((s) => s.id)] : [];
});
const specialtyOptions = computed(() => props.specialties.filter((s) => categoryIds.value.includes(s.category_id)));
const circle = computed(() => (picked.value ? [{ ...picked.value, radiusKm: form.radius_km, label: 'Radio de búsqueda' }] : []));

function onPhotos(e: Event) {
    form.photos = Array.from((e.target as HTMLInputElement).files ?? []).slice(0, props.limits.attachments);
}
function submit() {
    if (picked.value) {
        form.lat = Number(picked.value.lat.toFixed(7));
        form.lng = Number(picked.value.lng.toFixed(7));
    }
    form.post(route('client.requests.store'), { forceFormData: true });
}
</script>

<template>
    <Head title="Nueva solicitud" />
    <AppLayout :breadcrumbs="[{ title: 'Mis solicitudes', href: '/cliente/solicitudes' }, { title: 'Nueva', href: '#' }]">
        <form class="mx-auto flex w-full max-w-2xl flex-col gap-5 p-4" @submit.prevent="submit">
            <PageHeader :icon="PageIcon" tone="fuchsia">¿Qué necesitas?</PageHeader>

            <div class="grid gap-4 sm:grid-cols-2">
                <div class="grid gap-2">
                    <Label for="category">Categoría</Label>
                    <select id="category" v-model="form.category_id" :class="[field, 'h-10']" required @change="form.specialty_id = null">
                        <option :value="null" disabled>Elige una categoría</option>
                        <option v-for="c in categories" :key="c.id" :value="c.id">{{ c.name }}</option>
                    </select>
                    <InputError :message="form.errors.category_id" />
                </div>
                <div class="grid gap-2">
                    <Label for="specialty">Especialidad (opcional)</Label>
                    <select id="specialty" v-model="form.specialty_id" :class="[field, 'h-10']" :disabled="!specialtyOptions.length">
                        <option :value="null">Cualquiera de la categoría</option>
                        <option v-for="s in specialtyOptions" :key="s.id" :value="s.id">{{ s.name }}</option>
                    </select>
                    <InputError :message="form.errors.specialty_id" />
                </div>
            </div>

            <div class="grid gap-2">
                <Label for="title">Título</Label>
                <Input id="title" v-model="form.title" maxlength="120" placeholder="Ej. Cambiar tres enchufes en la cocina" required />
                <InputError :message="form.errors.title" />
            </div>
            <div class="grid gap-2">
                <Label for="description">Describe el trabajo</Label>
                <textarea id="description" v-model="form.description" :class="[field, 'min-h-28']" maxlength="3000" required placeholder="Qué pasa, qué necesitas y cualquier detalle útil." />
                <InputError :message="form.errors.description" />
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div class="grid gap-2">
                    <Label for="budget">¿Cuánto quieres pagar? (Bs)</Label>
                    <Input id="budget" v-model="form.budget" inputmode="decimal" placeholder="80" required />
                    <p class="text-xs text-muted-foreground">Los profesionales pueden aceptarlo o proponerte otro monto. Pagas directo al profesional.</p>
                    <InputError :message="form.errors.budget" />
                </div>
                <div class="grid gap-2">
                    <Label for="needed_on">¿Para cuándo? (opcional)</Label>
                    <Input id="needed_on" v-model="form.needed_on" type="date" :min="today" />
                    <InputError :message="form.errors.needed_on" />
                </div>
            </div>

            <section class="space-y-2">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <Label>¿Dónde?</Label>
                    <Button type="button" variant="outline" size="sm" :disabled="locating" @click="locate((lat, lng) => (picked = { lat, lng }))">
                        <LocateFixed class="mr-1 h-4 w-4" /> {{ locating ? 'Ubicando…' : 'Usar mi ubicación' }}
                    </Button>
                </div>
                <div class="h-64"><MapView :center="picked" :selected="picked" :circles="circle" pickable :zoom="13" label="Elige dónde necesitas el servicio" @pick="(p) => (picked = p)" /></div>
                <InputError :message="geoError ?? form.errors.lat ?? form.errors.lng" />
                <Input v-model="form.address_label" maxlength="160" placeholder="Dirección o referencia (privada)" />
                <p class="text-xs text-muted-foreground">Los profesionales solo ven una ubicación aproximada. La dirección se comparte cuando confirmas una contratación.</p>
                <label class="block text-sm">
                    Buscar profesionales hasta {{ form.radius_km }} km
                    <input v-model.number="form.radius_km" type="range" min="1" :max="limits.max_radius" class="w-full" aria-label="Radio de búsqueda" />
                </label>
            </section>

            <div class="grid gap-2">
                <Label for="photos">Fotos (opcional, hasta {{ limits.attachments }})</Label>
                <input id="photos" type="file" accept="image/jpeg,image/png,image/webp" multiple class="text-sm" @change="onPhotos" />
                <InputError :message="form.errors.photos || form.errors['photos.0']" />
            </div>

            <Button size="lg" :disabled="form.processing || !picked">Publicar solicitud</Button>
            <p class="-mt-3 text-center text-xs text-muted-foreground">Publicar es gratis.</p>
        </form>
    </AppLayout>
</template>
