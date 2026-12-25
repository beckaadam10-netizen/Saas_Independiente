<script setup lang="ts">
import { Button } from '@/components/ui/button';
import { Head, Link } from '@inertiajs/vue3';
import { Handshake, MapPin, MessageSquareQuote } from 'lucide-vue-next';

const steps = [
    { icon: MapPin, title: 'Publica lo que necesitas', text: 'Elige la categoría, tu ubicación y cuánto quieres pagar.' },
    { icon: MessageSquareQuote, title: 'Recibe ofertas', text: 'Profesionales cercanos aceptan tu precio o te proponen otro.' },
    { icon: Handshake, title: 'Elige y coordina', text: 'Compara perfiles y calificaciones, elige y paga directo al profesional.' },
];
</script>

<template>
    <Head title="Servicios cerca de ti" />
    <div class="flex min-h-screen flex-col bg-background text-foreground">
        <header class="mx-auto flex w-full max-w-5xl items-center justify-between p-6">
            <span class="font-semibold">Metaline Servicios</span>
            <nav class="flex gap-2">
                <Button v-if="$page.props.auth.user" as-child><Link :href="route('dashboard')">Ir a mi panel</Link></Button>
                <template v-else>
                    <Button variant="ghost" as-child><Link :href="route('login')">Iniciar sesión</Link></Button>
                    <Button as-child><Link :href="route('register')">Crear cuenta</Link></Button>
                </template>
            </nav>
        </header>
        <main class="mx-auto flex w-full max-w-5xl flex-1 flex-col justify-center gap-10 px-6 pb-16">
            <section class="max-w-2xl space-y-4">
                <h1 class="text-4xl font-semibold tracking-tight sm:text-5xl">El profesional que necesitas, al precio que propones.</h1>
                <p class="text-lg text-muted-foreground">Electricistas, plomeros, técnicos y más, cerca de ti en Bolivia.</p>
                <div class="flex flex-wrap gap-2">
                    <Button size="lg" as-child><Link :href="route('register')">Necesito un servicio</Link></Button>
                    <Button size="lg" variant="outline" as-child><Link :href="route('register')">Ofrezco servicios</Link></Button>
                </div>
            </section>
            <section class="grid gap-4 sm:grid-cols-3">
                <div v-for="s in steps" :key="s.title" class="rounded-xl border p-5">
                    <component :is="s.icon" class="h-5 w-5 text-muted-foreground" />
                    <h2 class="mt-3 font-medium">{{ s.title }}</h2>
                    <p class="mt-1 text-sm text-muted-foreground">{{ s.text }}</p>
                </div>
            </section>
        </main>
        <footer class="mx-auto w-full max-w-5xl px-6 py-6 text-xs text-muted-foreground">
            Metaline.dev conecta clientes y profesionales. El servicio y su pago se acuerdan directamente entre las partes.
        </footer>
    </div>
</template>
