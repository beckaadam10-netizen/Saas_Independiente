<script setup lang="ts">
import PageHeader from '@/components/PageHeader.vue';
import { Receipt as PageIcon } from 'lucide-vue-next';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import AppLayout from '@/layouts/AppLayout.vue';
import { formatBs, formatDate } from '@/lib/format';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import { reactive } from 'vue';

interface PaymentRow {
    id: number; user: { id: number; name: string; email: string }; description: string | null; amount_bs: string; method: string;
    reference: string; payer_code: string; has_proof: boolean; status: string; rejection_reason: string | null; reviewer: string | null; created_at: string;
}
interface Pkg { id: number; name: string; price_bs: string; credits: number; is_active: boolean; sort_order: number }
const props = defineProps<{ status: string; payments: { data: PaymentRow[] }; packages: Pkg[]; instructions: string; qrUrl: string | null }>();
const page = usePage();
const keep = { preserveScroll: true };
const tabs = { pending: 'Pendientes', approved: 'Aprobados', rejected: 'Rechazados', cancelled: 'Cancelados' };

function approve(p: PaymentRow) {
    if (confirm(`¿Confirmas que recibiste ${formatBs(p.amount_bs)} con el código ${p.payer_code} en el concepto?`)) router.post(route('admin.payments.approve', p.id), {}, keep);
}
function reject(p: PaymentRow) {
    const reason = prompt('Motivo del rechazo (lo verá el profesional)');
    if (reason) router.post(route('admin.payments.reject', p.id), { reason }, keep);
}

const drafts = reactive(Object.fromEntries(props.packages.map((p) => [p.id, { ...p }])) as Record<number, Pkg>);
const savePackage = (p: Pkg) => router.put(route('admin.packages.update', p.id), { ...drafts[p.id] }, keep);
const newPkg = useForm({ name: '', price_bs: '', credits: 0, is_active: true, sort_order: 0 });
const addPackage = () => newPkg.post(route('admin.packages.store'), { ...keep, onSuccess: () => newPkg.reset() });

const instr = useForm<{ instructions: string; qr: File | null }>({ instructions: props.instructions, qr: null });
const saveInstructions = () => instr.post(route('admin.payment_instructions'), { ...keep, forceFormData: true });
</script>

<template>
    <Head title="Pagos y recargas" />
    <AppLayout :breadcrumbs="[{ title: 'Administración', href: '/admin' }, { title: 'Pagos', href: '/admin/pagos' }]">
        <div class="flex flex-1 flex-col gap-6 p-4">
            <section class="space-y-3">
                <PageHeader :icon="PageIcon" tone="emerald">Pagos por revisar</PageHeader>
                <nav class="flex gap-1">
                    <Link v-for="(label, key) in tabs" :key="key" :href="route('admin.payments', { status: key })" :class="['rounded-md px-3 py-1 text-sm', status === key ? 'bg-primary text-primary-foreground' : 'hover:bg-muted']">{{ label }}</Link>
                </nav>
                <InputError :message="(page.props.errors as Record<string, string>)?.payment" />
                <ul class="divide-y rounded-xl border">
                    <li v-for="p in payments.data" :key="p.id" class="flex flex-wrap items-center gap-3 px-4 py-3 text-sm">
                        <span class="min-w-0 flex-1">
                            <span class="block font-medium">{{ p.user.name }} · {{ p.description }}</span>
                            <span class="text-xs text-muted-foreground">
                                Avisó el pago: {{ formatDate(p.created_at) }} · Código
                                <strong class="rounded bg-primary/10 px-1 font-mono text-primary">{{ p.payer_code }}</strong> · Ref. {{ p.reference }} · {{ p.user.email }}
                            </span>
                            <span v-if="p.rejection_reason" class="block text-xs">Motivo: {{ p.rejection_reason }}</span>
                            <span v-if="p.reviewer" class="block text-xs text-muted-foreground">Revisó: {{ p.reviewer }}</span>
                        </span>
                        <span class="font-semibold">{{ formatBs(p.amount_bs) }}</span>
                        <a v-if="p.has_proof" :href="route('payments.proof', p.id)" target="_blank" rel="noopener" class="underline">Ver comprobante</a>
                        <template v-if="p.status === 'pending'">
                            <Button size="sm" @click="approve(p)">Aprobar</Button>
                            <Button size="sm" variant="outline" @click="reject(p)">Rechazar</Button>
                        </template>
                    </li>
                    <li v-if="!payments.data.length" class="px-4 py-6 text-center text-sm text-muted-foreground">No hay pagos en este estado.</li>
                </ul>
                <p class="text-xs text-muted-foreground">Aprueba solo después de ver en la cuenta un pago por el monto exacto con el código del profesional en el concepto. Aprobar acredita los créditos una única vez; si no encuentras el pago, recházalo con el motivo.</p>
            </section>

            <section class="space-y-3">
                <h2 class="text-lg font-semibold">Paquetes de recarga</h2>
                <div class="overflow-x-auto rounded-xl border">
                    <table class="w-full text-sm">
                        <thead class="border-b text-left text-xs text-muted-foreground"><tr><th class="px-3 py-2">Nombre</th><th class="px-3 py-2">Precio (Bs)</th><th class="px-3 py-2">Créditos</th><th class="px-3 py-2">Activo</th><th></th></tr></thead>
                        <tbody class="divide-y">
                            <tr v-for="p in packages" :key="p.id">
                                <td class="px-3 py-2"><Input v-model="drafts[p.id].name" class="h-9" /></td>
                                <td class="px-3 py-2"><Input v-model="drafts[p.id].price_bs" class="h-9 w-28" inputmode="decimal" /></td>
                                <td class="px-3 py-2"><Input v-model.number="drafts[p.id].credits" type="number" min="1" class="h-9 w-24" /></td>
                                <td class="px-3 py-2"><input v-model="drafts[p.id].is_active" type="checkbox" class="h-4 w-4" aria-label="Activo" /></td>
                                <td class="px-3 py-2"><Button size="sm" variant="outline" @click="savePackage(p)">Guardar</Button></td>
                            </tr>
                            <tr>
                                <td class="px-3 py-2"><Input v-model="newPkg.name" class="h-9" placeholder="Nuevo paquete" /></td>
                                <td class="px-3 py-2"><Input v-model="newPkg.price_bs" class="h-9 w-28" inputmode="decimal" /></td>
                                <td class="px-3 py-2"><Input v-model.number="newPkg.credits" type="number" min="1" class="h-9 w-24" /></td>
                                <td></td>
                                <td class="px-3 py-2"><Button size="sm" :disabled="newPkg.processing" @click="addPackage">Agregar</Button></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <InputError :message="newPkg.errors.name || newPkg.errors.price_bs || newPkg.errors.credits || (page.props.errors as Record<string, string>)?.price_bs" />
                <p class="text-xs text-muted-foreground">Cambiar un paquete no altera las recargas ya solicitadas: cada una guarda su precio y créditos.</p>
            </section>

            <form class="space-y-3 rounded-xl border p-4" @submit.prevent="saveInstructions">
                <h2 class="text-lg font-semibold">Instrucciones de pago</h2>
                <textarea v-model="instr.instructions" class="min-h-24 w-full rounded-md border border-input bg-background px-3 py-2 text-sm" maxlength="2000" aria-label="Instrucciones de pago" />
                <div class="flex flex-wrap items-center gap-4">
                    <img v-if="qrUrl" :src="qrUrl" alt="QR actual" class="h-24 w-24 rounded border object-contain" />
                    <label class="text-sm">Nuevo QR <input type="file" accept="image/png,image/jpeg,image/webp" class="block text-sm" @change="instr.qr = ($event.target as HTMLInputElement).files?.[0] ?? null" /></label>
                </div>
                <InputError :message="instr.errors.instructions || instr.errors.qr" />
                <Button :disabled="instr.processing">Guardar instrucciones</Button>
            </form>
        </div>
    </AppLayout>
</template>
