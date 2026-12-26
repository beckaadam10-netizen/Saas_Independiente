// Colores de acento del sistema. Clases completas para que Tailwind las incluya en la compilación.
export type Tone = 'indigo' | 'sky' | 'emerald' | 'amber' | 'fuchsia' | 'rose';

export const toneChip: Record<Tone, string> = {
    indigo: 'bg-indigo-100 text-indigo-600 dark:bg-indigo-500/15 dark:text-indigo-300',
    sky: 'bg-sky-100 text-sky-600 dark:bg-sky-500/15 dark:text-sky-300',
    emerald: 'bg-emerald-100 text-emerald-600 dark:bg-emerald-500/15 dark:text-emerald-300',
    amber: 'bg-amber-100 text-amber-600 dark:bg-amber-500/15 dark:text-amber-300',
    fuchsia: 'bg-fuchsia-100 text-fuchsia-600 dark:bg-fuchsia-500/15 dark:text-fuchsia-300',
    rose: 'bg-rose-100 text-rose-600 dark:bg-rose-500/15 dark:text-rose-300',
};

// Orden fijo para listas (categorías, accesos): el color sigue a la posición del elemento en el catálogo.
export const toneCycle: Tone[] = ['amber', 'sky', 'emerald', 'fuchsia', 'rose', 'indigo'];
