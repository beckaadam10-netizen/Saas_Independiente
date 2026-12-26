<script setup lang="ts">
import PageHeader from '@/components/PageHeader.vue';
import { Shapes as PageIcon } from 'lucide-vue-next';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import AppLayout from '@/layouts/AppLayout.vue';
import { categoryIcon, iconNames } from '@/lib/categoryIcons';
import { Head, router, useForm } from '@inertiajs/vue3';
import { Eye, EyeOff, Pencil, Plus, Trash2 } from 'lucide-vue-next';

interface Specialty { id: number; category_id: number; name: string; is_active: boolean; professionals_count: number }
interface Category {
    id: number; parent_id: number | null; name: string; icon: string | null; sort_order: number; is_active: boolean;
    children?: Category[]; specialties: Specialty[];
}
defineProps<{ categories: Category[] }>();

const keep = { preserveScroll: true };
const newCategory = useForm({ name: '', parent_id: null as number | null, icon: '', sort_order: 0, is_active: true });
const addCategory = () => newCategory.post(route('admin.categories.store'), { ...keep, onSuccess: () => newCategory.reset() });

const newSpecialty = useForm({ category_id: null as number | null, name: '', is_active: true });
function addSpecialty(categoryId: number) {
    const name = prompt('Nombre de la especialidad');
    if (!name) return;
    newSpecialty.category_id = categoryId;
    newSpecialty.name = name;
    newSpecialty.post(route('admin.specialties.store'), keep);
}

function renameCategory(c: Category) {
    const name = prompt('Nuevo nombre', c.name);
    if (name && name !== c.name) router.put(route('admin.categories.update', c.id), { ...pick(c), name }, keep);
}
function toggleCategory(c: Category) {
    router.put(route('admin.categories.update', c.id), { ...pick(c), is_active: !c.is_active }, keep);
}
const pick = (c: Category) => ({ name: c.name, parent_id: c.parent_id, icon: c.icon, sort_order: c.sort_order, is_active: c.is_active });

function renameSpecialty(s: Specialty) {
    const name = prompt('Nuevo nombre', s.name);
    if (name && name !== s.name) router.put(route('admin.specialties.update', s.id), { category_id: s.category_id, name, is_active: s.is_active }, keep);
}
function toggleSpecialty(s: Specialty) {
    router.put(route('admin.specialties.update', s.id), { category_id: s.category_id, name: s.name, is_active: !s.is_active }, keep);
}
function destroy(routeName: string, id: number, name: string) {
    if (confirm(`¿Eliminar "${name}"? Solo es posible si no está en uso.`)) router.delete(route(routeName, id), keep);
}
</script>

<template>
    <Head title="Catálogo" />
    <AppLayout :breadcrumbs="[{ title: 'Administración', href: '/admin' }, { title: 'Catálogo', href: '/admin/catalogo' }]">
        <div class="flex flex-1 flex-col gap-6 p-4">
            <PageHeader :icon="PageIcon" tone="amber">Categorías y especialidades</PageHeader>

            <form class="grid gap-3 rounded-xl border p-4 sm:grid-cols-[1fr_12rem_10rem_auto] sm:items-start" @submit.prevent="addCategory">
                <div>
                    <Input v-model="newCategory.name" placeholder="Nueva categoría" required />
                    <InputError :message="newCategory.errors.name || newCategory.errors.parent_id" />
                </div>
                <select v-model="newCategory.parent_id" class="h-10 rounded-md border border-input bg-background px-3 text-sm" aria-label="Categoría principal">
                    <option :value="null">Categoría principal</option>
                    <option v-for="c in categories" :key="c.id" :value="c.id">Subcategoría de {{ c.name }}</option>
                </select>
                <select v-model="newCategory.icon" class="h-10 rounded-md border border-input bg-background px-3 text-sm" aria-label="Ícono">
                    <option value="">Sin ícono</option>
                    <option v-for="i in iconNames" :key="i" :value="i">{{ i }}</option>
                </select>
                <Button :disabled="newCategory.processing"><Plus class="mr-1 h-4 w-4" /> Agregar</Button>
            </form>
            <InputError :message="newSpecialty.errors.name" />

            <ul class="space-y-3">
                <li v-for="c in categories" :key="c.id" class="rounded-xl border">
                    <template v-for="node in [c, ...(c.children ?? [])]" :key="node.id">
                        <div :class="['flex items-center gap-2 border-b px-4 py-2', node.parent_id && 'pl-10', !node.is_active && 'opacity-50']">
                            <component :is="categoryIcon(node.icon)" class="h-4 w-4 text-muted-foreground" />
                            <span :class="['flex-1', !node.parent_id && 'font-semibold']">{{ node.name }}<span v-if="!node.is_active" class="text-xs"> (inactiva)</span></span>
                            <Button variant="ghost" size="icon" class="h-8 w-8" :aria-label="`Agregar especialidad a ${node.name}`" @click="addSpecialty(node.id)"><Plus class="h-4 w-4" /></Button>
                            <Button variant="ghost" size="icon" class="h-8 w-8" aria-label="Renombrar" @click="renameCategory(node)"><Pencil class="h-4 w-4" /></Button>
                            <Button variant="ghost" size="icon" class="h-8 w-8" :aria-label="node.is_active ? 'Desactivar' : 'Activar'" @click="toggleCategory(node)">
                                <EyeOff v-if="node.is_active" class="h-4 w-4" /><Eye v-else class="h-4 w-4" />
                            </Button>
                            <Button variant="ghost" size="icon" class="h-8 w-8" aria-label="Eliminar" @click="destroy('admin.categories.destroy', node.id, node.name)"><Trash2 class="h-4 w-4" /></Button>
                        </div>
                        <ul v-if="node.specialties.length" :class="['flex flex-wrap gap-2 px-4 py-2', node.parent_id ? 'pl-10' : 'pl-10']">
                            <li
                                v-for="s in node.specialties"
                                :key="s.id"
                                :class="['inline-flex items-center gap-1 rounded-full border px-3 py-1 text-xs', !s.is_active && 'opacity-50 line-through']"
                            >
                                {{ s.name }}
                                <span class="text-muted-foreground">· {{ s.professionals_count }}</span>
                                <button type="button" aria-label="Renombrar" @click="renameSpecialty(s)"><Pencil class="h-3 w-3" /></button>
                                <button type="button" :aria-label="s.is_active ? 'Desactivar' : 'Activar'" @click="toggleSpecialty(s)">
                                    <EyeOff v-if="s.is_active" class="h-3 w-3" /><Eye v-else class="h-3 w-3" />
                                </button>
                                <button v-if="!s.professionals_count" type="button" aria-label="Eliminar" @click="destroy('admin.specialties.destroy', s.id, s.name)"><Trash2 class="h-3 w-3" /></button>
                            </li>
                        </ul>
                    </template>
                </li>
            </ul>
            <p class="text-xs text-muted-foreground">El número junto a cada especialidad indica cuántos profesionales la tienen. Lo que está en uso no se elimina: se desactiva.</p>
        </div>
    </AppLayout>
</template>
