<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/AppLayout.vue';
import type { ProfessionalProfile } from '@/types/profile';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { BadgeCheck, ExternalLink, Trash2, UserRound } from 'lucide-vue-next';

const props = defineProps<{
    profile: ProfessionalProfile;
    phone: string | null;
    limits: { portfolio: number; certifications: number; specialties: number };
    specialtyOptions: { group: string; items: { id: number; name: string }[] }[];
    selectedSpecialties: number[];
    experienceTypes: Record<string, string>;
    verificationNote: string | null;
}>();

const textarea =
    'flex min-h-24 w-full rounded-md border border-input bg-background px-3 py-2 text-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring';
const keep = { preserveScroll: true };

// Datos básicos
const info = useForm({
    headline: props.profile.headline ?? '',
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

// Especialidades
const spec = useForm({ specialty_ids: [...props.selectedSpecialties] });
const saveSpecialties = () => spec.put(route('professional.specialties.sync'), keep);

// Experiencia y formación
const exp = useForm({ type: 'work', title: '', organization: '', started_on: '', ended_on: '', description: '' });
const addExp = () => exp.post(route('professional.experiences.store'), { ...keep, onSuccess: () => exp.reset() });

// Certificaciones
const cert = useForm<{ title: string; issuer: string; issued_on: string; file: File | null }>({ title: '', issuer: '', issued_on: '', file: null });
const addCert = () => cert.post(route('professional.certifications.store'), { ...keep, onSuccess: () => cert.reset() });

// Portafolio
const work = useForm<{ title: string; description: string; image: File | null }>({ title: '', description: '', image: null });
const addWork = () => work.post(route('professional.portfolio.store'), { ...keep, onSuccess: () => work.reset() });

function remove(routeName: string, id: number, what: string) {
    if (confirm(`¿Eliminar ${what}?`)) router.delete(route(routeName, id), keep);
}
const period = (from: string, to: string | null) => `${from.slice(0, 7)} – ${to ? to.slice(0, 7) : 'actualidad'}`;
</script>

<template>
    <Head title="Mi perfil profesional" />
    <AppLayout :breadcrumbs="[{ title: 'Mi perfil', href: '/profesional/perfil' }]">
        <div class="mx-auto flex w-full max-w-3xl flex-col gap-8 p-4">
            <div class="flex items-center justify-between gap-3">
                <h1 class="text-xl font-semibold">Mi perfil profesional</h1>
                <Button variant="outline" size="sm" as-child>
                    <Link :href="route('professionals.show', profile.id)"><ExternalLink class="mr-1 h-4 w-4" /> Ver perfil público</Link>
                </Button>
            </div>

            <p v-if="verificationNote && !profile.verified" class="rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-sm text-amber-900 dark:border-amber-900 dark:bg-amber-950/40 dark:text-amber-100">Tu última solicitud de verificación fue rechazada: {{ verificationNote }}</p>

            <!-- Datos básicos -->
            <section class="space-y-4 rounded-xl border p-4">
                <div class="flex items-center gap-4">
                    <img v-if="profile.photo_url" :src="profile.photo_url" alt="Tu fotografía" class="h-20 w-20 rounded-full object-cover" />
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
                    <div class="grid gap-2 sm:col-span-2">
                        <Label for="headline">Título profesional</Label>
                        <Input id="headline" v-model="info.headline" maxlength="120" placeholder="Ej. Electricista domiciliario e industrial" required />
                        <InputError :message="info.errors.headline" />
                    </div>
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

            <!-- Especialidades -->
            <section class="space-y-4 rounded-xl border p-4">
                <div class="flex items-baseline justify-between">
                    <h2 class="font-semibold">Especialidades</h2>
                    <span class="text-xs text-muted-foreground">{{ spec.specialty_ids.length }} de {{ limits.specialties }}</span>
                </div>
                <p class="text-xs text-muted-foreground">Recibirás solicitudes de las especialidades que marques.</p>
                <div class="max-h-80 space-y-3 overflow-y-auto pr-1">
                    <fieldset v-for="g in specialtyOptions" :key="g.group">
                        <legend class="mb-1 text-sm font-medium">{{ g.group }}</legend>
                        <div class="flex flex-wrap gap-2">
                            <label
                                v-for="s in g.items"
                                :key="s.id"
                                :class="[
                                    'cursor-pointer rounded-full border px-3 py-1 text-xs',
                                    spec.specialty_ids.includes(s.id) ? 'border-primary bg-primary text-primary-foreground' : 'hover:bg-muted',
                                ]"
                            >
                                <input
                                    v-model="spec.specialty_ids"
                                    type="checkbox"
                                    :value="s.id"
                                    class="sr-only"
                                    :disabled="!spec.specialty_ids.includes(s.id) && spec.specialty_ids.length >= limits.specialties"
                                />
                                {{ s.name }}
                            </label>
                        </div>
                    </fieldset>
                </div>
                <InputError :message="spec.errors.specialty_ids" />
                <Button :disabled="spec.processing" @click="saveSpecialties">Guardar especialidades</Button>
            </section>

            <!-- Experiencia y formación -->
            <section class="space-y-4 rounded-xl border p-4">
                <h2 class="font-semibold">Experiencia y formación</h2>
                <ul v-if="profile.experiences.length" class="divide-y">
                    <li v-for="e in profile.experiences" :key="e.id" class="flex items-start gap-3 py-2">
                        <div class="flex-1">
                            <p class="font-medium">{{ e.title }} <span class="text-xs font-normal text-muted-foreground">· {{ experienceTypes[e.type] }}</span></p>
                            <p class="text-sm text-muted-foreground">{{ e.organization }} · {{ period(e.started_on, e.ended_on) }}</p>
                        </div>
                        <Button variant="ghost" size="icon" aria-label="Eliminar" @click="remove('professional.experiences.destroy', e.id, e.title)"><Trash2 class="h-4 w-4" /></Button>
                    </li>
                </ul>
                <form class="grid gap-3 sm:grid-cols-2" @submit.prevent="addExp">
                    <select v-model="exp.type" class="h-10 rounded-md border border-input bg-background px-3 text-sm" aria-label="Tipo">
                        <option v-for="(label, value) in experienceTypes" :key="value" :value="value">{{ label }}</option>
                    </select>
                    <Input v-model="exp.title" placeholder="Cargo o título obtenido" required />
                    <Input v-model="exp.organization" placeholder="Empresa o institución" />
                    <div class="grid grid-cols-2 gap-2">
                        <Input v-model="exp.started_on" type="date" aria-label="Desde" required />
                        <Input v-model="exp.ended_on" type="date" aria-label="Hasta (vacío si continúa)" />
                    </div>
                    <InputError class="sm:col-span-2" :message="exp.errors.title || exp.errors.started_on || exp.errors.ended_on" />
                    <div class="sm:col-span-2"><Button variant="outline" :disabled="exp.processing">Agregar</Button></div>
                </form>
            </section>

            <!-- Certificaciones -->
            <section class="space-y-4 rounded-xl border p-4">
                <div>
                    <h2 class="font-semibold">Certificaciones</h2>
                    <p class="text-xs text-muted-foreground">El archivo es privado: solo tú y administración lo ven. La insignia de verificada se otorga tras revisarla; no se vende.</p>
                </div>
                <ul v-if="profile.certifications.length" class="divide-y">
                    <li v-for="c in profile.certifications" :key="c.id" class="flex items-center gap-3 py-2">
                        <div class="flex-1">
                            <p class="font-medium">
                                {{ c.title }}
                                <BadgeCheck v-if="c.verified" class="inline h-4 w-4 text-emerald-600" aria-label="Verificada" />
                            </p>
                            <p class="text-sm text-muted-foreground">{{ c.issuer }} {{ c.issued_on ? '· ' + c.issued_on.slice(0, 7) : '' }}</p>
                        </div>
                        <a v-if="c.has_file" :href="route('certifications.file', c.id)" class="text-sm underline">Archivo</a>
                        <Button variant="ghost" size="icon" aria-label="Eliminar" @click="remove('professional.certifications.destroy', c.id, c.title)"><Trash2 class="h-4 w-4" /></Button>
                    </li>
                </ul>
                <form v-if="profile.certifications.length < limits.certifications" class="grid gap-3 sm:grid-cols-2" @submit.prevent="addCert">
                    <Input v-model="cert.title" placeholder="Nombre de la certificación" required />
                    <Input v-model="cert.issuer" placeholder="Institución" />
                    <Input v-model="cert.issued_on" type="date" aria-label="Fecha de emisión" />
                    <input type="file" accept=".pdf,image/jpeg,image/png" class="text-sm" aria-label="Archivo" @change="cert.file = ($event.target as HTMLInputElement).files?.[0] ?? null" />
                    <InputError class="sm:col-span-2" :message="cert.errors.title || cert.errors.file" />
                    <div class="sm:col-span-2"><Button variant="outline" :disabled="cert.processing">Agregar certificación</Button></div>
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
