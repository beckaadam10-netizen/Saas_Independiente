<script setup lang="ts">
import PageHeader from '@/components/PageHeader.vue';
import { UserRound as PageIcon } from 'lucide-vue-next';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/AppLayout.vue';
import { categoryIcon } from '@/lib/categoryIcons';
import type { ProfessionalProfile } from '@/types/profile';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { BadgeCheck, Check, ExternalLink, Trash2, UserRound } from 'lucide-vue-next';
import { ref } from 'vue';

const props = defineProps<{
    profile: ProfessionalProfile;
    phone: string | null;
    limits: { portfolio: number; categories: number };
    categoryOptions: { id: number; name: string; icon: string | null }[];
    selectedCategories: number[];
    verificationNote: string | null;
}>();

const textarea =
    'flex min-h-24 w-full rounded-md border border-input bg-background px-3 py-2 text-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring';
const keep = { preserveScroll: true };

// Si la foto guardada no carga, se muestra el ícono en lugar del texto alternativo.
const photoFailed = ref(false);

// Datos básicos. El título profesional son las categorías elegidas.
const info = useForm({
    category_ids: [...props.selectedCategories],
    bio: props.profile.bio ?? '',
    years_experience: props.profile.years_experience,
    city: props.profile.city ?? '',
    is_available: props.profile.is_available,
    phone: props.phone ?? '',
});
const requestVerification = () => router.post(route('professional.profile.verification'), {}, keep);
const saveInfo = () => info.put(route('professional.profile.update'), keep);

// Foto
const photo = useForm<{ photo: File | null }>({ photo: null });
function uploadPhoto(e: Event) {
    photo.photo = (e.target as HTMLInputElement).files?.[0] ?? null;
    if (photo.photo) photo.post(route('professional.profile.photo'), { ...keep, onFinish: () => photo.reset() });
}

// Portafolio
const work = useForm<{ title: string; description: string; image: File | null }>({ title: '', description: '', image: null });
const addWork = () => work.post(route('professional.portfolio.store'), { ...keep, onSuccess: () => work.reset() });

function remove(routeName: string, id: number, what: string) {
    if (confirm(`¿Eliminar ${what}?`)) router.delete(route(routeName, id), keep);
}
</script>

<template>
    <Head title="Mi perfil profesional" />
    <AppLayout :breadcrumbs="[{ title: 'Mi perfil', href: '/profesional/perfil' }]">
        <div class="mx-auto flex w-full max-w-3xl flex-col gap-8 p-4">
            <div class="flex items-center justify-between gap-3">
                <PageHeader :icon="PageIcon" tone="fuchsia">Mi perfil profesional</PageHeader>
                <Button variant="outline" size="sm" as-child>
                    <Link :href="route('professionals.show', profile.id)"><ExternalLink class="mr-1 h-4 w-4" /> Ver perfil público</Link>
                </Button>
            </div>

            <p v-if="verificationNote && !profile.verified" class="rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-sm text-amber-900 dark:border-amber-900 dark:bg-amber-950/40 dark:text-amber-100">Tu última solicitud de verificación fue rechazada: {{ verificationNote }}</p>

            <!-- Datos básicos -->
            <section class="space-y-4 rounded-xl border p-4">
                <div class="flex items-center gap-4">
                    <img v-if="profile.photo_url && !photoFailed" :src="profile.photo_url" alt="Tu fotografía" class="h-20 w-20 rounded-full object-cover" @error="photoFailed = true" />
                    <div v-else class="flex h-20 w-20 items-center justify-center rounded-full bg-muted"><UserRound class="h-8 w-8 text-muted-foreground" /></div>
                    <div>
                        <Label for="photo" class="cursor-pointer text-sm underline">Cambiar fotografía</Label>
                        <input id="photo" type="file" accept="image/jpeg,image/png,image/webp" class="sr-only" @change="uploadPhoto" />
                        <p class="text-xs text-muted-foreground">JPG, PNG o WEBP · mín. 200×200 px · máx. 4 MB</p>
                        <InputError :message="photo.errors.photo" />
                    </div>
                    <span v-if="profile.verified" class="ml-auto inline-flex items-center gap-1 text-sm text-emerald-700 dark:text-emerald-400"><BadgeCheck class="h-4 w-4" /> Verificado</span>
                    <span v-else-if="profile.verification_requested" class="ml-auto text-sm text-muted-foreground">Verificación en revisión</span>
                    <Button v-else variant="outline" size="sm" class="ml-auto" @click="requestVerification">Solicitar verificación (gratis)</Button>
                </div>

                <form class="grid gap-4 sm:grid-cols-2" @submit.prevent="saveInfo">
                    <fieldset class="grid gap-2 sm:col-span-2">
                        <legend class="flex w-full items-baseline justify-between text-sm font-medium">
                            Título profesional
                            <span class="text-xs font-normal text-muted-foreground">{{ info.category_ids.length }} de {{ limits.categories }}</span>
                        </legend>
                        <p class="text-xs text-muted-foreground">Elige a qué te dedicas. Recibirás solicitudes de estas categorías.</p>
                        <div class="flex flex-wrap gap-2">
                            <label
                                v-for="c in categoryOptions"
                                :key="c.id"
                                :class="[
                                    'inline-flex cursor-pointer items-center gap-1.5 rounded-full border px-3 py-1.5 text-sm transition',
                                    info.category_ids.includes(c.id)
                                        ? 'border-primary bg-primary text-primary-foreground shadow-sm shadow-primary/20'
                                        : 'hover:border-primary/40 hover:bg-primary/5',
                                    !info.category_ids.includes(c.id) && info.category_ids.length >= limits.categories && 'cursor-not-allowed opacity-50',
                                ]"
                            >
                                <input
                                    v-model="info.category_ids"
                                    type="checkbox"
                                    :value="c.id"
                                    class="sr-only"
                                    :disabled="!info.category_ids.includes(c.id) && info.category_ids.length >= limits.categories"
                                />
                                <component :is="info.category_ids.includes(c.id) ? Check : categoryIcon(c.icon)" class="size-4" />
                                {{ c.name }}
                            </label>
                        </div>
                        <InputError :message="info.errors.category_ids || (info.errors as Record<string, string>)['category_ids.0']" />
                    </fieldset>
                    <div class="grid gap-2 sm:col-span-2">
                        <Label for="bio">Descripción</Label>
                        <textarea id="bio" v-model="info.bio" maxlength="3000" :class="textarea" placeholder="Cuenta qué trabajos realizas y cómo trabajas." />
                        <InputError :message="info.errors.bio" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="years">Años de experiencia</Label>
                        <Input id="years" v-model.number="info.years_experience" type="number" min="0" max="70" required />
                        <InputError :message="info.errors.years_experience" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="city">Ciudad</Label>
                        <Input id="city" v-model="info.city" maxlength="80" placeholder="Ej. Santa Cruz" required />
                        <InputError :message="info.errors.city" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="phone">Teléfono (privado)</Label>
                        <Input id="phone" v-model="info.phone" placeholder="+591 70000000" />
                        <p class="text-xs text-muted-foreground">Solo lo verá un cliente después de confirmar una contratación contigo.</p>
                        <InputError :message="info.errors.phone" />
                    </div>
                    <label class="flex items-center gap-2 self-center text-sm">
                        <input v-model="info.is_available" type="checkbox" class="h-4 w-4" /> Disponible para recibir solicitudes
                    </label>
                    <div class="sm:col-span-2"><Button :disabled="info.processing">Guardar</Button></div>
                </form>
            </section>

            <!-- Portafolio -->
            <section class="space-y-4 rounded-xl border p-4">
                <div class="flex items-baseline justify-between">
                    <h2 class="font-semibold">Portafolio</h2>
                    <span class="text-xs text-muted-foreground">{{ profile.portfolio.length }} de {{ limits.portfolio }} fotos</span>
                </div>
                <div v-if="profile.portfolio.length" class="grid grid-cols-2 gap-3 sm:grid-cols-3">
                    <figure v-for="w in profile.portfolio" :key="w.id" class="group relative overflow-hidden rounded-lg border">
                        <img :src="w.image_url" :alt="w.title" class="aspect-square w-full object-cover" />
                        <figcaption class="p-2 text-xs">{{ w.title }}</figcaption>
                        <button
                            type="button"
                            class="absolute right-1 top-1 rounded bg-background/90 p-1"
                            :aria-label="`Eliminar ${w.title}`"
                            @click="remove('professional.portfolio.destroy', w.id, w.title)"
                        >
                            <Trash2 class="h-4 w-4" />
                        </button>
                    </figure>
                </div>
                <form v-if="profile.portfolio.length < limits.portfolio" class="grid gap-3 sm:grid-cols-2" @submit.prevent="addWork">
                    <Input v-model="work.title" placeholder="Ej. Instalación de tablero eléctrico" required />
                    <input type="file" accept="image/jpeg,image/png,image/webp" class="text-sm" aria-label="Foto del trabajo" required @change="work.image = ($event.target as HTMLInputElement).files?.[0] ?? null" />
                    <InputError class="sm:col-span-2" :message="work.errors.title || work.errors.image" />
                    <div class="sm:col-span-2"><Button variant="outline" :disabled="work.processing">Subir foto</Button></div>
                </form>
            </section>
        </div>
    </AppLayout>
</template>
