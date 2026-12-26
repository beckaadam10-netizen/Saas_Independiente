<script setup lang="ts">
import PageHeader from '@/components/PageHeader.vue';
import { AlertTriangle as PageIcon } from 'lucide-vue-next';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/AppLayout.vue';
import { formatDate } from '@/lib/format';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { reactive } from 'vue';

interface Row {
    id: number; type: string; description: string; complainant: { name: string; email: string }; by_professional: boolean;
    request_title: string; credits_charged: number; already_refunded: boolean; resolution: string | null; credits_refunded: boolean; created_at: string;
}
const props = defineProps<{ status: string; complaints: { data: Row[] } }>();
const page = usePage();
const tabs = { open: 'Abiertos', resolved: 'Resueltos', rejected: 'Rechazados' };
const drafts = reactive(Object.fromEntries(props.complaints.data.map((c) => [c.id, { resolution: '', refund: false }])) as Record<number, { resolution: string; refund: boolean }>);
function decide(c: Row, status: 'resolved' | 'rejected') {
    const d = drafts[c.id];
    if (!d.resolution.trim()) return alert('Escribe la resolución.');
    const extra = status === 'resolved' && d.refund ? ` y devolver ${c.credits_charged} créditos` : '';
    if (confirm(`¿${status === 'resolved' ? 'Resolver' : 'Rechazar'} el reclamo${extra}?`)) {
        router.post(route('admin.complaints.resolve', c.id), { status, resolution: d.resolution, refund: status === 'resolved' && d.refund }, { preserveScroll: true });
    }
}
</script>

<template>
    <Head title="Reclamos" />
    <AppLayout :breadcrumbs="[{ title: 'Administración', href: '/admin' }, { title: 'Reclamos', href: '/admin/reclamos' }]">
        <div class="flex flex-1 flex-col gap-4 p-4">
            <PageHeader :icon="PageIcon" tone="rose">Reclamos</PageHeader>
            <nav class="flex gap-1">
                <Link v-for="(label, key) in tabs" :key="key" :href="route('admin.complaints', { status: key })" :class="['rounded-md px-3 py-1 text-sm', status === key ? 'bg-primary text-primary-foreground' : 'hover:bg-muted']">{{ label }}</Link>
            </nav>
            <InputError :message="(page.props.errors as Record<string, string>)?.refund || (page.props.errors as Record<string, string>)?.resolution" />
            <p v-if="!complaints.data.length" class="rounded-xl border border-dashed p-8 text-center text-sm text-muted-foreground">No hay reclamos en este estado.</p>
            <article v-for="c in complaints.data" :key="c.id" class="space-y-2 rounded-xl border p-4 text-sm">
                <div class="flex flex-wrap justify-between gap-2">
                    <p class="font-semibold">{{ c.type }}</p>
                    <span class="text-xs text-muted-foreground">{{ formatDate(c.created_at) }}</span>
                </div>
                <p class="text-muted-foreground">{{ c.complainant.name }} ({{ c.by_professional ? 'profesional' : 'cliente' }}, {{ c.complainant.email }}) · Solicitud: {{ c.request_title }}</p>
                <p class="whitespace-pre-line">{{ c.description }}</p>
                <template v-if="status === 'open'">
                    <textarea v-model="drafts[c.id].resolution" maxlength="2000" class="min-h-16 w-full rounded-md border border-input bg-background px-3 py-2" placeholder="Resolución (la verá quien reclamó)" />
                    <label v-if="!c.already_refunded" class="flex items-center gap-2"><input v-model="drafts[c.id].refund" type="checkbox" class="h-4 w-4" /> Devolver al profesional los {{ c.credits_charged }} créditos de la contratación</label>
                    <p v-else class="text-xs text-muted-foreground">Los créditos de esta contratación ya fueron devueltos.</p>
                    <div class="flex gap-2">
                        <Button size="sm" @click="decide(c, 'resolved')">Resolver</Button>
                        <Button size="sm" variant="outline" @click="decide(c, 'rejected')">Rechazar</Button>
                    </div>
                </template>
                <p v-else class="rounded bg-muted px-3 py-2">{{ c.resolution }}<span v-if="c.credits_refunded"> · Se devolvieron los créditos.</span></p>
            </article>
        </div>
    </AppLayout>
</template>
