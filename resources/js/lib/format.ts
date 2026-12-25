const money = new Intl.NumberFormat('es-BO', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

/** "Bs 1.234,50". Los montos llegan como texto exacto desde el servidor; aquí solo se formatean. */
export const formatBs = (value: string | number | null | undefined) => `Bs ${money.format(Number(value ?? 0))}`;

export const formatDate = (iso: string | null | undefined) =>
    iso ? new Date(iso.length === 10 ? `${iso}T12:00:00` : iso).toLocaleDateString('es-BO', { day: '2-digit', month: 'short', year: 'numeric' }) : '';

export const formatKm = (km: number | null | undefined) => (km == null ? '' : `~${String(km).replace('.', ',')} km`);

export function timeAgo(iso: string): string {
    const minutes = Math.round((Date.now() - new Date(iso).getTime()) / 60000);
    if (minutes < 60) return `hace ${Math.max(1, minutes)} min`;
    const hours = Math.round(minutes / 60);
    if (hours < 24) return `hace ${hours} h`;
    return `hace ${Math.round(hours / 24)} d`;
}
