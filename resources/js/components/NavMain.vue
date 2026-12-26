<script setup lang="ts">
import { SidebarGroup, SidebarMenu, SidebarMenuButton, SidebarMenuItem } from '@/components/ui/sidebar';
import { type NavItem, type SharedData } from '@/types';
import { Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps<{ items: NavItem[] }>();
const page = usePage<SharedData>();

// Se resalta solo el enlace MÁS específico que coincide (ej. /cliente/cerca, no también /cliente).
const activeHref = computed(() => {
    const path = page.url.split('?')[0];
    return props.items
        .map((i) => i.href)
        .filter((href) => path === href || path.startsWith(href + '/'))
        .sort((a, b) => b.length - a.length)[0];
});
</script>

<template>
    <SidebarGroup class="px-2 py-0">
        <SidebarMenu>
            <SidebarMenuItem v-for="item in items" :key="item.title">
                <SidebarMenuButton as-child :is-active="item.href === activeHref" :tooltip="item.title">
                    <Link :href="item.href">
                        <component :is="item.icon" />
                        <span>{{ item.title }}</span>
                    </Link>
                </SidebarMenuButton>
            </SidebarMenuItem>
        </SidebarMenu>
    </SidebarGroup>
</template>
