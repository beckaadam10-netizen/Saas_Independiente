<script setup lang="ts">
import type { ProfessionalProfile } from '@/types/profile';
import { Head, Link } from '@inertiajs/vue3';
import { BadgeCheck, Crown, MapPin, UserRound } from 'lucide-vue-next';

defineProps<{ profile: ProfessionalProfile }>();
const period = (from: string, to: string | null) => `${from.slice(0, 4)} – ${to ? to.slice(0, 4) : 'actualidad'}`;
</script>

<template>
    <Head :title="profile.name" />
    <div class="min-h-screen bg-background text-foreground">
        <header class="mx-auto flex max-w-3xl items-center justify-between p-4">
            <Link :href="route('home')" class="font-semibold">Metaline Servicios</Link>
        </header>
        <main class="mx-auto flex max-w-3xl flex-col gap-6 p-4 pb-16">
            <section class="flex flex-col items-center gap-3 text-center sm:flex-row sm:items-start sm:text-left">
                <img v-if="profile.photo_url" :src="profile.photo_url" :alt="profile.name" class="h-28 w-28 rounded-full object-cover" />
                <div v-else class="flex h-28 w-28 items-center justify-center rounded-full bg-muted"><UserRound class="h-10 w-10 text-muted-foreground" /></div>
                <div class="space-y-1">
                    <h1 class="flex items-center justify-center gap-2 text-2xl font-semibold sm:justify-start">
                        {{ profile.name }}
                        <span v-if="profile.verified" class="inline-flex items-center gap-1 text-sm font-medium text-emerald-700 dark:text-emerald-400"><BadgeCheck class="h-5 w-5" /> Verificado</span>
                        <span v-if="profile.cv_highlighted" class="inline-flex items-center rounded-full bg-sky-100 px-2 py-0.5 text-xs font-medium text-sky-900 dark:bg-sky-900/40 dark:text-sky-100">CV destacado</span>
                        <span v-if="profile.premium" class="inline-flex items-center gap-1 rounded-full bg-amber-100 px-2 py-0.5 text-xs font-medium text-amber-900 dark:bg-amber-900/40 dark:text-amber-100"><Crown class="h-3.5 w-3.5" /> Premium</span>
                    </h1>
                    <p class="text-muted-foreground">{{ profile.headline || 'Profesional independiente' }}</p>
                    <p class="flex items-center justify-center gap-3 text-sm text-muted-foreground sm:justify-start">
                        <span v-if="profile.city" class="inline-flex items-center gap-1"><MapPin class="h-4 w-4" /> {{ profile.city }}</span>
                        <span>{{ profile.years_experience }} años de experiencia</span>
                        <span v-if="profile.rating.count">★ {{ String(profile.rating.avg).replace('.', ',') }} ({{ profile.rating.count }})</span>
                        <span :class="profile.is_available ? 'text-emerald-700 dark:text-emerald-400' : ''">{{ profile.is_available ? 'Disponible' : 'No disponible' }}</span>
                    </p>
                </div>
            </section>

            <ul v-if="profile.specialties.length" class="flex flex-wrap gap-2">
                <li v-for="s in profile.specialties" :key="s.id" class="rounded-full border px-3 py-1 text-xs">{{ s.name }}</li>
            </ul>

            <p v-if="profile.bio" class="whitespace-pre-line">{{ profile.bio }}</p>

            <section v-if="profile.portfolio.length" class="space-y-3">
                <h2 class="font-semibold">Trabajos realizados</h2>
                <div class="grid grid-cols-2 gap-3 sm:grid-cols-3">
                    <figure v-for="w in profile.portfolio" :key="w.id" class="overflow-hidden rounded-lg border">
                        <img :src="w.image_url" :alt="w.title" class="aspect-square w-full object-cover" loading="lazy" />
                        <figcaption class="p-2 text-xs">{{ w.title }}</figcaption>
                    </figure>
                </div>
            </section>

            <section v-if="profile.experiences.length" class="space-y-3">
                <h2 class="font-semibold">Experiencia y formación</h2>
                <ul class="space-y-2">
                    <li v-for="e in profile.experiences" :key="e.id">
                        <p class="font-medium">{{ e.title }}</p>
                        <p class="text-sm text-muted-foreground">{{ e.organization }} · {{ period(e.started_on, e.ended_on) }}</p>
                    </li>
                </ul>
            </section>

            <section v-if="profile.certifications.length" class="space-y-3">
                <h2 class="font-semibold">Certificaciones</h2>
                <ul class="space-y-1">
                    <li v-for="c in profile.certifications" :key="c.id" class="flex items-center gap-2">
                        {{ c.title }} <span class="text-sm text-muted-foreground">{{ c.issuer }}</span>
                        <span v-if="c.verified" class="inline-flex items-center gap-1 text-xs text-emerald-700 dark:text-emerald-400"><BadgeCheck class="h-4 w-4" /> Verificada</span>
                    </li>
                </ul>
            </section>

            <section v-if="profile.reviews.length" class="space-y-3">
                <h2 class="font-semibold">Opiniones de clientes</h2>
                <ul class="space-y-2">
                    <li v-for="(r, i) in profile.reviews" :key="i" class="rounded-lg border p-3 text-sm">
                        <p><span class="text-amber-500">{{ '★'.repeat(r.rating) }}</span> <span class="text-xs text-muted-foreground">{{ r.author }} · {{ r.date }}</span></p>
                        <p v-if="r.comment" class="mt-1">{{ r.comment }}</p>
                    </li>
                </ul>
            </section>

            <p class="text-xs text-muted-foreground">Miembro desde {{ profile.member_since }}. Los datos de contacto se comparten al confirmar una contratación.</p>
        </main>
    </div>
</template>
