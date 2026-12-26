<script setup lang="ts">
import PageHeader from '@/components/PageHeader.vue';
import { SlidersHorizontal as PageIcon } from 'lucide-vue-next';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, router, usePage } from '@inertiajs/vue3';
import { computed, reactive } from 'vue';

interface Setting { key: string; description: string; type: string; value: string; options: string[] | null }
interface Promo { id: number; code: string; name: string; type: string; duration_hours: number; is_active: boolean }
const props = defineProps<{ settings: Setting[]; promotions: Promo[] }>();
const page = usePage();
const keep = { preserveScroll: true };

const values = reactive(Object.fromEntries(props.settings.map((s) => [s.key, s.value])) as Record<string, string>);
const save = (s: Setting) => router.put(route('admin.settings.update', s.key), { value: values[s.key] }, keep);

const groups = computed(() => {
    const ranking = props.settings.filter((s) => s.key.startsWith('ranking_'));
    const rest = props.settings.filter((s) => !s.key.startsWith('ranking_'));
    return [
        { title: 'Posicionamiento', items: ranking },
        { title: 'Límites, plazos y políticas', items: rest },
    ];
});

const promoDrafts = reactive(Object.fromEntries(props.promotions.map((p) => [p.id, { name: p.name, duration_hours: p.duration_hours, is_active: p.is_active }])) as Record<number, { name: string; duration_hours: number; is_active: boolean }>);
const savePromo = (p: Promo) => router.put(route('admin.promotions.update', p.id), promoDrafts[p.id], keep);
</script>

<template>
    <Head title="Parámetros" />
    <AppLayout :breadcrumbs="[{ title: 'Administración', href: '/admin' }, { title: 'Parámetros', href: '/admin/parametros' }]">
        <div class="flex flex-1 flex-col gap-6 p-4">
            <PageHeader :icon="PageIcon" tone="amber">Parámetros del sistema</PageHeader>
            <InputError :message="(page.props.errors as Record<string, string>)?.value" />

            <section v-for="g in groups" :key="g.title" class="space-y-2">
                <h2 class="text-lg font-semibold">{{ g.title }}</h2>
                <ul class="divide-y rounded-xl border">
                    <li v-for="s in g.items" :key="s.key" class="flex flex-wrap items-center gap-3 px-4 py-2 text-sm">
                        <span class="min-w-56 flex-1">{{ s.description }} <span class="block text-xs text-muted-foreground">{{ s.key }}</span></span>
                        <select v-if="s.options" v-model="values[s.key]" class="h-9 rounded-md border border-input bg-background px-2" :aria-label="s.description">
                            <option v-for="o in s.options" :key="o" :value="o">{{ o }}</option>
                        </select>
                        <Input v-else v-model="values[s.key]" class="h-9 w-40" :aria-label="s.description" />
                        <Button size="sm" variant="outline" :disabled="values[s.key] === s.value" @click="save(s)">Guardar</Button>
                    </li>
                </ul>
            </section>
            <p class="-mt-3 text-xs text-muted-foreground">
                El posicionamiento solo reordena profesionales que ya cubren la zona y la especialidad: nunca muestra resultados irrelevantes. Los patrocinados se limitan a los primeros lugares configurados y se marcan como tales.
            </p>

            <section class="space-y-2">
                <h2 class="text-lg font-semibold">Promociones</h2>
                <ul class="divide-y rounded-xl border">
                    <li v-for="p in promotions" :key="p.id" class="flex flex-wrap items-center gap-3 px-4 py-2 text-sm">
                        <Input v-model="promoDrafts[p.id].name" class="h-9 min-w-56 flex-1" :aria-label="`Nombre de ${p.code}`" />
                        <label class="flex items-center gap-1">Horas <Input v-model.number="promoDrafts[p.id].duration_hours" type="number" min="1" class="h-9 w-24" /></label>
                        <label class="flex items-center gap-1"><input v-model="promoDrafts[p.id].is_active" type="checkbox" class="h-4 w-4" /> Activa</label>
                        <Button size="sm" variant="outline" @click="savePromo(p)">Guardar</Button>
                    </li>
                </ul>
                <p class="text-xs text-muted-foreground">El precio en créditos de cada promoción se edita en Tarifas.</p>
            </section>
        </div>
    </AppLayout>
</template>
