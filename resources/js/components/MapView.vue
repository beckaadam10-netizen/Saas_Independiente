<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import L from 'leaflet';
import 'leaflet/dist/leaflet.css';
import { onBeforeUnmount, onMounted, ref, watch } from 'vue';

export interface MapPoint { lat: number; lng: number; label?: string; /** Al hacer clic se abre esta página. */ href?: string }
export interface MapCircle extends MapPoint { radiusKm: number }

const props = withDefaults(
    defineProps<{
        center?: MapPoint | null;
        zoom?: number;
        circles?: MapCircle[];
        markers?: MapPoint[];
        /** Punto elegido por el usuario (se dibuja destacado). */
        selected?: MapPoint | null;
        pickable?: boolean;
        /** Ajusta la vista para que se vean todos los marcadores. */
        fitMarkers?: boolean;
        label: string;
    }>(),
    { zoom: 13, circles: () => [], markers: () => [], selected: null, pickable: false, center: null, fitMarkers: false },
);
const emit = defineEmits<{ pick: [MapPoint] }>();

// Centro por defecto: La Paz.
const FALLBACK: MapPoint = { lat: -16.5, lng: -68.15 };
const el = ref<HTMLDivElement | null>(null);
let map: L.Map | undefined;
let layer: L.LayerGroup | undefined;

function draw() {
    if (!map || !layer) return;
    layer.clearLayers();
    // Se usan círculos vectoriales (no íconos de imagen) para no depender de archivos externos.
    props.circles.forEach((c) =>
        L.circle([c.lat, c.lng], { radius: c.radiusKm * 1000, color: '#4f46e5', weight: 2, fillOpacity: 0.08 })
            .bindTooltip(c.label ?? '')
            .addTo(layer!),
    );
    props.markers.forEach((m) => {
        const marker = L.circleMarker([m.lat, m.lng], { radius: 7, color: '#ffffff', weight: 2, fillColor: '#4f46e5', fillOpacity: 1 })
            .bindTooltip(m.label ?? '')
            .addTo(layer!);
        if (m.href) marker.on('click', () => router.visit(m.href!));
    });
    if (props.selected) {
        L.circleMarker([props.selected.lat, props.selected.lng], { radius: 9, color: '#ffffff', weight: 3, fillColor: '#f47230', fillOpacity: 1 })
            .bindTooltip(props.selected.label ?? 'Punto elegido')
            .addTo(layer);
    }
    if (props.fitMarkers && (props.markers.length || props.circles.length)) {
        // Encuadra marcadores, punto elegido y círculos completos.
        const bounds = L.latLngBounds(props.markers.map((m) => L.latLng(m.lat, m.lng)));
        if (props.selected) bounds.extend(L.latLng(props.selected.lat, props.selected.lng));
        props.circles.forEach((c) => bounds.extend(L.latLng(c.lat, c.lng).toBounds(c.radiusKm * 2000)));
        map.fitBounds(bounds, { padding: [32, 32], maxZoom: 14 });
    }
}

onMounted(() => {
    if (!el.value) return;
    const c = props.selected ?? props.center ?? FALLBACK;
    map = L.map(el.value, { scrollWheelZoom: false }).setView([c.lat, c.lng], props.zoom);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; colaboradores de OpenStreetMap',
    }).addTo(map);
    layer = L.layerGroup().addTo(map);
    if (props.pickable) map.on('click', (e: L.LeafletMouseEvent) => emit('pick', { lat: e.latlng.lat, lng: e.latlng.lng }));
    draw();
});

watch(() => [props.circles, props.markers, props.selected, props.fitMarkers], draw, { deep: true });
watch(
    () => props.center,
    (c) => c && map?.setView([c.lat, c.lng], map.getZoom()),
);

onBeforeUnmount(() => map?.remove());
</script>

<template>
    <div ref="el" role="application" :aria-label="label" class="z-0 h-full w-full rounded-xl border" />
</template>
