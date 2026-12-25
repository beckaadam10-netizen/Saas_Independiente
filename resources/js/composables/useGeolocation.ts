import { ref } from 'vue';

/** Ubicación actual del dispositivo (pide permiso al navegador). */
export function useGeolocation() {
    const locating = ref(false);
    const error = ref<string | null>(null);

    function locate(onFound: (lat: number, lng: number) => void) {
        if (!('geolocation' in navigator)) {
            error.value = 'Tu navegador no permite obtener la ubicación. Márcala en el mapa.';
            return;
        }
        locating.value = true;
        error.value = null;
        navigator.geolocation.getCurrentPosition(
            (pos) => {
                locating.value = false;
                onFound(pos.coords.latitude, pos.coords.longitude);
            },
            () => {
                locating.value = false;
                error.value = 'No pudimos obtener tu ubicación. Revisa los permisos o márcala en el mapa.';
            },
            { enableHighAccuracy: true, timeout: 10000 },
        );
    }

    return { locating, error, locate };
}
