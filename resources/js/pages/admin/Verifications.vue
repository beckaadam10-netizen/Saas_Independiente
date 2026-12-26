<script setup lang="ts">
import PageHeader from '@/components/PageHeader.vue';
import { BadgeCheck as PageIcon } from 'lucide-vue-next';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/AppLayout.vue';
import { formatDate } from '@/lib/format';
import { Head, Link, router } from '@inertiajs/vue3';
import { BadgeCheck } from 'lucide-vue-next';

interface Cert { id: number; title: string; issuer: string | null; verified: boolean; has_file: boolean }
interface Row { id: number; name: string; email: string; headline: string | null; requested_at: string; certifications: Cert[] }
defineProps<{ profiles: Row[] }>();
const keep = { preserveScroll: true };
const approve = (p: Row) => confirm(`¿Verificar el perfil de ${p.name}?`) && router.post(route('admin.verifications.decide', p.id), { approve: true }, keep);
function reject(p: Row) {
    const note = prompt('Motivo del rechazo (lo verá el profesional)');
    if (note) router.post(route('admin.verifications.decide', p.id), { approve: false, note }, keep);
}
const toggleCert = (c: Cert) => router.post(route('admin.certifications.toggle', c.id), {}, keep);
</script>

<template>
    <Head title="Verificaciones" />
    <AppLayout :breadcrumbs="[{ title: 'Administración', href: '/admin' }, { title: 'Verificaciones', href: '/admin/verificaciones' }]">
        <div class="flex flex-1 flex-col gap-4 p-4">
            <PageHeader :icon="PageIcon" tone="sky">Verificaciones pendientes</PageHeader>
            <p class="text-sm text-muted-foreground">La verificación es gratuita y no se vende. Otórgala solo después de comprobar la identidad y los documentos.</p>
            <p v-if="!profiles.length" class="rounded-xl border border-dashed p-8 text-center text-sm text-muted-foreground">No hay solicitudes pendientes.</p>
            <article v-for="p in profiles" :key="p.id" class="space-y-3 rounded-xl border p-4">
                <div class="flex flex-wrap items-start justify-between gap-2">
                    <div>
                        <Link :href="route('professionals.show', p.id)" class="font-semibold underline">{{ p.name }}</Link>
                        <p class="text-sm text-muted-foreground">{{ p.headline }} · {{ p.email }} · solicitó el {{ formatDate(p.requested_at) }}</p>
                    </div>
                    <div class="flex gap-2">
                        <Button size="sm" @click="approve(p)">Verificar perfil</Button>
                        <Button size="sm" variant="outline" @click="reject(p)">Rechazar</Button>
                    </div>
                </div>
                <ul v-if="p.certifications.length" class="divide-y rounded-lg border text-sm">
                    <li v-for="c in p.certifications" :key="c.id" class="flex flex-wrap items-center gap-2 px-3 py-2">
                        <span class="flex-1">{{ c.title }} <span class="text-muted-foreground">{{ c.issuer }}</span></span>
                        <a v-if="c.has_file" :href="route('certifications.file', c.id)" target="_blank" rel="noopener" class="underline">Ver archivo</a>
                        <Button size="sm" :variant="c.verified ? 'default' : 'outline'" @click="toggleCert(c)">
                            <BadgeCheck v-if="c.verified" class="mr-1 h-4 w-4" /> {{ c.verified ? 'Verificada' : 'Marcar verificada' }}
                        </Button>
                    </li>
                </ul>
                <p v-else class="text-sm text-muted-foreground">Sin certificaciones cargadas.</p>
            </article>
        </div>
    </AppLayout>
</template>
