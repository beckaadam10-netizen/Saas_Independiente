<script setup lang="ts">
import { SidebarGroup, SidebarGroupLabel, SidebarMenu, SidebarMenuButton, SidebarMenuItem } from '@/components/ui/sidebar';
import { type NavSection, type SharedData } from '@/types';
import { Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps<{ sections: NavSection[] }>();
const page = usePage<SharedData>();

// Color del ícono según la sección (clases completas para que Tailwind las incluya).
const tones: Record<NavSection['tone'], string> = {
    indigo: 'text-indigo-500 dark:text-indigo-300',
    sky: 'text-sky-500 dark:text-sky-300',
    emerald: 'text-emerald-500 dark:text-emerald-300',
    amber: 'text-amber-500 dark:text-amber-300',
    fuchsia: 'text-fuchsia-500 dark:text-fuchsia-300',
    slate: 'text-slate-500 dark:text-slate-300',
};

// Se resalta solo el enlace MÁS específico que coincide (ej. /cliente/cerca, no también /cliente).
const activeHref = computed(() => {
    const path = page.url.split('?')[0];
    const matches = (p: string) => path === p || path.startsWith(p + '/');
    return props.sections
        .flatMap((s) => s.items)
        .flatMap((i) => [i.href, ...(i.also ?? [])].filter(matches).map((p) => ({ href: i.href, len: p.length })))
        .sort((a, b) => b.len - a.len)[0]?.href;
});
</script>

<template>
    <SidebarGroup v-for="section in sections" :key="section.label" class="px-2 py-1">
        <SidebarGroupLabel class="text-[11px] font-semibold uppercase tracking-wider text-sidebar-foreground/50">{{ section.label }}</SidebarGroupLabel>
        <SidebarMenu>
            <SidebarMenuItem v-for="item in section.items" :key="item.href">
                <SidebarMenuButton
                    as-child
                    :is-active="item.href === activeHref"
                    :tooltip="item.title"
                    class="relative data-[active=true]:font-semibold data-[active=true]:before:absolute data-[active=true]:before:inset-y-1.5 data-[active=true]:before:left-0 data-[active=true]:before:w-[3px] data-[active=true]:before:rounded-full data-[active=true]:before:bg-sidebar-primary"
                >
                    <Link :href="item.href">
                        <component :is="item.icon" :class="tones[section.tone]" />
                        <span>{{ item.title }}</span>
                        <span
                            v-if="item.badge"
                            class="ml-auto rounded-full bg-sidebar-primary px-1.5 py-0.5 text-[10px] font-semibold leading-none text-sidebar-primary-foreground group-data-[collapsible=icon]:hidden"
                            >{{ item.badge }}</span
                        >
                    </Link>
                </SidebarMenuButton>
            </SidebarMenuItem>
        </SidebarMenu>
    </SidebarGroup>
</template>
