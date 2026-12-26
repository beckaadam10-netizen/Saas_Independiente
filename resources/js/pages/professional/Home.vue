<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { toneChip, type Tone } from '@/lib/tones';
import { type SharedData } from '@/types';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { ArrowRight, ChartColumn, Crown, Handshake, Inbox, MapPin, Megaphone, UserRound, Wallet } from 'lucide-vue-next';

const page = usePage<SharedData>();
const firstName = (page.props.auth.user?.name ?? '').split(' ')[0];

const shortcuts: { title: string; text: string; href: string; icon: typeof Inbox; tone: Tone }[] = [
    { title: 'Solicitudes', text: 'Trabajos cerca de ti para ofertar', href: '/profesional/solicitudes', icon: Inbox, tone: 'indigo' },
    { title: 'Contrataciones', text: 'Confirma, inicia y completa trabajos', href: '/profesional/contrataciones', icon: Handshake, tone: 'emerald' },
    { title: 'Billetera', text: 'Saldo, movimientos y recargas', href: '/profesional/billetera', icon: Wallet, tone: 'amber' },
    { title: 'Perfil y CV', text: 'Especialidades, experiencia y portafolio', href: '/profesional/perfil', icon: UserRound, tone: 'fuchsia' },
    { title: 'Zonas y horario', text: 'Dónde y cuándo atiendes', href: '/profesional/zonas', icon: MapPin, tone: 'sky' },
    { title: 'Promociones', text: 'Destaca tu perfil en las búsquedas', href: '/profesional/promociones', icon: Megaphone, tone: 'rose' },
    { title: 'Estadísticas', text: 'Ofertas, contrataciones y calificación', href: '/profesional/estadisticas', icon: ChartColumn, tone: 'indigo' },
    { title: 'Premium', text: 'Más visibilidad durante un año', href: '/profesional/premium', icon: Crown, tone: 'amber' },
];
</script>

<template>
    <Head title="Panel profesional" />
    <AppLayout :breadcrumbs="[{ title: 'Panel', href: '/profesional' }]">
        <div class="flex flex-1 flex-col gap-6 p-4">
            <section class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-indigo-600 via-violet-600 to-fuchsia-600 p-6 text-white">
                <div aria-hidden="true" class="absolute -right-10 -top-16 size-56 rounded-full bg-white/10 blur-2xl"></div>
                <p class="text-sm text-indigo-100">Panel profesional</p>
                <h1 class="mt-1 text-2xl font-semibold">Hola{{ firstName ? `, ${firstName}` : '' }}</h1>
                <p class="mt-1 max-w-xl text-sm text-indigo-100">Revisa las solicitudes cercanas, envía tus ofertas y gestiona tus trabajos.</p>
                <Link href="/profesional/solicitudes" class="mt-4 inline-flex items-center gap-2 rounded-lg bg-white px-4 py-2 text-sm font-semibold text-indigo-700 shadow transition hover:-translate-y-0.5">
                    Ver solicitudes <ArrowRight class="size-4" />
                </Link>
            </section>

            <section class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                <Link
                    v-for="s in shortcuts"
                    :key="s.href"
                    :href="s.href"
                    class="group rounded-xl border bg-card p-4 transition hover:-translate-y-0.5 hover:border-primary/30 hover:shadow-md hover:shadow-primary/5"
                >
                    <span :class="['grid size-10 place-items-center rounded-lg', toneChip[s.tone]]"><component :is="s.icon" class="size-5" /></span>
                    <p class="mt-3 flex items-center gap-1 font-semibold">
                        {{ s.title }} <ArrowRight class="size-3.5 opacity-0 transition group-hover:translate-x-0.5 group-hover:opacity-60" />
                    </p>
                    <p class="text-sm text-muted-foreground">{{ s.text }}</p>
                </Link>
            </section>
        </div>
    </AppLayout>
</template>
